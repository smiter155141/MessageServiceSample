<?php

namespace Tests\Feature;

use App\Enums\DeliveryProvider;
use App\Enums\SystemEnvironment;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryTask;
use App\Services\DeliveryEndpointCredentialService;
use App\Services\Drivers\LineDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineDriverTest extends TestCase
{
    use RefreshDatabase;

    /**
     * LINE Driver 應使用解密後的憑證，
     * 正確呼叫 LINE Push Message API。
     */
    public function test_line_driver_sends_push_message_successfully(): void
    {
        $channelAccessToken = 'test-line-channel-access-token';
        $recipientId = 'U1234567890abcdef1234567890abcdef';
        $content = 'MSS PHPUnit LINE delivery test.';
        $requestId = 'test-line-request-id';

        // 建立 LINE 傳送端點。
        $endpoint = DeliveryEndpoint::create([
            'provider' => DeliveryProvider::LINE,
            'environment' => SystemEnvironment::Testing,
            'code' => 'phpunit-line-endpoint',
            'name' => 'PHPUnit LINE Endpoint',
            'credentials_encrypted' => '',
            'queue_name' => 'phpunit-line-queue',
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 2000,
            'enabled' => true,
        ]);

        // 使用正式的 Credential Service 加密並儲存 LINE 憑證。
        app(DeliveryEndpointCredentialService::class)->update(
            $endpoint,
            [
                'channel_access_token' => $channelAccessToken,
                'recipient_id' => $recipientId,
            ],
        );

        // 建立派送任務，只提供 Driver 實際使用的訊息內容。
        $task = new DeliveryTask([
            'content' => $content,
        ]);

        // 模擬外部 LINE API 成功回應。
        Http::fake([
            'api.line.me/v2/bot/message/push' => Http::response([
                'sentMessages' => [
                    [
                        'id' => 'test-line-message-id',
                        'quoteToken' => 'test-line-quote-token',
                    ],
                ],
            ], 200, [
                'x-line-request-id' => $requestId,
            ]),
        ]);

        // 執行真正的 LINE Driver。
        $result = app(LineDriver::class)->send(
            message: new \App\Models\Message(),
            endpoint: $endpoint,
            task: $task,
        );

        // 確認實際送出的 LINE HTTP Request。
        Http::assertSent(function (Request $request) use (
            $channelAccessToken,
            $recipientId,
            $content,
        ): bool {
            return $request->url()
                === 'https://api.line.me/v2/bot/message/push'
                && $request->method() === 'POST'
                && $request->hasHeader(
                    'Authorization',
                    'Bearer ' . $channelAccessToken,
                )
                && $request['to'] === $recipientId
                && $request['messages'] === [
                    [
                        'type' => 'text',
                        'text' => $content,
                    ],
                ];
        });

        // 確認只發出一次 HTTP Request。
        Http::assertSentCount(1);

        // 確認 Driver 正確轉換成功回應。
        $this->assertTrue($result->success);
        $this->assertSame(200, $result->httpStatus);
        $this->assertNull($result->errorCode);
        $this->assertNull($result->errorMessage);
        $this->assertSame(
            'test-line-message-id',
            $result->response['sentMessages'][0]['id'],
        );
    }

    /**
     * LINE API 回傳失敗時，
     * Driver 應保留 HTTP 狀態與錯誤訊息。
     */
    public function test_line_driver_returns_api_error_response(): void
    {
        $endpoint = $this->createLineEndpoint();
        $task = new DeliveryTask([
            'content' => 'LINE API error test.',
        ]);

        Http::fake([
            'api.line.me/v2/bot/message/push' => Http::response([
                'message' => 'The request body has 1 error(s)',
            ], 400),
        ]);

        $result = app(LineDriver::class)->send(
            message: new \App\Models\Message(),
            endpoint: $endpoint,
            task: $task,
        );

        $this->assertFalse($result->success);
        $this->assertSame(400, $result->httpStatus);
        $this->assertNull($result->errorCode);
        $this->assertSame(
            'The request body has 1 error(s)',
            $result->errorMessage,
        );
        $this->assertSame(
            'The request body has 1 error(s)',
            $result->response['message'],
        );

        Http::assertSentCount(1);
    }

    /**
     * LINE API 無法連線時，
     * Driver 應回傳 connection_error。
     */
    public function test_line_driver_returns_connection_error(): void
    {
        $endpoint = $this->createLineEndpoint();
        $task = new DeliveryTask([
            'content' => 'LINE connection error test.',
        ]);

        Http::preventStrayRequests();

        Http::fake([
            'api.line.me/v2/bot/message/push' => Http::failedConnection(),
        ]);

        $result = app(LineDriver::class)->send(
            message: new \App\Models\Message(),
            endpoint: $endpoint,
            task: $task,
        );

        $this->assertFalse($result->success);
        $this->assertNull($result->httpStatus);
        $this->assertSame('connection_error', $result->errorCode);
        $this->assertSame(
            '無法連線至 LINE Messaging API。',
            $result->errorMessage,
        );
        $this->assertNull($result->response);
    }

    /**
     * 建立已加密 LINE 憑證的測試端點。
     */
    private function createLineEndpoint(): DeliveryEndpoint
    {
        $endpoint = DeliveryEndpoint::create([
            'provider' => DeliveryProvider::LINE,
            'environment' => SystemEnvironment::Testing,
            'code' => 'phpunit-line-endpoint',
            'name' => 'PHPUnit LINE Endpoint',
            'credentials_encrypted' => '',
            'queue_name' => 'phpunit-line-queue',
            'rate_limit_count' => 1,
            'rate_limit_seconds' => 1,
            'max_content_length' => 2000,
            'enabled' => true,
        ]);

        app(DeliveryEndpointCredentialService::class)->update(
            $endpoint,
            [
                'channel_access_token' => 'test-line-channel-access-token',
                'recipient_id' => 'U1234567890abcdef1234567890abcdef',
            ],
        );

        return $endpoint;
    }
}
