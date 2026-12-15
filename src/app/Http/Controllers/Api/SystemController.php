<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSystemRequest;
use App\Http\Requests\UpdateSystemRequest;
use App\Models\System;
use Illuminate\Http\JsonResponse;

class SystemController extends Controller
{
    /**
     * 取得來源系統列表。
     */
    public function index(): JsonResponse
    {
        $systems = System::query()
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $systems->map(fn(System $system) => [
                'uuid' => $system->uuid,
                'code' => $system->code,
                'name' => $system->name,
                'description' => $system->description,
                'environment' => $system->environment->value,
                'environment_label' => $system->environment->label(),
                'is_enabled' => $system->is_enabled,
                'created_at' => $system->created_at,
                'updated_at' => $system->updated_at,
            ]),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 取得單一來源系統。
     */
    public function show(string $uuid): JsonResponse
    {
        $system = System::where('uuid', $uuid)->firstOrFail();

        return response()->json([
            'data' => $this->formatSystem($system),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 新增來源系統。
     */
    public function store(StoreSystemRequest $request): JsonResponse
    {
        $data = $request->validated();

        // 沒有明確指定啟用狀態時，預設停用。
        $data['is_enabled'] ??= false;

        $system = System::create($data);

        return response()->json([
            'message' => '系統建立成功。',
            'data' => $this->formatSystem($system),
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 修改來源系統。
     */
    public function update(UpdateSystemRequest $request, string $uuid): JsonResponse
    {
        $system = System::where('uuid', $uuid)->firstOrFail();

        $system->update($request->validated());

        return response()->json([
            'message' => '系統修改成功。',
            'data' => $this->formatSystem($system->refresh()),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 刪除來源系統。
     */
    public function destroy(string $uuid): JsonResponse
    {
        $system = System::where('uuid', $uuid)->firstOrFail();

        // 有憑證或訊息紀錄時，不允許刪除。
        if ($system->credentials()->exists() || $system->messages()->exists()) {
            return response()->json([
                'message' => '此系統已有憑證或訊息紀錄，無法刪除。',
            ], 409, [], JSON_UNESCAPED_UNICODE);
        }

        $system->delete();

        return response()->json([
            'message' => '系統刪除成功。',
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 停用來源系統。
     */
    public function disable(string $uuid): JsonResponse
    {
        $system = System::where('uuid', $uuid)->firstOrFail();

        $system->update([
            'is_enabled' => false,
        ]);

        return response()->json([
            'message' => '系統停用成功。',
            'data' => $this->formatSystem($system->refresh()),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 啟用來源系統。
     */
    public function enable(string $uuid): JsonResponse
    {
        $system = System::where('uuid', $uuid)->firstOrFail();

        $system->update([
            'is_enabled' => true,
        ]);

        return response()->json([
            'message' => '系統啟用成功。',
            'data' => $this->formatSystem($system->refresh()),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 整理來源系統回傳資料。
     */
    private function formatSystem(System $system): array
    {
        return [
            'uuid' => $system->uuid,
            'code' => $system->code,
            'name' => $system->name,
            'description' => $system->description,
            'environment' => $system->environment->value,
            'environment_label' => $system->environment->label(),
            'is_enabled' => $system->is_enabled,
            'created_at' => $system->created_at,
            'updated_at' => $system->updated_at,
        ];
    }
}
