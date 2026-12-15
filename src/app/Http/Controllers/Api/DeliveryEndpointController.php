<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeliveryProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeliveryEndpointRequest;
use App\Http\Requests\UpdateDeliveryEndpointRequest;
use App\Models\DeliveryEndpoint;
use App\Services\DeliveryEndpointCredentialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

class DeliveryEndpointController extends Controller
{
    /**
     * 取得派送端點列表。
     *
     * 列表不回傳任何憑證資訊。
     */
    public function index(): JsonResponse
    {
        $endpoints = DeliveryEndpoint::query()
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $endpoints->map(
                fn(DeliveryEndpoint $endpoint) => $this->formatEndpoint($endpoint)
            ),
        ]);
    }

    /**
     * 取得單一派送端點。
     *
     * 詳細資料會回傳解密後的憑證。
     *
     * @throws JsonException
     */
    public function show(
        string $uuid,
        DeliveryEndpointCredentialService $credentialService,
    ): JsonResponse {
        $endpoint = $this->findEndpoint($uuid);

        return response()->json([
            'data' => [
                ...$this->formatEndpoint($endpoint),
                'credentials' => $credentialService->getCredentials($endpoint),
            ],
        ]);
    }

    /**
     * 新增派送端點。
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     */
    public function store(
        StoreDeliveryEndpointRequest $request,
        DeliveryEndpointCredentialService $credentialService,
    ): JsonResponse {
        $data = $request->validated();

        $credentials = $data['credentials'];
        unset($data['credentials']);

        $endpoint = DB::transaction(function () use (
            $data,
            $credentials,
            $credentialService,
        ): DeliveryEndpoint {
            $endpoint = DeliveryEndpoint::create([
                ...$data,
                'credentials_encrypted' => '',
            ]);

            $credentialService->update($endpoint, $credentials);

            return $endpoint->refresh();
        });

        return response()->json([
            'message' => '派送端點建立成功。',
            'data' => $this->formatEndpoint($endpoint),
        ], 201);
    }

    /**
     * 修改派送端點。
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     */
    public function update(
        UpdateDeliveryEndpointRequest $request,
        string $uuid,
        DeliveryEndpointCredentialService $credentialService,
    ): JsonResponse {
        $endpoint = $this->findEndpoint($uuid);

        $data = $request->validated();

        $credentials = $data['credentials'] ?? null;
        unset($data['credentials']);

        DB::transaction(function () use (
            $endpoint,
            $data,
            $credentials,
            $credentialService,
        ): void {
            if ($data !== []) {
                $endpoint->update($data);
            }

            if ($credentials !== null) {
                $credentialService->update($endpoint, $credentials);
            }
        });

        return response()->json([
            'message' => '派送端點修改成功。',
            'data' => $this->formatEndpoint($endpoint->refresh()),
        ]);
    }

    /**
     * 刪除派送端點。
     */
    public function destroy(string $uuid): JsonResponse
    {
        $endpoint = $this->findEndpoint($uuid);

        // 有群組關聯或派送任務紀錄時，不允許刪除。
        if (
            $endpoint->groupEndpoints()->exists()
            || $endpoint->deliveryTasks()->exists()
        ) {
            return response()->json([
                'message' => '此派送端點已有群組關聯或派送任務紀錄，無法刪除。',
            ], 409);
        }

        $endpoint->delete();

        return response()->json([
            'message' => '派送端點刪除成功。',
        ]);
    }

    /**
     * 停用派送端點。
     */
    public function disable(string $uuid): JsonResponse
    {
        $endpoint = $this->findEndpoint($uuid);

        $endpoint->update([
            'enabled' => false,
        ]);

        return response()->json([
            'message' => '派送端點停用成功。',
            'data' => $this->formatEndpoint($endpoint->refresh()),
        ]);
    }

    /**
     * 啟用派送端點。
     */
    public function enable(string $uuid): JsonResponse
    {
        $endpoint = $this->findEndpoint($uuid);

        $endpoint->update([
            'enabled' => true,
        ]);

        return response()->json([
            'message' => '派送端點啟用成功。',
            'data' => $this->formatEndpoint($endpoint->refresh()),
        ]);
    }

    /**
     * 依 UUID 取得派送端點。
     */
    private function findEndpoint(string $uuid): DeliveryEndpoint
    {
        return DeliveryEndpoint::where('uuid', $uuid)->firstOrFail();
    }

    /**
     * 整理派送端點回傳資料。
     *
     * 不包含加密或解密後的憑證。
     *
     * @return array<string, mixed>
     */
    private function formatEndpoint(DeliveryEndpoint $endpoint): array
    {
        return [
            'uuid' => $endpoint->uuid,
            'provider' => $endpoint->provider->value,
            'provider_label' => $endpoint->provider->label(),
            'environment' => $endpoint->environment->value,
            'environment_label' => $endpoint->environment->label(),
            'code' => $endpoint->code,
            'name' => $endpoint->name,
            'description' => $endpoint->description,
            'queue_name' => $endpoint->queue_name,
            'rate_limit_count' => $endpoint->rate_limit_count,
            'rate_limit_seconds' => $endpoint->rate_limit_seconds,
            'concurrency_limit' => $endpoint->concurrency_limit,
            'max_content_length' => $endpoint->max_content_length,
            'enabled' => $endpoint->enabled,
            'created_at' => $endpoint->created_at,
            'updated_at' => $endpoint->updated_at,
        ];
    }
}