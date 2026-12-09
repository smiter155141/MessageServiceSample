<?php

namespace App\Enums;

/**
 * 訊息傳送平台。
 */
enum DeliveryProvider: string
{
    case Discord = 'discord';
    case GoogleChat = 'google_chat';
    case LINE = 'line';

    /**
     * 取得平台顯示名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Discord => 'Discord',
            self::GoogleChat => 'Google Chat',
            self::LINE => 'LINE',
        };
    }
}
