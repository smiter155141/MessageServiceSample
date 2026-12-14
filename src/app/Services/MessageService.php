<?php

namespace App\Services;

use App\Enums\DeliveryTaskStatus;
use App\Enums\MessagePriority;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Jobs\ProcessMessageJob;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryGroup;
use App\Models\Message;
use App\Models\System;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessageService
{
    public function __construct(
        private readonly MessageContentSplitter $contentSplitter,
    ) {}

    /**
     * 建立訊息及對應的派送任務。
     *
     * 資料庫交易提交後，自動派發訊息處理 Job。
     *
     * @throws ValidationException
     */
    public function create(
        System $system,
        DeliveryGroup $deliveryGroup,
        string $content,
        MessageType $messageType = MessageType::User,
        MessagePriority $priority = MessagePriority::Normal,
        ?\DateTimeInterface $scheduledAt = null,
        ?string $requestedDeliveryGroupUuid = null,
    ): Message {
        if (! $system->is_enabled) {
            throw ValidationException::withMessages([
                'system' => '來源系統尚未啟用。',
            ]);
        }

        if (! $deliveryGroup->enabled) {
            throw ValidationException::withMessages([
                'delivery_group' => '傳送群組尚未啟用。',
            ]);
        }

        if (trim($content) === '') {
            throw ValidationException::withMessages([
                'content' => '訊息內容不可為空。',
            ]);
        }

        return DB::transaction(function () use (
            $system,
            $deliveryGroup,
            $content,
            $messageType,
            $priority,
            $scheduledAt,
            $requestedDeliveryGroupUuid,
        ): Message {
            $groupEndpoints = $deliveryGroup
                ->groupEndpoints()
                ->where('enabled', true)
                ->whereHas(
                    'deliveryEndpoint',
                    function ($query) use ($system): void {
                        $query
                            ->where('enabled', true)
                            ->where(
                                'environment',
                                $system->environment->value,
                            );
                    },
                )
                ->with('deliveryEndpoint')
                ->get();

            if ($groupEndpoints->isEmpty()) {
                throw ValidationException::withMessages([
                    'delivery_group' => '傳送群組沒有符合環境且已啟用的派送端點。',
                ]);
            }

            $retentionDays = $deliveryGroup->default_retention_days;

            $message = new Message([
                'system_id' => $system->id,
                'delivery_group_id' => $deliveryGroup->id,
                'requested_delivery_group_uuid' => $requestedDeliveryGroupUuid,
                'environment' => $system->environment,
                'message_type' => $messageType,
                'priority' => $priority,
                'content' => $content,
                'scheduled_at' => $scheduledAt,
            ]);

            $message->status = MessageStatus::Pending;
            $message->retention_days = $retentionDays;
            $message->delete_at = now()->addDays($retentionDays);
            $message->save();

            foreach ($groupEndpoints as $groupEndpoint) {
                /** @var DeliveryEndpoint $endpoint */
                $endpoint = $groupEndpoint->deliveryEndpoint;

                $parts = $this->contentSplitter->split(
                    $content,
                    $endpoint->max_content_length,
                );

                $totalParts = count($parts);

                foreach ($parts as $index => $part) {
                    $task = $message->deliveryTasks()->make([
                        'delivery_endpoint_id' => $endpoint->id,
                        'sequence' => $index + 1,
                        'total_parts' => $totalParts,
                        'content' => $part,
                        'priority' => $priority,
                    ]);

                    $task->status = DeliveryTaskStatus::Pending;
                    $task->save();
                }
            }

            // 非預定訊息才在交易提交後立即派送。
            // 預定訊息交由補償排程於指定時間派送。
            if ($scheduledAt === null) {
                ProcessMessageJob::dispatch($message->id)->afterCommit();
            }

            return $message;
        });
    }
}
