<?php

namespace App\Enums;

/**
 * 單次訊息派送嘗試結果。
 */
enum DeliveryAttemptStatus: string
{
    case Success = 'success';
    case Failed = 'failed';

    /**
     * 取得派送結果中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Success => '成功',
            self::Failed => '失敗',
        };
    }
}
