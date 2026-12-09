<?php

namespace App\Enums;

/**
 * 訊息派送任務狀態。
 */
enum DeliveryTaskStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Success = 'success';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * 取得派送任務狀態中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => '等待派送',
            self::Processing => '派送中',
            self::Success => '派送成功',
            self::Failed => '派送失敗',
            self::Cancelled => '已取消',
        };
    }
}