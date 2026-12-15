<?php

namespace App\Services;

use App\Enums\CredentialTokenType;
use App\Models\System;
use App\Models\SystemCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class CredentialTokenVerifier
{
    /**
     * 驗證指定類型的來源系統 Token。
     */
    public function verify(
        Request $request,
        CredentialTokenType $tokenType
    ): System|JsonResponse {
        // 取得 Authorization: Bearer <token> 的明文 Token。
        $inputToken = $request->bearerToken();

        if (! is_string($inputToken) || $inputToken === '') {
            return $this->error('缺少 API Token。', 401);
        }

        if ($tokenType === CredentialTokenType::Message) {
            // Message Token 必須提供來源系統 UUID。
            $systemUuid = $request->input('system_uuid');

            if (! is_string($systemUuid) || $systemUuid === '') {
                return $this->error('缺少來源系統 UUID。', 401);
            }

            $system = System::query()
                ->where('uuid', $systemUuid)
                ->first();

            if (! $system) {
                return $this->error('來源系統不存在。', 401);
            }

            $credentials = $system->credentials()
                ->where('token_type', $tokenType->value)
                ->where('enabled', true)
                ->get();
        } else {
            // Management Token 不需要 system_uuid。
            // 透過 Token 本身找出管理前端所屬的 System。
            $credentials = SystemCredential::query()
                ->with('system')
                ->where('token_type', $tokenType->value)
                ->where('enabled', true)
                ->get();

            $system = null;
        }

        $matchedCredential = null;

        foreach ($credentials as $credential) {
            try {
                $storedToken = Crypt::decryptString(
                    $credential->token_encrypted
                );
            } catch (\Throwable) {
                // 單筆憑證解密失敗，不影響其他憑證驗證。
                continue;
            }

            if (hash_equals($storedToken, $inputToken)) {
                $matchedCredential = $credential;
                break;
            }
        }

        if (! $matchedCredential) {
            return $this->error('API Token 無效或類型不符。', 401);
        }

        // 檢查憑證是否已經到期。
        if (
            $matchedCredential->expires_at !== null
            && $matchedCredential->expires_at->isPast()
        ) {
            return $this->error('API Token 已過期。', 401);
        }

        // Management Token 從匹配到的憑證取得所屬 System。
        $system ??= $matchedCredential->system;

        if (! $system || ! $system->is_enabled) {
            return $this->error('來源系統未啟用。', 403);
        }

        // 記錄這次成功驗證的時間。
        $matchedCredential->forceFill([
            'last_used_at' => now(),
        ])->save();

        return $system;
    }

    /**
     * 統一回傳驗證錯誤。
     */
    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status, [], JSON_UNESCAPED_UNICODE);
    }
}