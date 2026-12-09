<?php

namespace App\Enums;

/**
 * 系統環境。
 */
enum SystemEnvironment: string
{
    case Production = 'production';
    case Testing = 'testing';
    case Development = 'development';

    /**
     * 取得環境中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Production => '正式環境',
            self::Testing => '測試環境',
            self::Development => '開發環境',
        };
    }
}
