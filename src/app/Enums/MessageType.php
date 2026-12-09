<?php

namespace App\Enums;

/**
 * 訊息類型。
 */
enum MessageType: string
{
    case User = 'user';
    case System = 'system';
    case SystemError = 'system_error';

    /**
     * 取得訊息類型中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::User => '使用者訊息',
            self::System => '系統訊息',
            self::SystemError => '系統錯誤訊息',
        };
    }
}
