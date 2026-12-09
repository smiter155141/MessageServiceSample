<?php

namespace App\Enums;

/**
 * 訊息派送優先級。
 */
enum MessagePriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';

    /**
     * 取得優先級中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Low => '低',
            self::Normal => '普通',
            self::High => '高',
            self::Urgent => '緊急',
        };
    }
}
