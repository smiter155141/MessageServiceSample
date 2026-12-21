<?php

namespace Tests\Feature;

use App\Enums\DeliveryAttemptStatus;
use App\Enums\DeliveryProvider;
use App\Enums\DeliveryTaskStatus;
use App\Enums\MessagePriority;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SystemEnvironment;
use App\Jobs\ProcessEndpointJob;
use App\Models\DeliveryAttempt;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryGroup;
use App\Models\DeliveryTask;
use App\Models\Message;
use App\Models\System;
use App\Services\DeliveryEndpointCredentialService;
use App\Services\DeliveryProviderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Mockery;
use Tests\TestCase;

class ProcessEndpointJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 同一端點已有其他 Job 持有鎖時，
     * 應將目前 Job 延遲一秒重新排隊。
     */
    public function test_job_is_released_when_endpoint_lock_is_already_held(): void
    {
        $endpointId = 123;

        // 模擬另一個 Job 已取得相同 Endpoint 的鎖。
        $existingLock = Cache::lock(
            "delivery:endpoint:{$endpointId}",
            180,
        );

        $this->assertTrue($existingLock->get());

        try {
            // 模擬另一則 Message 的派送 Job。
            $job = new ProcessEndpointJob(
                messageId: 456,
                deliveryEndpointId: $endpointId,
            );

            $job->withFakeQueueInteractions();

            // Lock 取得失敗時，應在查詢資料庫前直接釋回 Queue。
            $job->handle(
                Mockery::mock(DeliveryProviderManager::class),
            );

            $job->assertReleased(1);
        } finally {
            // 釋放測試預先取得的 Endpoint 鎖。
            $existingLock->release();
        }
    }

    /**
     * Job 應讀取待派送任務，
     * 並透過實際 Discord Driver 成功發送訊息。
     */
    public function test_job_sends_pending_task_through_discord_driver(): void
    {
        $content = 'MSS PHPUnit Discord delivery test.';
        $botToken = 'test-discord-bot-token';
        $channelId = '123456789012345678';
        $discordMessageId = '987654321098765432';

        // 建立來源系統。
        $system = System::create([
            'code' => 'phpunit-discord',
            'name' => 'PHPUnit Discord Test',
            'description' => 'Discord 派送測試來源系統。',
            'environment' => SystemEnvironment::Testing,
            'is_enabled' => true,
        ]);

        // 建立派送群組。
        $group = DeliveryGroup::create([
            'code' => 'phpunit-discord-group',
            'name' => 'PHPUnit Discord Test Group',
            'default_retention_days' => 365,
            'enabled' => true,
        ]);

        // 建立 Discord 傳送端點。
        $endpoint = DeliveryEndpoint::create([
            'provider' => DeliveryProvider::Discord,
            'environment' => SystemEnvironment::Testing,
            'code' => 'phpunit-discord-endpoint',
            'name' => 'PHPUnit Discord Endpoint',
            'credentials_encrypted' => '',
            'queue_name' => 'phpunit-discord-queue',
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 2000,
            'enabled' => true,
        ]);

        // 使用正式的 Credential Service 加密並儲存 Discord 憑證。
        app(DeliveryEndpointCredentialService::class)->update(
            $endpoint,
            [
                'bot_token' => $botToken,
                'channel_id' => $channelId,
            ],
        );

        // 建立原始訊息。
        $message = new Message([
            'system_id' => $system->id,
            'delivery_group_id' => $group->id,
            'environment' => SystemEnvironment::Testing,
            'message_type' => MessageType::User,
            'priority' => MessagePriority::Normal,
            'content' => $content,
            'scheduled_at' => null,
        ]);

        // 補上由資料庫要求、但不允許批次填入的欄位。
        $message->forceFill([
            'status' => MessageStatus::Pending,
            'retention_days' => 365,
            'delete_at' => now()->addDays(365),
        ]);

        $message->save();

        // 建立待派送任務。
        $task = new DeliveryTask([
            'message_id' => $message->id,
            'delivery_endpoint_id' => $endpoint->id,
            'sequence' => 1,
            'total_parts' => 1,
            'content' => $content,
            'priority' => MessagePriority::Normal,
            'max_attempts' => 3,
        ]);

        $task->forceFill([
            'status' => DeliveryTaskStatus::Pending,
        ]);

        $task->save();

        // 清除此端點可能存在的 RateLimiter 記錄。
        RateLimiter::clear("delivery:rate:{$endpoint->id}");

        // 只模擬外部 Discord API，其他內部程式照常執行。
        Http::fake([
            'discord.com/api/v10/channels/*/messages' => Http::response([
                'id' => $discordMessageId,
                'channel_id' => $channelId,
                'content' => $content,
            ], 200),
        ]);

        // 執行真正的 ProcessEndpointJob 與 Provider Manager。
        $job = new ProcessEndpointJob(
            messageId: $message->id,
            deliveryEndpointId: $endpoint->id,
        );

        $job->handle(
            app(DeliveryProviderManager::class),
        );

        // 確認實際送出的 Discord HTTP Request。
        Http::assertSent(function (Request $request) use (
            $botToken,
            $channelId,
            $content,
        ): bool {
            return $request->url()
                === "https://discord.com/api/v10/channels/{$channelId}/messages"
                && $request->hasHeader(
                    'Authorization',
                    'Bot ' . $botToken,
                )
                && $request['content'] === $content;
        });

        // 確認只發出一次 HTTP Request。
        Http::assertSentCount(1);

        // 重新讀取資料庫中的最新狀態。
        $task->refresh();
        $message->refresh();

        // 確認 DeliveryTask 已成功。
        $this->assertSame(
            DeliveryTaskStatus::Success,
            $task->status,
        );

        $this->assertSame(1, $task->attempt_count);
        $this->assertSame(200, $task->last_http_status);
        $this->assertNotNull($task->sent_at);
        $this->assertNull($task->next_retry_at);

        // 確認 DeliveryAttempt 已成功建立並記錄回應。
        $attempt = DeliveryAttempt::query()
            ->where('delivery_task_id', $task->id)
            ->sole();

        $this->assertSame(1, $attempt->attempt_no);
        $this->assertSame(
            DeliveryAttemptStatus::Success,
            $attempt->status,
        );
        $this->assertSame(200, $attempt->http_status);
        $this->assertSame(
            $discordMessageId,
            $attempt->response['id'],
        );
        $this->assertNotNull($attempt->started_at);
        $this->assertNotNull($attempt->finished_at);

        // 確認原始 Message 的整體派送狀態已更新。
        $this->assertSame(
            MessageStatus::Success,
            $message->status,
        );

        $this->assertNotNull($message->completed_at);
    }
}
