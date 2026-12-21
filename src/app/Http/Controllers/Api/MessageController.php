<?php

namespace App\Http\Controllers\Api;

use App\Enums\MessagePriority;
use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\MessageIndexRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Models\DeliveryGroup;
use App\Models\Message;
use App\Models\System;
use App\Services\MessageService;
use Illuminate\Validation\ValidationException;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessageService $messageService,
    ) {}

    /**
     * 查詢訊息列表。
     *
     * 支援依照訊息狀態、類型、優先權、傳送群組及建立日期篩選。
     * 預設依建立時間由新到舊排序。
     */
    public function index(MessageIndexRequest $request)
    {
        $data = $request->validated();

        $query = Message::query()
            ->with([
                'system:id,uuid,code,name,environment',
                'deliveryGroup:id,uuid,code,name',
            ]);

        // 依照訊息狀態篩選。
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        // 依照訊息類型篩選。
        if (! empty($data['message_type'])) {
            $query->where('message_type', $data['message_type']);
        }

        // 依照訊息優先權篩選。
        if (! empty($data['priority'])) {
            $query->where('priority', $data['priority']);
        }

        // 依照實際使用的傳送群組 UUID 篩選。
        if (! empty($data['delivery_group_uuid'])) {
            $query->whereHas('deliveryGroup', function ($groupQuery) use ($data) {
                $groupQuery->where('uuid', $data['delivery_group_uuid']);
            });
        }

        // 篩選建立日期起始時間。
        if (! empty($data['created_from'])) {
            $query->whereDate('created_at', '>=', $data['created_from']);
        }

        // 篩選建立日期結束時間。
        if (! empty($data['created_to'])) {
            $query->whereDate('created_at', '<=', $data['created_to']);
        }

        // 預設每頁 20 筆，最多 100 筆。
        $perPage = $data['per_page'] ?? 20;

        $messages = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        // 整理列表回傳欄位，避免直接回傳完整 Model。
        $messages->through(function (Message $message) {
            return [
                'uuid' => $message->uuid,
                'system' => [
                    'uuid' => $message->system->uuid,
                    'code' => $message->system->code,
                    'name' => $message->system->name,
                    'environment' => $message->system->environment->value,
                ],
                'delivery_group' => [
                    'uuid' => $message->deliveryGroup->uuid,
                    'code' => $message->deliveryGroup->code,
                    'name' => $message->deliveryGroup->name,
                ],
                'requested_delivery_group_uuid' => $message->requested_delivery_group_uuid,
                'environment' => $message->environment->value,
                'message_type' => $message->message_type->value,
                'priority' => $message->priority->value,
                'status' => $message->status->value,
                'scheduled_at' => $message->scheduled_at,
                'completed_at' => $message->completed_at,
                'created_at' => $message->created_at,
            ];
        });

        return response()->json(
            $messages,
            200,
            [],
            JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * 查詢單筆訊息詳細資料。
     */
    public function show(string $uuid)
    {
        $message = Message::query()
            ->with([
                'system:id,uuid,code,name,description,environment,is_enabled',
                'deliveryGroup:id,uuid,code,name,description,enabled',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'uuid' => $message->uuid,
                'system' => [
                    'uuid' => $message->system->uuid,
                    'code' => $message->system->code,
                    'name' => $message->system->name,
                    'environment' => $message->system->environment->value,
                    'is_enabled' => $message->system->is_enabled,
                ],
                'requested_delivery_group_uuid' => $message->requested_delivery_group_uuid,
                'delivery_group' => [
                    'uuid' => $message->deliveryGroup->uuid,
                    'code' => $message->deliveryGroup->code,
                    'name' => $message->deliveryGroup->name,
                    'enabled' => $message->deliveryGroup->enabled,
                ],
                'environment' => $message->environment->value,
                'message_type' => $message->message_type->value,
                'priority' => $message->priority->value,
                'content' => $message->content,
                'status' => $message->status->value,
                'scheduled_at' => $message->scheduled_at,
                'retention_days' => $message->retention_days,
                'delete_at' => $message->delete_at,
                'completed_at' => $message->completed_at,
                'created_at' => $message->created_at,
                'updated_at' => $message->updated_at,
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 查詢指定訊息的所有派送任務。
     *
     * 依照派送端點及訊息分段順序排序。
     * 不回傳端點憑證或完整的派送嘗試紀錄。
     */
    public function tasks(string $uuid)
    {
        $message = Message::query()
            ->where('uuid', $uuid)
            ->firstOrFail();

        $tasks = $message->deliveryTasks()
            ->with([
                'deliveryEndpoint:id,uuid,provider,environment,code,name',
            ])
            ->orderBy('delivery_endpoint_id')
            ->orderBy('sequence')
            ->get();

        return response()->json([
            'data' => $tasks->map(function ($task) {
                $endpoint = $task->deliveryEndpoint;

                return [
                    'uuid' => $task->uuid,
                    'delivery_endpoint' => [
                        'uuid' => $endpoint->uuid,
                        'provider' => $endpoint->provider->value,
                        'environment' => $endpoint->environment->value,
                        'code' => $endpoint->code,
                        'name' => $endpoint->name,
                    ],
                    'sequence' => $task->sequence,
                    'total_parts' => $task->total_parts,
                    'priority' => $task->priority->value,
                    'status' => $task->status->value,
                    'attempt_count' => $task->attempt_count,
                    'max_attempts' => $task->max_attempts,
                    'next_retry_at' => $task->next_retry_at,
                    'last_attempt_at' => $task->last_attempt_at,
                    'sent_at' => $task->sent_at,
                    'last_http_status' => $task->last_http_status,
                    'last_error_code' => $task->last_error_code,
                    'last_error_message' => $task->last_error_message,
                    'created_at' => $task->created_at,
                    'updated_at' => $task->updated_at,
                ];
            }),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 批次建立訊息。
     *
     * 一次 API 請求可以包含多則訊息，每則訊息也可以指定多個傳送群組。
     *
     * 每一組「訊息 × 傳送群組」都會獨立建立 Message 與 Delivery Tasks。
     * 如果原始指定群組不可用，則改用來源系統環境所設定的預設失敗群組。
     *
     * 此方法只負責建立訊息及派送任務，不會等待實際的平台發送結果。
     */
    public function batch(StoreMessageRequest $request)
    {
        // 取得通過 StoreMessageRequest 驗證的資料。
        $data = $request->validated();

        // 取得 VerifyMessageToken Middleware 已經驗證過的來源系統。
        /** @var System $system */
        $system = $request->attributes->get('authenticated_system');

        // 找不到來源系統時，無法判斷訊息所屬系統及其環境，
        // 因此直接結束請求，不進行任何訊息建立。
        if (! $system) {
            return response()->json([
                'success' => false,
                'message' => '找不到指定的來源系統。',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        }

        // 來源系統已存在，但尚未啟用時，不允許建立訊息。
        // 這是整個 API 請求的前置條件，不需要逐筆處理訊息。
        if (! $system->is_enabled) {
            return response()->json([
                'success' => false,
                'message' => '來源系統尚未啟用。',
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        // 儲存每一組「訊息 × 傳送群組」的處理結果。
        // 每筆結果都會記錄建立成功與否，以及是否使用預設失敗群組。
        $results = [];

        // 處理請求中的每一則訊息。
        // messageIndex 是原始 messages 陣列的索引，方便回傳結果時
        // 讓呼叫端知道是哪一則訊息發生問題。
        foreach ($data['messages'] as $messageIndex => $messageData) {

            // 轉換訊息類型為 MessageType Enum。
            // 如果呼叫端沒有提供，預設為 User。
            $messageType = MessageType::from(
                $messageData['message_type'] ?? MessageType::User->value,
            );

            // 轉換訊息優先權為 MessagePriority Enum。
            // 如果呼叫端沒有提供，預設為 Normal。
            $priority = MessagePriority::from(
                $messageData['priority'] ?? MessagePriority::Normal->value,
            );

            // 取得預約發送時間。
            // 沒有提供時使用 null，代表立即建立派送任務。
            $scheduledAt = $messageData['scheduled_at'] ?? null;

            // 一則訊息可能指定多個傳送群組。
            // 每個群組都會獨立建立一筆 Message，不會共用同一筆 Message。
            foreach ($messageData['group_uuids'] as $groupUuid) {

                // 依照呼叫端指定的群組 UUID，尋找原始傳送群組。
                $deliveryGroup = DeliveryGroup::query()
                    ->where('uuid', $groupUuid)
                    ->first();

                // 記錄原始群組不可用的原因。
                // 若原始群組可正常使用，這個值會維持 null。
                $failureReason = null;

                // 情況一：找不到原始群組。
                // 代表呼叫端指定的 UUID 不存在，直接進入預設失敗群組流程。
                if (! $deliveryGroup) {
                    $failureReason = '找不到指定的傳送群組。';
                } else {
                    try {
                        // 情況二：找到了原始群組。
                        // 嘗試透過共用 MessageService 建立訊息與派送任務。
                        //
                        // MessageService 會進一步檢查：
                        // 1. 傳送群組是否啟用。
                        // 2. 是否存在已啟用且符合來源系統環境的派送端點。
                        // 3. 建立 Message 與對應的 Delivery Tasks。
                        //
                        // requestedGroupUuid 記錄呼叫端原本指定的群組 UUID。
                        $message = $this->createMessage(
                            $system,
                            $deliveryGroup,
                            $messageData,
                            $messageType,
                            $priority,
                            $scheduledAt,
                            $groupUuid,
                        );

                        // 原始群組建立成功。
                        // used_failure_group = false 表示沒有使用預設失敗群組。
                        $results[] = $this->successResult(
                            $messageIndex,
                            $groupUuid,
                            $deliveryGroup,
                            $message,
                            false,
                            null,
                        );

                        // 原始群組已成功建立訊息，不需要執行 fallback。
                        // 直接處理下一個群組。
                        continue;
                    } catch (ValidationException $exception) {

                        // 原始群組建立失敗。
                        // 取得 MessageService 回傳的驗證錯誤欄位。
                        $errors = $exception->errors();

                        // 只有 delivery_group 錯誤才允許使用預設失敗群組。
                        //
                        // 例如：
                        // - 傳送群組尚未啟用。
                        // - 沒有符合來源系統環境且已啟用的派送端點。
                        //
                        // 如果是其他驗證錯誤，例如 system 或 content，
                        // 就不應該把它當成群組問題進行 fallback。
                        // 直接將例外往外拋出。
                        if (! array_key_exists('delivery_group', $errors)) {
                            throw $exception;
                        }

                        // 記錄原始群組無法使用的具體原因，
                        // 之後會一併回傳給 API 呼叫端。
                        $failureReason = implode(
                            ' ',
                            $errors['delivery_group'],
                        );
                    }
                }

                // 執行到這裡，代表原始群組不存在或無法正常派送。
                // 根據來源系統的環境，取得對應的預設失敗群組 UUID。
                //
                // 例如：
                // development → MSS_FAILURE_GROUP_DEVELOPMENT
                // testing     → MSS_FAILURE_GROUP_TESTING
                // production  → MSS_FAILURE_GROUP_PRODUCTION
                $failureGroupUuid = config(
                    "services.mss.failure_groups.{$system->environment->value}",
                );

                // 如果沒有設定該環境的預設失敗群組，
                // 就無法進行 fallback，回報此筆群組處理失敗。
                if (! $failureGroupUuid) {
                    $results[] = [
                        'message_index' => $messageIndex,
                        'requested_group_uuid' => $groupUuid,
                        'success' => false,
                        'used_failure_group' => false,
                        'failure_reason' => $failureReason,
                        'error' => '尚未設定此環境的預設失敗群組。',
                    ];

                    // 不影響其他訊息或群組，繼續處理下一個群組。
                    continue;
                }

                // 依照設定的 UUID，尋找預設失敗群組。
                $failureGroup = DeliveryGroup::query()
                    ->where('uuid', $failureGroupUuid)
                    ->first();

                // 設定的預設失敗群組不存在時，
                // 同樣無法進行 fallback。
                if (! $failureGroup) {
                    $results[] = [
                        'message_index' => $messageIndex,
                        'requested_group_uuid' => $groupUuid,
                        'success' => false,
                        'used_failure_group' => false,
                        'failure_reason' => $failureReason,
                        'error' => '找不到設定的預設失敗群組。',
                    ];

                    continue;
                }

                try {
                    // 原始群組不可用，改用預設失敗群組建立訊息。
                    //
                    // 注意：這裡仍然傳入原始 groupUuid，
                    // 因此 Message.requested_delivery_group_uuid
                    // 會保存呼叫端原本指定的群組，而不是 fallback 群組 UUID。
                    $message = $this->createMessage(
                        $system,
                        $failureGroup,
                        $messageData,
                        $messageType,
                        $priority,
                        $scheduledAt,
                        $groupUuid,
                    );

                    // 預設失敗群組成功建立訊息，但原始群組仍然是派送失敗。
                    // used_failure_group = true 表示實際使用了 fallback 群組。
                    // success = false 表示原始指定群組無法正常派送。
                    $results[] = [
                        'message_index' => $messageIndex,
                        'requested_group_uuid' => $groupUuid,
                        'actual_group_uuid' => $failureGroup->uuid,
                        'success' => false,
                        'used_failure_group' => true,
                        'failure_reason' => $failureReason,
                        'message_uuid' => $message->uuid,
                        'message_status' => $message->status->value,
                    ];
                } catch (ValidationException $exception) {

                    // 預設失敗群組也可能無法使用。
                    // 例如群組未啟用，或沒有符合環境的派送端點。
                    // 此時不再嘗試其他群組，回報這筆處理失敗。
                    $results[] = [
                        'message_index' => $messageIndex,
                        'requested_group_uuid' => $groupUuid,
                        'success' => false,
                        'used_failure_group' => true,
                        'failure_reason' => $failureReason,
                        'error' => $exception->getMessage(),
                        'errors' => $exception->errors(),
                    ];
                }
            }
        }

        // 統計所有「訊息 × 傳送群組」的建立結果。
        $successCount = collect($results)
            ->where('success', true)
            ->count();

        // 總處理筆數減去成功筆數，即為失敗筆數。
        $failedCount = count($results) - $successCount;

        // 回傳整批 API 的處理結果。
        //
        // success 只有在所有群組都成功建立訊息時才會是 true。
        // 這裡的成功代表 Message 與 Delivery Tasks 建立成功，
        // 不代表 Discord、Google Chat 或 LINE 已經實際發送成功。
        return response()->json([
            'success' => $failedCount === 0,
            'total' => count($results),
            'succeeded' => $successCount,
            'failed' => $failedCount,
            'results' => $results,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * 透過共用 MessageService 建立訊息。
     */
    private function createMessage(
        System $system,
        DeliveryGroup $deliveryGroup,
        array $messageData,
        MessageType $messageType,
        MessagePriority $priority,
        ?string $scheduledAt,
        string $requestedGroupUuid,
    ): Message {
        return $this->messageService->create(
            $system,
            $deliveryGroup,
            $messageData['content'],
            $messageType,
            $priority,
            $scheduledAt,
            $requestedGroupUuid,
        );
    }

    /**
     * 整理訊息建立成功的回傳資料。
     */
    private function successResult(
        int $messageIndex,
        string $requestedGroupUuid,
        DeliveryGroup $deliveryGroup,
        Message $message,
        bool $usedFailureGroup,
        ?string $failureReason,
    ): array {
        return [
            'message_index' => $messageIndex,
            'requested_group_uuid' => $requestedGroupUuid,
            'actual_group_uuid' => $deliveryGroup->uuid,
            'success' => true,
            'used_failure_group' => $usedFailureGroup,
            'failure_reason' => $failureReason,
            'message_uuid' => $message->uuid,
            'message_status' => $message->status->value,
        ];
    }
}
