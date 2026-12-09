<?php

namespace App\Enums;

/**
 * 訊息整體派送狀態。
 */
enum MessageStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Success = 'success';
    case PartialSuccess = 'partial_success';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * 取得訊息狀態中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => '等待派送',
            self::Processing => '派送中',
            self::Success => '全部成功',
            self::PartialSuccess => '部分成功',
            self::Failed => '全部失敗',
            self::Cancelled => '已取消',
        };
    }
}
