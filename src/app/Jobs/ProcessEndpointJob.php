<?php

namespace App\Jobs;

use App\Enums\DeliveryAttemptStatus;
use App\Enums\DeliveryTaskStatus;
use App\Enums\MessageStatus;
use App\Models\DeliveryAttempt;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryTask;
use App\Models\Message;
use App\Services\DeliveryEndpointConcurrencyService;
use App\Services\DeliveryProviderManager;
use App\Services\DeliveryResult;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * 處理單一訊息在指定派送端點的所有派送任務。
 *
 * 同一端點、同一群組依序派送，
 * 不同群組可以透過 Queue Worker 平行處理。
 */
class ProcessEndpointJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Job 最長執行時間。
     */
    public int $timeout = 60;

    /**
     * Redis 重複執行鎖定時間。
     */
    private const JOB_LOCK_SECONDS = 180;

    /**
     * Redis Semaphore 租約時間。
     */
    private const CONCURRENCY_LEASE_SECONDS = 120;

    public function __construct(
        public readonly int $messageId,
        public readonly int $deliveryEndpointId,
    ) {}

    /**
     * 設定 Job 等待期限。
     *
     * 頻率限制及併發名額不足時，
     * 允許 Job 反覆 release，不受 --tries=3 限制。
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addDay();
    }

    /**
     * 執行指定端點的訊息派送。
     */
    public function handle(
        DeliveryProviderManager $providerManager,
        DeliveryEndpointConcurrencyService $concurrencyService,
    ): void {
        // 避免同一 Message + Endpoint 被重複處理。
        $jobLockKey = sprintf(
            'delivery:job:%d:%d',
            $this->messageId,
            $this->deliveryEndpointId,
        );

        $jobLock = Cache::lock(
            $jobLockKey,
            self::JOB_LOCK_SECONDS,
        );

        if (! $jobLock->get()) {
            $this->release(1);

            return;
        }

        $groupLock = null;
        $concurrencyOwner = null;

        try {
            $message = Message::query()
                ->findOrFail($this->messageId);

            $endpoint = DeliveryEndpoint::query()
                ->findOrFail($this->deliveryEndpointId);

            // 同一 Endpoint + Group 同時間只能有一個 Job 執行。
            $groupLockKey = sprintf(
                'delivery:group:%d:%d',
                $endpoint->id,
                $message->delivery_group_id,
            );

            $groupLock = Cache::lock(
                $groupLockKey,
                self::JOB_LOCK_SECONDS,
            );

            if (! $groupLock->get()) {
                $this->release(1);

                return;
            }

            // 取得 Endpoint 全域併發名額。
            $concurrencyOwner = $concurrencyService->acquire(
                endpointId: $endpoint->id,
                concurrencyLimit: $endpoint->concurrency_limit,
                leaseSeconds: self::CONCURRENCY_LEASE_SECONDS,
            );

            if ($concurrencyOwner === null) {
                $this->release(1);

                return;
            }

            $tasks = DeliveryTask::query()
                ->where('message_id', $message->id)
                ->where('delivery_endpoint_id', $endpoint->id)
                ->orderBy('sequence')
                ->get();

            foreach ($tasks as $task) {
                // 已成功的 Sequence 不需要再次發送。
                if ($task->status === DeliveryTaskStatus::Success) {
                    continue;
                }

                // 遇到處理中或取消的 Sequence，
                // 不允許後續 Sequence 越過它。
                if (
                    $task->status === DeliveryTaskStatus::Processing ||
                    $task->status === DeliveryTaskStatus::Cancelled
                ) {
                    break;
                }

                // 只允許 Pending 或符合重試條件的 Failed。
                if (
                    $task->status !== DeliveryTaskStatus::Pending &&
                    $task->status !== DeliveryTaskStatus::Failed
                ) {
                    break;
                }

                // 先透過資料庫鎖定並領取 Task。
                // 此階段不增加 attempt_count，也不建立 Attempt。
                $claim = DB::transaction(function () use ($task): ?array {
                    $lockedTask = DeliveryTask::query()
                        ->lockForUpdate()
                        ->findOrFail($task->id);

                    $isPending = $lockedTask->status === DeliveryTaskStatus::Pending;

                    // Failed Task 必須符合重試條件。
                    $isRetryable = $lockedTask->status === DeliveryTaskStatus::Failed
                        && $lockedTask->attempt_count < $lockedTask->max_attempts
                        && $lockedTask->next_retry_at !== null
                        && $lockedTask->next_retry_at->lte(now());

                    if (! $isPending && ! $isRetryable) {
                        return null;
                    }

                    // 保留原始狀態，供頻率限制未通過時恢復。
                    $originalStatus = $lockedTask->status;

                    $lockedTask->status = DeliveryTaskStatus::Processing;
                    $lockedTask->save();

                    return [
                        'task' => $lockedTask,
                        'original_status' => $originalStatus,
                    ];
                });

                if ($claim === null) {
                    // 無法領取目前 Sequence，不允許後續任務越過。
                    break;
                }

                /** @var DeliveryTask $claimedTask */
                $claimedTask = $claim['task'];

                /** @var DeliveryTaskStatus $originalStatus */
                $originalStatus = $claim['original_status'];

                // Endpoint + Group 獨立頻率限制。
                $rateLimitKey = sprintf(
                    'delivery:rate:%d:%d',
                    $endpoint->id,
                    $message->delivery_group_id,
                );

                $allowed = RateLimiter::attempt(
                    $rateLimitKey,
                    $endpoint->rate_limit_count,
                    fn(): bool => true,
                    $endpoint->rate_limit_seconds,
                );

                if (! $allowed) {
                    // 尚未取得頻率名額，不算一次派送嘗試。
                    // 恢復原本狀態，不增加 attempt_count，
                    // 也不建立 DeliveryAttempt。
                    DB::transaction(function () use (
                        $claimedTask,
                        $originalStatus,
                    ): void {
                        $lockedTask = DeliveryTask::query()
                            ->lockForUpdate()
                            ->findOrFail($claimedTask->id);

                        if ($lockedTask->status === DeliveryTaskStatus::Processing) {
                            $lockedTask->status = $originalStatus;
                            $lockedTask->save();
                        }
                    });

                    $this->release($this->getLockRetryDelay());

                    return;
                }

                // 取得頻率名額後，才正式建立派送嘗試。
                $attempt = DB::transaction(function () use ($claimedTask): DeliveryAttempt {
                    $lockedTask = DeliveryTask::query()
                        ->lockForUpdate()
                        ->findOrFail($claimedTask->id);

                    if ($lockedTask->status !== DeliveryTaskStatus::Processing) {
                        throw new \RuntimeException(
                            'DeliveryTask 狀態已變更，無法建立派送嘗試。',
                        );
                    }

                    $startedAt = now();

                    $lockedTask->attempt_count++;
                    $lockedTask->last_attempt_at = $startedAt;

                    // 已正式開始嘗試，清除上一輪的重試時間。
                    $lockedTask->next_retry_at = null;

                    $lockedTask->save();

                    $attempt = new DeliveryAttempt([
                        'attempt_no' => $lockedTask->attempt_count,
                        'started_at' => $startedAt,
                    ]);

                    $lockedTask->deliveryAttempts()->save($attempt);

                    return $attempt;
                });

                // 呼叫對應 Provider Driver。
                try {
                    $result = $providerManager
                        ->driver($endpoint->provider)
                        ->send(
                            $message,
                            $endpoint,
                            $claimedTask,
                        );
                } catch (Throwable $exception) {
                    Log::error('訊息派送發生未預期錯誤。', [
                        'message_id' => $message->id,
                        'delivery_task_id' => $claimedTask->id,
                        'exception' => get_class($exception),
                    ]);

                    $result = new DeliveryResult(
                        success: false,
                        errorCode: 'unexpected_error',
                        errorMessage: '訊息派送過程發生未預期錯誤。',
                    );
                }

                // 保存本次派送結果。
                DB::transaction(function () use (
                    $claimedTask,
                    $attempt,
                    $result,
                ): void {
                    $lockedTask = DeliveryTask::query()
                        ->lockForUpdate()
                        ->findOrFail($claimedTask->id);

                    $lockedAttempt = DeliveryAttempt::query()
                        ->lockForUpdate()
                        ->findOrFail($attempt->id);

                    $finishedAt = now();

                    $lockedAttempt->status = $result->success
                        ? DeliveryAttemptStatus::Success
                        : DeliveryAttemptStatus::Failed;

                    $lockedAttempt->http_status = $result->httpStatus;
                    $lockedAttempt->error_code = $result->errorCode;
                    $lockedAttempt->error_message = $result->errorMessage;
                    $lockedAttempt->response = $result->response;
                    $lockedAttempt->finished_at = $finishedAt;
                    $lockedAttempt->save();

                    $lockedTask->status = $result->success
                        ? DeliveryTaskStatus::Success
                        : DeliveryTaskStatus::Failed;

                    $lockedTask->last_http_status = $result->httpStatus;
                    $lockedTask->last_error_code = $result->errorCode;
                    $lockedTask->last_error_message = $result->errorMessage;

                    if ($result->success) {
                        $lockedTask->sent_at = $finishedAt;

                        // 成功後不再需要安排重試。
                        $lockedTask->next_retry_at = null;
                    } elseif ($lockedTask->attempt_count < $lockedTask->max_attempts) {
                        // 尚未達最大嘗試次數，安排 5 分鐘後重試。
                        $lockedTask->next_retry_at = $finishedAt->copy()->addMinutes(5);
                    } else {
                        // 已達最大嘗試次數，不再安排重試。
                        $lockedTask->next_retry_at = null;
                    }

                    $lockedTask->save();
                });

                // 發送失敗時停止此 Endpoint 後續 Sequence。
                // 後續 Pending 任務保留，等待未來重試排程。
                if (! $result->success) {
                    break;
                }
            }

            // 更新 Message 整體派送狀態。
            $this->updateMessageStatus($message->id);
        } catch (ModelNotFoundException) {
            // 訊息或相關派送資料可能已被過期清理排程刪除。
            // 不需要重試，交由 finally 釋放所有鎖定資源。
            return;
        } finally {
            // 釋放 Endpoint 全域併發名額。
            if ($concurrencyOwner !== null) {
                $concurrencyService->release(
                    $this->deliveryEndpointId,
                    $concurrencyOwner,
                );
            }

            // 釋放 Endpoint + Group 互斥鎖。
            if ($groupLock !== null) {
                $groupLock->release();
            }

            // 釋放 Message + Endpoint 重複執行鎖。
            $jobLock->release();
        }
    }

    /**
     * 根據所有 DeliveryTask 更新 Message 狀態。
     */
    private function updateMessageStatus(int $messageId): void
    {
        DB::transaction(function () use ($messageId): void {
            $message = Message::query()
                ->lockForUpdate()
                ->findOrFail($messageId);

            $counts = DeliveryTask::query()
                ->where('message_id', $messageId)
                ->selectRaw('status, COUNT(*) AS total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $pending = (int) ($counts[DeliveryTaskStatus::Pending->value] ?? 0);
            $processing = (int) ($counts[DeliveryTaskStatus::Processing->value] ?? 0);
            $success = (int) ($counts[DeliveryTaskStatus::Success->value] ?? 0);
            $failed = (int) ($counts[DeliveryTaskStatus::Failed->value] ?? 0);
            $cancelled = (int) ($counts[DeliveryTaskStatus::Cancelled->value] ?? 0);

            // 仍有任務執行中。
            if ($processing > 0) {
                $message->status = MessageStatus::Processing;
                $message->completed_at = null;
            }
            // 尚有等待派送或等待重試的任務。
            elseif ($pending > 0) {
                $message->status = MessageStatus::Pending;
                $message->completed_at = null;
            }
            // 所有任務都已完成。
            else {
                if ($success > 0 && $failed === 0 && $cancelled === 0) {
                    $message->status = MessageStatus::Success;
                } elseif ($success > 0) {
                    $message->status = MessageStatus::PartialSuccess;
                } elseif ($failed > 0) {
                    $message->status = MessageStatus::Failed;
                } else {
                    $message->status = MessageStatus::Cancelled;
                }

                $message->completed_at = now();
            }

            $message->save();
        });
    }

    /**
     * 取得鎖失敗時的重試等待秒數。
     */
    private function getLockRetryDelay(): int
    {
        return min(2 ** ($this->attempts() - 1), 32);
    }
}
