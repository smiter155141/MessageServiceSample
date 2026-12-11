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
 * Discord Bot 訊息派送 Driver。
 */
class DiscordDriver implements DeliveryProviderDriver
{
    public function __construct(
        private readonly DeliveryEndpointCredentialService $credentialService,
    ) {}

    /**
     * 發送 Discord 訊息。
     */
    public function send(
        Message $message,
        DeliveryEndpoint $endpoint,
        DeliveryTask $task,
    ): DeliveryResult {
        $credentials = $this->credentialService->getCredentials($endpoint);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bot '.$credentials['bot_token'],
            ])
                ->acceptJson()
                ->timeout(10)
                ->post(
                    "https://discord.com/api/v10/channels/{$credentials['channel_id']}/messages",
                    [
                        'content' => $task->content,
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
                errorCode: isset($responseBody['code'])
                    ? (string) $responseBody['code']
                    : null,
                errorMessage: $responseBody['message'] ?? 'Discord API 發送失敗。',
                response: is_array($responseBody) ? $responseBody : null,
            );
        } catch (ConnectionException $exception) {
            return new DeliveryResult(
                success: false,
                errorCode: 'connection_error',
                errorMessage: $exception->getMessage(),
            );
        }
    }
}