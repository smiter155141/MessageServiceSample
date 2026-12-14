<?php

namespace App\Http\Middleware;

use App\Models\System;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class VerifySystemToken
{
    /**
     * 驗證來源系統 API Token。
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 取得請求中的 System UUID。
        $systemUuid = $request->input('system_uuid');

        if (! is_string($systemUuid) || $systemUuid === '') {
            return response()->json([
                'success' => false,
                'message' => '缺少來源系統 UUID。',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        // 根據 UUID 找到來源系統。
        $system = System::query()
            ->where('uuid', $systemUuid)
            ->first();

        if (! $system) {
            return response()->json([
                'success' => false,
                'message' => '來源系統不存在。',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        // 檢查來源系統是否啟用。
        if (! $system->is_enabled) {
            return response()->json([
                'success' => false,
                'message' => '來源系統未啟用。',
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        // 取得 Authorization: Bearer <token> 的明文 Token。
        $inputToken = $request->bearerToken();

        if (! is_string($inputToken) || $inputToken === '') {
            return response()->json([
                'success' => false,
                'message' => '缺少 API Token。',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        // 只查詢目前來源系統底下啟用中的憑證。
        $credentials = $system->credentials()
            ->where('enabled', true)
            ->get();

        $matchedCredential = null;

        foreach ($credentials as $credential) {
            try {
                // 解密資料庫中儲存的 Token。
                $storedToken = Crypt::decryptString(
                    $credential->token_encrypted
                );
            } catch (\Throwable) {
                // 單筆憑證解密失敗，不影響其他憑證驗證。
                continue;
            }

            // 使用時間安全比較，避免一般字串比較的時間差異。
            if (hash_equals($storedToken, $inputToken)) {
                $matchedCredential = $credential;
                break;
            }
        }

        // 找不到符合的憑證。
        if (! $matchedCredential) {
            return response()->json([
                'success' => false,
                'message' => 'API Token 無效。',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        // 檢查憑證是否已經到期。
        if (
            $matchedCredential->expires_at !== null
            && $matchedCredential->expires_at->isPast()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'API Token 已過期。',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        }

        // 記錄這次成功驗證的時間。
        $matchedCredential->forceFill([
            'last_used_at' => now(),
        ])->save();

        // 將已驗證的來源系統交給後續 Controller。
        $request->attributes->set('authenticated_system', $system);

        return $next($request);
    }
}
