<?php

namespace App\Http\Controllers\Api;

use App\Enums\CredentialTokenType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSystemCredentialRequest;
use App\Http\Requests\UpdateSystemCredentialRequest;
use App\Models\System;
use App\Models\SystemCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;

class SystemCredentialController extends Controller
{
    /**
     * 取得來源系統的所有憑證。
     */
    public function index(string $uuid): JsonResponse
    {
        $system = $this->findSystem($uuid);

        $credentials = $system->credentials()
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $credentials->map(
                fn (SystemCredential $credential) => $this->formatCredential($credential)
            ),
        ]);
    }

    /**
     * 取得單一憑證。
     */
    public function show(string $uuid, string $credentialUuid): JsonResponse
    {
        $credential = $this->findCredential($uuid, $credentialUuid);

        return response()->json([
            'data' => $this->formatCredential($credential),
        ]);
    }

    /**
     * 新增來源系統憑證。
     */
    public function store(StoreSystemCredentialRequest $request, string $uuid): JsonResponse
    {
        $system = $this->findSystem($uuid);

        // 使用 PHP 安全亂數產生 256-bit Token。
        $plainToken = 'mss_' . bin2hex(random_bytes(32));

        $credential = $system->credentials()->create([
            'name' => $request->validated('name'),
            'token_type' => $request->validated('token_type')
                ?? CredentialTokenType::Message,
            'notes' => $request->validated('notes'),
            'expires_at' => $request->validated('expires_at'),
            'token_encrypted' => Crypt::encryptString($plainToken),
            'enabled' => true,
        ]);

        return response()->json([
            'message' => '憑證建立成功，請妥善保存 Token。',
            'data' => [
                ...$this->formatCredential($credential),
                'token' => $plainToken,
            ],
        ], 201);
    }

    /**
     * 修改憑證資料。
     *
     * 不允許透過此 API 修改 Token 類型或 Token。
     */
    public function update(
        UpdateSystemCredentialRequest $request,
        string $uuid,
        string $credentialUuid
    ): JsonResponse {
        $credential = $this->findCredential($uuid, $credentialUuid);

        $credential->update($request->validated());

        return response()->json([
            'message' => '憑證修改成功。',
            'data' => $this->formatCredential($credential->refresh()),
        ]);
    }

    /**
     * 刪除憑證。
     */
    public function destroy(string $uuid, string $credentialUuid): JsonResponse
    {
        $credential = $this->findCredential($uuid, $credentialUuid);

        $credential->delete();

        return response()->json([
            'message' => '憑證刪除成功。',
        ]);
    }

    /**
     * 停用憑證。
     */
    public function disable(string $uuid, string $credentialUuid): JsonResponse
    {
        $credential = $this->findCredential($uuid, $credentialUuid);

        $credential->update([
            'enabled' => false,
        ]);

        return response()->json([
            'message' => '憑證停用成功。',
            'data' => $this->formatCredential($credential->refresh()),
        ]);
    }

    /**
     * 啟用憑證。
     */
    public function enable(string $uuid, string $credentialUuid): JsonResponse
    {
        $credential = $this->findCredential($uuid, $credentialUuid);

        $credential->update([
            'enabled' => true,
        ]);

        return response()->json([
            'message' => '憑證啟用成功。',
            'data' => $this->formatCredential($credential->refresh()),
        ]);
    }

    /**
     * 重新產生憑證 Token。
     *
     * 舊 Token 會立即失效，新 Token 只回傳這一次。
     */
    public function regenerateToken(string $uuid, string $credentialUuid): JsonResponse
    {
        $credential = $this->findCredential($uuid, $credentialUuid);

        $plainToken = 'mss_' . bin2hex(random_bytes(32));

        $credential->update([
            'token_encrypted' => Crypt::encryptString($plainToken),
        ]);

        return response()->json([
            'message' => 'Token 重新產生成功，舊 Token 已失效，請妥善保存新 Token。',
            'data' => [
                ...$this->formatCredential($credential->refresh()),
                'token' => $plainToken,
            ],
        ]);
    }

    /**
     * 根據 UUID 取得來源系統。
     */
    private function findSystem(string $uuid): System
    {
        return System::where('uuid', $uuid)->firstOrFail();
    }

    /**
     * 根據來源系統 UUID 與憑證 UUID 取得憑證。
     *
     * 透過所屬系統的關聯查詢，避免操作到其他系統的憑證。
     */
    private function findCredential(
        string $uuid,
        string $credentialUuid
    ): SystemCredential {
        $system = $this->findSystem($uuid);

        return $system->credentials()
            ->where('uuid', $credentialUuid)
            ->firstOrFail();
    }

    /**
     * 整理憑證回傳資料。
     *
     * 刻意不回傳 token_encrypted，也不回傳明文 Token。
     */
    private function formatCredential(SystemCredential $credential): array
    {
        return [
            'uuid' => $credential->uuid,
            'name' => $credential->name,
            'token_type' => $credential->token_type->value,
            'notes' => $credential->notes,
            'expires_at' => $credential->expires_at,
            'last_used_at' => $credential->last_used_at,
            'enabled' => $credential->enabled,
            'created_at' => $credential->created_at,
            'updated_at' => $credential->updated_at,
        ];
    }
}