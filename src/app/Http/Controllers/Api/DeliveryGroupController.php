<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliveryGroupRequest;
use App\Http\Requests\UpdateDeliveryGroupRequest;
use App\Models\DeliveryGroup;
use Illuminate\Http\JsonResponse;

class DeliveryGroupController extends Controller
{
    /**
     * 取得派送群組列表。
     */
    public function index(): JsonResponse
    {
        $groups = DeliveryGroup::query()
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $groups->map(
                fn(DeliveryGroup $group) => $this->formatGroup($group)
            ),
        ]);
    }

    /**
     * 取得單一派送群組。
     */
    public function show(string $uuid): JsonResponse
    {
        $group = $this->findGroup($uuid);

        return response()->json([
            'data' => $this->formatGroup($group),
        ]);
    }

    /**
     * 新增派送群組。
     */
    public function store(StoreDeliveryGroupRequest $request): JsonResponse
    {
        $group = DeliveryGroup::create($request->validated())->refresh();

        return response()->json([
            'message' => '派送群組建立成功。',
            'data' => $this->formatGroup($group),
        ], 201);
    }

    /**
     * 修改派送群組。
     */
    public function update(
        UpdateDeliveryGroupRequest $request,
        string $uuid
    ): JsonResponse {
        $group = $this->findGroup($uuid);

        $group->update($request->validated());

        return response()->json([
            'message' => '派送群組修改成功。',
            'data' => $this->formatGroup($group->refresh()),
        ]);
    }

    /**
     * 刪除派送群組。
     */
    public function destroy(string $uuid): JsonResponse
    {
        $group = $this->findGroup($uuid);

        // 有端點關聯或訊息紀錄時，不允許刪除。
        if (
            $group->groupEndpoints()->exists()
            || $group->messages()->exists()
        ) {
            return response()->json([
                'message' => '此派送群組已有端點關聯或訊息紀錄，無法刪除。',
            ], 409);
        }

        $group->delete();

        return response()->json([
            'message' => '派送群組刪除成功。',
        ]);
    }

    /**
     * 停用派送群組。
     */
    public function disable(string $uuid): JsonResponse
    {
        $group = $this->findGroup($uuid);

        $group->update([
            'enabled' => false,
        ]);

        return response()->json([
            'message' => '派送群組停用成功。',
            'data' => $this->formatGroup($group->refresh()),
        ]);
    }

    /**
     * 啟用派送群組。
     */
    public function enable(string $uuid): JsonResponse
    {
        $group = $this->findGroup($uuid);

        $group->update([
            'enabled' => true,
        ]);

        return response()->json([
            'message' => '派送群組啟用成功。',
            'data' => $this->formatGroup($group->refresh()),
        ]);
    }

    /**
     * 依 UUID 取得派送群組。
     */
    private function findGroup(string $uuid): DeliveryGroup
    {
        return DeliveryGroup::where('uuid', $uuid)->firstOrFail();
    }

    /**
     * 整理派送群組回傳資料。
     */
    private function formatGroup(DeliveryGroup $group): array
    {
        return [
            'uuid' => $group->uuid,
            'code' => $group->code,
            'name' => $group->name,
            'description' => $group->description,
            'default_retention_days' => $group->default_retention_days,
            'enabled' => $group->enabled,
            'created_at' => $group->created_at,
            'updated_at' => $group->updated_at,
        ];
    }
}
