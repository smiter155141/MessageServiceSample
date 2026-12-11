<?php

namespace App\Services;

use App\Contracts\DeliveryProviderDriver;
use App\Enums\DeliveryProvider;
use App\Services\Drivers\DiscordDriver;
use App\Services\Drivers\GoogleChatDriver;
use App\Services\Drivers\LineDriver;
use InvalidArgumentException;

/**
 * 訊息平台派送 Driver 管理器。
 */
class DeliveryProviderManager
{
    /**
     * 取得指定平台的 Driver。
     */
    public function driver(DeliveryProvider $provider): DeliveryProviderDriver
    {
        return match ($provider) {
            DeliveryProvider::Discord => app(DiscordDriver::class),
            DeliveryProvider::GoogleChat => app(GoogleChatDriver::class),
            DeliveryProvider::LINE => app(LineDriver::class),
            default => throw new InvalidArgumentException(
                "不支援的訊息平台：{$provider->value}",
            ),
        };
    }
}