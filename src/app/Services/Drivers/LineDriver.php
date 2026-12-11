<?php

namespace App\Services\Drivers;

use App\Contracts\DeliveryProviderDriver;
use App\Models\DeliveryEndpoint;
use App\Models\DeliveryTask;
use App\Models\Message;
use App\Services\DeliveryEndpointCredentialService;
use App\Services\DeliveryResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * LINE Messaging API 訊息派送 Driver。
 */
class LineDriver implements DeliveryProviderDriver
{
    public function __construct(
        private readonly DeliveryEndpointCredentialService $credentialService,
    ) {}

    /**
     * 發送 LINE Push Message。
     */
    public function send(
        Message $message,
        DeliveryEndpoint $endpoint,
        DeliveryTask $task,
    ): DeliveryResult {
        $credentials = $this->credentialService->getCredentials($endpoint);

        try {
            $response = Http::withToken($credentials['channel_access_token'])
                ->acceptJson()
                ->timeout(10)
                ->post(
                    'https://api.line.me/v2/bot/message/push',
                    [
                        'to' => $credentials['recipient_id'],
                        'messages' => [
                            [
                                'type' => 'text',
                                'text' => $task->content,
                            ],
                        ],
                    ],
                );

            $responseBody = $response->json();

            if ($response->successful()) {
                return new DeliveryResult(
                    success: true,
                    httpStatus: $response->status(),
                    response: is_array($responseBody) ? $responseBody : null,
                );
            }

            return new DeliveryResult(
                success: false,
                httpStatus: $response->status(),
                errorMessage: is_array($responseBody)
                    ? ($responseBody['message'] ?? 'LINE Messaging API 發送失敗。')
                    : 'LINE Messaging API 發送失敗。',
                response: is_array($responseBody) ? $responseBody : null,
            );
        } catch (ConnectionException) {
            return new DeliveryResult(
                success: false,
                errorCode: 'connection_error',
                errorMessage: '無法連線至 LINE Messaging API。',
            );
        }
    }
}