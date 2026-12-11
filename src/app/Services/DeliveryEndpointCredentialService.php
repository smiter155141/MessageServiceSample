<?php

namespace App\Services;

use App\Enums\DeliveryProvider;
use App\Models\DeliveryEndpoint;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use JsonException;

class DeliveryEndpointCredentialService
{
    /**
     * 依照 Provider 定義必要的憑證欄位。
     *
     * @return array<int, string>
     */
    private function requiredFields(DeliveryProvider $provider): array
    {
        return match ($provider) {
            DeliveryProvider::Discord => [
                'bot_token',
                'channel_id',
            ],
            DeliveryProvider::GoogleChat => [
                'webhook_url',
            ],
            DeliveryProvider::LINE => [
                'channel_access_token',
                'channel_secret',
            ],
        };
    }

    /**
     * 驗證並加密派送端點憑證。
     *
     * @param array<string, string> $credentials
     *
     * @throws InvalidArgumentException
     * @throws JsonException
     */
    public function update(
        DeliveryEndpoint $endpoint,
        array $credentials,
    ): void {
        $requiredFields = $this->requiredFields($endpoint->provider);

        $missingFields = array_diff(
            $requiredFields,
            array_keys($credentials),
        );

        $unexpectedFields = array_diff(
            array_keys($credentials),
            $requiredFields,
        );

        if ($missingFields !== []) {
            throw new InvalidArgumentException(
                '缺少必要憑證欄位：' . implode(', ', $missingFields),
            );
        }

        if ($unexpectedFields !== []) {
            throw new InvalidArgumentException(
                '包含不支援的憑證欄位：' . implode(', ', $unexpectedFields),
            );
        }

        foreach ($requiredFields as $field) {
            if (
                ! is_string($credentials[$field])
                || trim($credentials[$field]) === ''
            ) {
                throw new InvalidArgumentException(
                    "憑證欄位 {$field} 不可為空。",
                );
            }
        }

        $encryptedCredentials = Crypt::encryptString(
            json_encode($credentials, JSON_THROW_ON_ERROR),
        );

        $endpoint->update([
            'credentials_encrypted' => $encryptedCredentials,
        ]);
    }

    /**
     * 解密並取得派送端點憑證。
     *
     * @return array<string, string>
     *
     * @throws JsonException
     */
    public function getCredentials(DeliveryEndpoint $endpoint): array
    {
        $credentials = Crypt::decryptString(
            $endpoint->credentials_encrypted,
        );

        return json_decode(
            $credentials,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
    }
}
