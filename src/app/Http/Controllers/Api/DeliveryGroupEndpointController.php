<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliveryGroupEndpointRequest;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryGroup;
use App\Models\DeliveryGroupEndpoint;
use Illuminate\Http\JsonResponse;

class DeliveryGroupEndpointController extends Controller
{
    /**
     * 查詢指定群組所關聯的傳送端點。
     */
    public function index(string $groupUuid): JsonResponse
    {
        $group = DeliveryGroup::where('uuid', $groupUuid)->firstOrFail();

        $groupEndpoints = $group->groupEndpoints()
            ->with('deliveryEndpoint')
            ->get();

        return response()->json([
            'data' => $groupEndpoints->map(function (DeliveryGroupEndpoint $groupEndpoint) {
                $endpoint = $groupEndpoint->deliveryEndpoint;

                return [
                    'uuid' => $endpoint->uuid,
                    'provider' => $endpoint->provider->value,
                    'environment' => $endpoint->environment->value,
                    'code' => $endpoint->code,
                    'name' => $endpoint->name,
                    'endpoint_enabled' => $endpoint->enabled,
                    'enabled' => $groupEndpoint->enabled,
                ];
            }),
        ]);
    }

    /**
     * 新增群組與傳送端點的關聯。
     */
    public function store(
        StoreDeliveryGroupEndpointRequest $request,
        string $groupUuid
    ): JsonResponse {
        $group = DeliveryGroup::where('uuid', $groupUuid)->firstOrFail();

        $endpoint = DeliveryEndpoint::where(
            'uuid',
            $request->validated('delivery_endpoint_uuid')
        )->firstOrFail();

        $exists = $group->groupEndpoints()
            ->where('delivery_endpoint_id', $endpoint->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => '此群組已經關聯該傳送端點。',
            ], 409);
        }

        $groupEndpoint = $group->groupEndpoints()->create([
            'delivery_endpoint_id' => $endpoint->id,
        ]);

        $groupEndpoint->refresh();

        return response()->json([
            'message' => '傳送端點關聯新增成功。',
            'data' => [
                'uuid' => $endpoint->uuid,
                'provider' => $endpoint->provider->value,
                'environment' => $endpoint->environment->value,
                'code' => $endpoint->code,
                'name' => $endpoint->name,
                'endpoint_enabled' => $endpoint->enabled,
                'enabled' => $groupEndpoint->enabled,
            ],
        ], 201);
    }

    /**
     * 移除指定群組與傳送端點的關聯。
     */
    public function destroy(
        string $groupUuid,
        string $endpointUuid
    ): JsonResponse {
        $group = DeliveryGroup::where('uuid', $groupUuid)->firstOrFail();

        $endpoint = DeliveryEndpoint::where('uuid', $endpointUuid)
            ->firstOrFail();

        $groupEndpoint = $group->groupEndpoints()
            ->where('delivery_endpoint_id', $endpoint->id)
            ->firstOrFail();

        $groupEndpoint->delete();

        return response()->json([
            'message' => '傳送端點關聯刪除成功。',
        ]);
    }
}
