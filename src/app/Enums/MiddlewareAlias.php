<?php

namespace App\Enums;

/**
 * Middleware 別名。
 */
enum MiddlewareAlias: string
{
    // 僅允許建立訊息的 Token。
    case Message = 'message';

    // 用於驗證管理前端身分及存取管理 API。
    case Management = 'management';
}
