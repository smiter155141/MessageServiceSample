<?php

namespace App\Contracts;

use App\Models\DeliveryEndpoint;
use App\Models\DeliveryTask;
use App\Models\Message;
use App\Services\DeliveryResult;

/**
 * 訊息平台派送 Driver 契約。
 */
interface DeliveryProviderDriver
{
    /**
     * 發送訊息派送任務。
     */
    public function send(
        Message $message,
        DeliveryEndpoint $endpoint,
        DeliveryTask $task,
    ): DeliveryResult;
}
