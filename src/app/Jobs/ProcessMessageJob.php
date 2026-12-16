<?php

namespace App\Jobs;

use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * 分派訊息至各個傳送端點。
 */
class ProcessMessageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $messageId,
    ) {}

    /**
     * 執行訊息派送分派。
     */
    public function handle(): void
    {
        $message = Message::query()
            ->with('deliveryTasks:id,message_id,delivery_endpoint_id')
            ->find($this->messageId);

        // 訊息可能已經被過期清理排程刪除，不需要再分派。
        if ($message === null) {
            return;
        }

        $endpointIds = $message->deliveryTasks
            ->pluck('delivery_endpoint_id')
            ->unique();

        foreach ($endpointIds as $endpointId) {
            ProcessEndpointJob::dispatch(
                $message->id,
                $endpointId,
            )->afterCommit();
        }
    }
}