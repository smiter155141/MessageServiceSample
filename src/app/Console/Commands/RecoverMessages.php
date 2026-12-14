<?php

namespace App\Console\Commands;

use App\Enums\DeliveryTaskStatus;
use App\Enums\MessageStatus;
use App\Jobs\ProcessMessageJob;
use App\Models\Message;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * 補償逾期未派送及失敗的訊息。
 */
#[Signature('mss:recover-messages')]
#[Description('補償逾期未派送及失敗的訊息。')]
class RecoverMessages extends Command
{
    /**
     * 每種類型每輪最多處理的訊息數量。
     */
    private const MAX_MESSAGES_PER_RUN = 100;

    /**
     * 執行訊息補償。
     */
    public function handle(): int
    {
        $this->retryFailedMessages();

        $this->dispatchScheduledMessages();

        $this->cancelExpiredScheduledMessages();

        return self::SUCCESS;
    }

    /**
     * 重試符合條件的失敗訊息。
     */
    private function retryFailedMessages(): void
    {
        $messages = Message::query()
            // 只處理最近 7 天內建立的訊息。
            ->where('created_at', '>=', now()->subDays(7))
            ->whereHas('deliveryTasks', function ($query): void {
                $query
                    ->where('status', DeliveryTaskStatus::Failed)
                    ->whereColumn('attempt_count', '<', 'max_attempts')
                    ->whereNotNull('next_retry_at')
                    ->where('next_retry_at', '<=', now());
            })
            ->orderBy('created_at')
            ->limit(self::MAX_MESSAGES_PER_RUN)
            ->get();

        foreach ($messages as $message) {
            ProcessMessageJob::dispatch($message->id);
        }

        $this->info(sprintf(
            '符合失敗重試條件：%d 筆。',
            $messages->count(),
        ));
    }

    /**
     * 派送已到預定時間的訊息。
     */
    private function dispatchScheduledMessages(): void
    {
        $messages = Message::query()
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            // 只處理預定時間在最近 7 天內的訊息。
            ->where('scheduled_at', '>=', now()->subDays(7))
            ->where('status', MessageStatus::Pending)
            ->orderBy('scheduled_at')
            ->limit(self::MAX_MESSAGES_PER_RUN)
            ->get();

        foreach ($messages as $message) {
            ProcessMessageJob::dispatch($message->id);
        }

        $this->info(sprintf(
            '符合預定派送條件：%d 筆。',
            $messages->count(),
        ));
    }

    /**
     * 取消超過預定時間 7 天仍未派送的訊息。
     */
    private function cancelExpiredScheduledMessages(): void
    {
        $messages = Message::query()
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', now()->subDays(7))
            ->where('status', MessageStatus::Pending)
            ->with('deliveryTasks')
            ->orderBy('scheduled_at')
            ->limit(self::MAX_MESSAGES_PER_RUN)
            ->get();

        foreach ($messages as $message) {
            foreach ($message->deliveryTasks as $task) {
                if ($task->status === DeliveryTaskStatus::Pending) {
                    $task->status = DeliveryTaskStatus::Cancelled;
                    $task->save();

                    continue;
                }

                if ($task->status === DeliveryTaskStatus::Failed) {
                    // 已經失敗的任務保留紀錄，但不再安排重試。
                    $task->next_retry_at = null;
                    $task->save();
                }
            }

            $message->status = MessageStatus::Cancelled;
            $message->completed_at = now();
            $message->save();
        }

        $this->info(sprintf(
            '取消逾期預定訊息：%d 筆。',
            $messages->count(),
        ));
    }
}
