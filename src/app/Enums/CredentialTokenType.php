<?php

namespace App\Enums;

/**
 * 來源系統憑證 Token 類型。
 */
enum CredentialTokenType: string
{
    // 僅允許建立訊息。
    case Message = 'message';

    // 用於驗證管理前端身分及存取管理 API。
    case Management = 'management';

    /**
     * 取得 Token 類型中文名稱。
     */
    public function label(): string
    {
        return match ($this) {
            self::Message => '訊息 Token',
            self::Management => '管理 Token',
        };
    }
}