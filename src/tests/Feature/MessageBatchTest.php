<?php

namespace Tests\Feature;

use App\Enums\CredentialTokenType;
use App\Enums\DeliveryTaskStatus;
use App\Enums\MessageStatus;
use App\Enums\MiddlewareAlias;
use App\Enums\SystemEnvironment;
use App\Jobs\ProcessMessageJob;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryGroup;
use App\Models\DeliveryGroupEndpoint;
use App\Models\Message;
use App\Models\System;
use App\Models\SystemCredential;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MessageBatchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 確認外部系統可以成功建立訊息及派送任務。
     */
    public function test_message_batch_creates_message_and_delivery_task(): void
    {
        Queue::fake();

        $token = 'test_message_token';

        // 建立來源系統。
        $system = System::create([
            'code' => 'test-system',
            'name' => 'Test System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        // 建立 Message Token 憑證。
        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Test Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        // 建立傳送群組。
        $group = DeliveryGroup::create([
            'code' => 'test-group',
            'name' => 'Test Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 建立 Discord 傳送端點。
        $endpoint = DeliveryEndpoint::create([
            'provider' => 'discord',
            'environment' => SystemEnvironment::Development,
            'code' => 'test-discord',
            'name' => 'Test Discord',
            'credentials_encrypted' => Crypt::encryptString(
                json_encode([
                    'bot_token' => 'test-bot-token',
                    'channel_id' => 'test-channel-id',
                ], JSON_THROW_ON_ERROR),
            ),
            'queue_name' => 'test-discord',
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 1000,
            'enabled' => true,
        ]);

        // 建立群組與端點的關聯。
        DeliveryGroupEndpoint::create([
            'delivery_group_id' => $group->id,
            'delivery_endpoint_id' => $endpoint->id,
            'enabled' => true,
        ]);

        $response = $this
            ->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => [
                            $group->uuid,
                        ],
                        'content' => '這是一則 API Feature Test 訊息。',
                    ],
                ],
            ]);

        // 確認 API 回應成功。
        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('succeeded', 1)
            ->assertJsonPath('failed', 0)
            ->assertJsonPath('results.0.success', true)
            ->assertJsonPath('results.0.used_failure_group', false)
            ->assertJsonPath('results.0.actual_group_uuid', $group->uuid)
            ->assertJsonPath(
                'results.0.message_status',
                MessageStatus::Pending->value,
            );

        // 確認建立一筆 Message。
        $this->assertDatabaseCount('messages', 1);

        $message = Message::query()->firstOrFail();

        $this->assertSame($system->id, $message->system_id);
        $this->assertSame($group->id, $message->delivery_group_id);
        $this->assertSame(
            $group->uuid,
            $message->requested_delivery_group_uuid,
        );
        $this->assertSame(
            '這是一則 API Feature Test 訊息。',
            $message->content,
        );
        $this->assertSame(MessageStatus::Pending, $message->status);

        // 確認建立一筆 Delivery Task。
        $this->assertDatabaseCount('delivery_tasks', 1);

        $this->assertDatabaseHas('delivery_tasks', [
            'message_id' => $message->id,
            'delivery_endpoint_id' => $endpoint->id,
            'sequence' => 1,
            'total_parts' => 1,
            'status' => DeliveryTaskStatus::Pending->value,
        ]);

        // 確認有派發 ProcessMessageJob，但不實際執行。
        Queue::assertPushed(
            ProcessMessageJob::class,
            fn (ProcessMessageJob $job): bool => $job->messageId === $message->id,
        );
    }

    /**
     * 確認使用無效 Token 時，API 會拒絕請求且不建立訊息資料。
     */
    public function test_message_batch_rejects_invalid_token(): void
    {
        $system = System::create([
            'code' => 'invalid-token-system',
            'name' => 'Invalid Token System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        // 建立一組有效憑證，但 API 呼叫時不使用這組 Token。
        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Valid Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString('valid_message_token'),
            'enabled' => true,
        ]);

        $response = $this
            ->withToken('invalid_message_token')
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => [
                            '00000000-0000-4000-8000-000000000001',
                        ],
                        'content' => '這是一則無效 Token 測試訊息。',
                    ],
                ],
            ]);

        // 確認 API 拒絕請求。
        $response->assertUnauthorized();

        // 確認沒有建立任何訊息或派送任務。
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('delivery_tasks', 0);
    }

    /**
     * 確認 Management Token 不能呼叫 Message API。
     */
    public function test_message_batch_rejects_management_token(): void
    {
        $system = System::create([
            'code' => 'management-token-system',
            'name' => 'Management Token System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        // 建立有效的 Management Token 憑證。
        $token = 'valid_management_token';

        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Management Credential',
            'token_type' => CredentialTokenType::Management,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        $response = $this
            ->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => [
                            '00000000-0000-4000-8000-000000000001',
                        ],
                        'content' => '這是一則 Management Token 測試訊息。',
                    ],
                ],
            ]);

        $response->assertUnauthorized();

        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('delivery_tasks', 0);
    }

    /**
     * 確認一個派送群組有多個端點時，會建立對應數量的派送任務。
     */
    public function test_message_batch_creates_multiple_delivery_tasks_for_multiple_endpoints(): void
    {
        Queue::fake();

        $token = 'test_multiple_endpoints_token';

        $system = System::create([
            'code' => 'multiple-endpoints-system',
            'name' => 'Multiple Endpoints System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Test Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        $group = DeliveryGroup::create([
            'code' => 'multiple-endpoints-group',
            'name' => 'Multiple Endpoints Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 建立兩個 Discord 端點。
        $endpoints = collect(['first', 'second'])->map(
            function (string $suffix): DeliveryEndpoint {
                return DeliveryEndpoint::create([
                    'provider' => 'discord',
                    'environment' => SystemEnvironment::Development,
                    'code' => "test-discord-{$suffix}",
                    'name' => "Test Discord {$suffix}",
                    'credentials_encrypted' => Crypt::encryptString(
                        json_encode([
                            'bot_token' => "test-bot-token-{$suffix}",
                            'channel_id' => "test-channel-id-{$suffix}",
                        ], JSON_THROW_ON_ERROR),
                    ),
                    'queue_name' => "test-discord-{$suffix}",
                    'rate_limit_count' => 1,
                    'rate_limit_seconds' => 1,
                    'max_content_length' => 1000,
                    'enabled' => true,
                ]);
            },
        );

        // 將兩個端點加入同一個派送群組。
        foreach ($endpoints as $endpoint) {
            DeliveryGroupEndpoint::create([
                'delivery_group_id' => $group->id,
                'delivery_endpoint_id' => $endpoint->id,
                'enabled' => true,
            ]);
        }

        $response = $this
            ->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => [
                            $group->uuid,
                        ],
                        'content' => '這是一則多端點 API Feature Test 訊息。',
                    ],
                ],
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('succeeded', 1)
            ->assertJsonPath('failed', 0);

        // 一個群組只建立一筆 Message。
        $this->assertDatabaseCount('messages', 1);

        $message = Message::query()->firstOrFail();

        // 同一筆 Message 應該建立兩筆 DeliveryTask。
        $this->assertDatabaseCount('delivery_tasks', 2);

        foreach ($endpoints as $endpoint) {
            $this->assertDatabaseHas('delivery_tasks', [
                'message_id' => $message->id,
                'delivery_endpoint_id' => $endpoint->id,
                'sequence' => 1,
                'total_parts' => 1,
                'status' => DeliveryTaskStatus::Pending->value,
            ]);
        }

        Queue::assertPushed(
            ProcessMessageJob::class,
            fn (ProcessMessageJob $job): bool => $job->messageId === $message->id,
        );
    }

    /**
     * 確認同一筆 API Message 指定多個群組時，會分別建立訊息及派送任務。
     */
    public function test_message_batch_creates_messages_for_multiple_groups(): void
    {
        Queue::fake();

        $token = 'test_multiple_groups_token';

        $system = System::create([
            'code' => 'multiple-groups-system',
            'name' => 'Multiple Groups System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Test Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        $groups = collect(['first', 'second'])->map(
            function (string $suffix): array {
                $group = DeliveryGroup::create([
                    'code' => "multiple-groups-{$suffix}",
                    'name' => "Multiple Groups {$suffix}",
                    'default_retention_days' => 365,
                    'enabled' => true,
                ]);

                $endpoint = DeliveryEndpoint::create([
                    'provider' => 'discord',
                    'environment' => SystemEnvironment::Development,
                    'code' => "multiple-groups-discord-{$suffix}",
                    'name' => "Multiple Groups Discord {$suffix}",
                    'credentials_encrypted' => Crypt::encryptString(
                        json_encode([
                            'bot_token' => "test-bot-token-{$suffix}",
                            'channel_id' => "test-channel-id-{$suffix}",
                        ], JSON_THROW_ON_ERROR),
                    ),
                    'queue_name' => "multiple-groups-discord-{$suffix}",
                    'rate_limit_count' => 1,
                    'rate_limit_seconds' => 1,
                    'max_content_length' => 1000,
                    'enabled' => true,
                ]);

                DeliveryGroupEndpoint::create([
                    'delivery_group_id' => $group->id,
                    'delivery_endpoint_id' => $endpoint->id,
                    'enabled' => true,
                ]);

                return [
                    'group' => $group,
                    'endpoint' => $endpoint,
                ];
            },
        );

        $response = $this
            ->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => $groups
                            ->pluck('group')
                            ->map(fn (DeliveryGroup $group): string => $group->uuid)
                            ->all(),
                        'content' => '這是一則多群組 API Feature Test 訊息。',
                    ],
                ],
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('succeeded', 2)
            ->assertJsonPath('failed', 0);

        // 每個群組各建立一筆 Message。
        $this->assertDatabaseCount('messages', 2);

        // 每筆 Message 各自建立一筆 DeliveryTask。
        $this->assertDatabaseCount('delivery_tasks', 2);

        foreach ($groups as $item) {
            $message = Message::query()
                ->where('delivery_group_id', $item['group']->id)
                ->firstOrFail();

            $this->assertSame(
                $system->id,
                $message->system_id,
            );

            $this->assertSame(
                $item['group']->uuid,
                $message->requested_delivery_group_uuid,
            );

            $this->assertDatabaseHas('delivery_tasks', [
                'message_id' => $message->id,
                'delivery_endpoint_id' => $item['endpoint']->id,
                'sequence' => 1,
                'total_parts' => 1,
                'status' => DeliveryTaskStatus::Pending->value,
            ]);
        }

        // 確認兩筆 Message 都有派發 ProcessMessageJob。
        Queue::assertPushed(
            ProcessMessageJob::class,
            2,
        );
    }

    /**
     * 確認原始群組無法使用時，會使用 Failure Group 建立訊息，
     * 且不影響同一批次中其他群組的正常處理。
     */
    public function test_message_batch_uses_failure_group_when_requested_group_has_no_endpoint(): void
    {
        Queue::fake();

        $token = 'test_failure_group_token';

        $system = System::create([
            'code' => 'failure-group-system',
            'name' => 'Failure Group System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Test Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        // 建立正常使用的群組。
        $normalGroup = DeliveryGroup::create([
            'code' => 'failure-test-normal',
            'name' => 'Failure Test Normal Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 建立正常群組的端點。
        $normalEndpoint = DeliveryEndpoint::create([
            'provider' => 'discord',
            'environment' => SystemEnvironment::Development,
            'code' => 'failure-test-normal-discord',
            'name' => 'Failure Test Normal Discord',
            'credentials_encrypted' => Crypt::encryptString(
                json_encode([
                    'bot_token' => 'test-normal-token',
                    'channel_id' => 'test-normal-channel',
                ], JSON_THROW_ON_ERROR),
            ),
            'queue_name' => 'failure-test-normal',
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 1000,
            'enabled' => true,
        ]);

        DeliveryGroupEndpoint::create([
            'delivery_group_id' => $normalGroup->id,
            'delivery_endpoint_id' => $normalEndpoint->id,
            'enabled' => true,
        ]);

        // 建立沒有任何端點的原始群組，觸發 Failure Group fallback。
        $unavailableGroup = DeliveryGroup::create([
            'code' => 'failure-test-unavailable',
            'name' => 'Failure Test Unavailable Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 建立預設 Failure Group。
        $failureGroup = DeliveryGroup::create([
            'code' => 'failure-test-fallback',
            'name' => 'Failure Test Fallback Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        $failureEndpoint = DeliveryEndpoint::create([
            'provider' => 'discord',
            'environment' => SystemEnvironment::Development,
            'code' => 'failure-test-fallback-discord',
            'name' => 'Failure Test Fallback Discord',
            'credentials_encrypted' => Crypt::encryptString(
                json_encode([
                    'bot_token' => 'test-fallback-token',
                    'channel_id' => 'test-fallback-channel',
                ], JSON_THROW_ON_ERROR),
            ),
            'queue_name' => 'failure-test-fallback',
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 1000,
            'enabled' => true,
        ]);

        DeliveryGroupEndpoint::create([
            'delivery_group_id' => $failureGroup->id,
            'delivery_endpoint_id' => $failureEndpoint->id,
            'enabled' => true,
        ]);

        // 設定測試專用的 Development Failure Group。
        config([
            'services.mss.failure_groups.development' => $failureGroup->uuid,
        ]);

        $response = $this
            ->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => [
                            $normalGroup->uuid,
                            $unavailableGroup->uuid,
                        ],
                        'content' => '這是一則 Failure Group Feature Test 訊息。',
                    ],
                ],
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('succeeded', 1)
            ->assertJsonPath('failed', 1)
            ->assertJsonPath('results.0.success', true)
            ->assertJsonPath('results.0.used_failure_group', false)
            ->assertJsonPath('results.0.actual_group_uuid', $normalGroup->uuid)
            ->assertJsonPath('results.1.success', false)
            ->assertJsonPath('results.1.used_failure_group', true)
            ->assertJsonPath('results.1.requested_group_uuid', $unavailableGroup->uuid)
            ->assertJsonPath('results.1.actual_group_uuid', $failureGroup->uuid);

        // 正常群組與 Failure Group 各建立一筆 Message。
        $this->assertDatabaseCount('messages', 2);

        // 兩筆 Message 各建立一筆 DeliveryTask。
        $this->assertDatabaseCount('delivery_tasks', 2);

        $normalMessage = Message::query()
            ->where('delivery_group_id', $normalGroup->id)
            ->firstOrFail();

        $fallbackMessage = Message::query()
            ->where('delivery_group_id', $failureGroup->id)
            ->firstOrFail();

        $this->assertSame(
            $normalGroup->uuid,
            $normalMessage->requested_delivery_group_uuid,
        );

        // 實際使用 Failure Group，但保留原始指定群組 UUID。
        $this->assertSame(
            $unavailableGroup->uuid,
            $fallbackMessage->requested_delivery_group_uuid,
        );

        $this->assertDatabaseHas('delivery_tasks', [
            'message_id' => $normalMessage->id,
            'delivery_endpoint_id' => $normalEndpoint->id,
        ]);

        $this->assertDatabaseHas('delivery_tasks', [
            'message_id' => $fallbackMessage->id,
            'delivery_endpoint_id' => $failureEndpoint->id,
        ]);

        Queue::assertPushed(ProcessMessageJob::class, 2);
    }

    /**
     * 確認原始群組與 Failure Group 都無法使用時，
     * API 會回報失敗，且不會建立 Message 或 DeliveryTask。
     */
    public function test_message_batch_fails_when_failure_group_has_no_endpoint(): void
    {
        Queue::fake();

        $token = 'test_failure_group_failure_token';

        $system = System::create([
            'code' => 'failure-group-failure-system',
            'name' => 'Failure Group Failure System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Test Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        // 建立沒有任何端點的原始群組。
        $unavailableGroup = DeliveryGroup::create([
            'code' => 'failure-test-original-empty',
            'name' => 'Failure Test Original Empty Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 建立同樣沒有任何端點的 Failure Group。
        $failureGroup = DeliveryGroup::create([
            'code' => 'failure-test-fallback-empty',
            'name' => 'Failure Test Fallback Empty Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 設定測試專用的 Development Failure Group。
        config([
            'services.mss.failure_groups.development' => $failureGroup->uuid,
        ]);

        $response = $this
            ->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
                'messages' => [
                    [
                        'group_uuids' => [
                            $unavailableGroup->uuid,
                        ],
                        'content' => '這是一則 Failure Group 失敗 Feature Test 訊息。',
                    ],
                ],
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('succeeded', 0)
            ->assertJsonPath('failed', 1)
            ->assertJsonPath('results.0.success', false)
            ->assertJsonPath('results.0.used_failure_group', true)
            ->assertJsonPath('results.0.requested_group_uuid', $unavailableGroup->uuid);

        // 原始群組與 Failure Group 都無法派送，不應留下任何資料。
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('delivery_tasks', 0);

        // 沒有成功建立 Message，因此不應派送 ProcessMessageJob。
        Queue::assertNothingPushed();
    }

    /**
     * 確認 Message API 每個來源系統每秒最多只能呼叫 10 次。
     */
    public function test_message_batch_is_rate_limited_to_10_requests_per_second(): void
    {
        $token = 'test_rate_limit_token';

        // 建立來源系統。
        $system = System::create([
            'code' => 'rate-limit-system',
            'name' => 'Rate Limit System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        // 建立 Message Token 憑證。
        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Rate Limit Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        // 測試時只保留每秒 10 次限制，
        // 避免每分鐘 120 次限制干擾本測試。
        RateLimiter::for(MiddlewareAlias::Message->value, function (Request $request) {
            $system = $request->attributes->get('authenticated_system');

            return Limit::perSecond(10)->by($system->uuid);
        });

        // 前 10 次請求應通過 Rate Limiting Middleware。
        // 故意不傳入 messages，讓請求在後續 Form Request 驗證時回傳 422。
        for ($i = 0; $i < 10; $i++) {
            $this->withToken($token)
                ->postJson('/api/messages/batch', [
                    'system_uuid' => $system->uuid,
                ])
                ->assertUnprocessable();
        }

        // 第 11 次請求應被 Rate Limiting Middleware 拒絕。
        $this->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
            ])
            ->assertTooManyRequests();
    }

    /**
     * 確認 Message API 每個來源系統每分鐘最多只能呼叫 120 次。
     */
    public function test_message_batch_is_rate_limited_to_120_requests_per_minute(): void
    {
        $token = 'test_minute_rate_limit_token';

        // 建立來源系統。
        $system = System::create([
            'code' => 'minute-rate-limit-system',
            'name' => 'Minute Rate Limit System',
            'environment' => SystemEnvironment::Development,
            'is_enabled' => true,
        ]);

        // 建立 Message Token 憑證。
        SystemCredential::create([
            'system_id' => $system->id,
            'name' => 'Minute Rate Limit Message Credential',
            'token_type' => CredentialTokenType::Message,
            'token_encrypted' => Crypt::encryptString($token),
            'enabled' => true,
        ]);

        // 測試時只保留每分鐘 120 次限制，
        // 避免每秒 10 次限制干擾本測試。
        RateLimiter::for(MiddlewareAlias::Message->value, function (Request $request) {
            $system = $request->attributes->get('authenticated_system');

            return Limit::perMinute(120)->by($system->uuid);
        });

        // 前 120 次請求應通過 Rate Limiting Middleware。
        // 故意不傳入 messages，讓請求在後續 Form Request 驗證時回傳 422。
        for ($i = 0; $i < 120; $i++) {
            $this->withToken($token)
                ->postJson('/api/messages/batch', [
                    'system_uuid' => $system->uuid,
                ])
                ->assertUnprocessable();
        }

        // 第 121 次請求應被 Rate Limiting Middleware 拒絕。
        $this->withToken($token)
            ->postJson('/api/messages/batch', [
                'system_uuid' => $system->uuid,
            ])
            ->assertTooManyRequests();
    }
}
