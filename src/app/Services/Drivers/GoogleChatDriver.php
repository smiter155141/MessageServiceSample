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
 * Google Chat Incoming Webhook 訊息派送 Driver。
 */
class GoogleChatDriver implements DeliveryProviderDriver
{
    public function __construct(
        private readonly DeliveryEndpointCredentialService $credentialService,
    ) {}

    /**
     * 發送 Google Chat 訊息。
     */
    public function send(
        Message $message,
        DeliveryEndpoint $endpoint,
        DeliveryTask $task,
    ): DeliveryResult {
        $credentials = $this->credentialService->getCredentials($endpoint);

        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->post($credentials['webhook_url'], [
                    'text' => $task->content,
                ]);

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
                    ? ($responseBody['error']['message'] ?? 'Google Chat API 發送失敗。')
                    : 'Google Chat API 發送失敗。',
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