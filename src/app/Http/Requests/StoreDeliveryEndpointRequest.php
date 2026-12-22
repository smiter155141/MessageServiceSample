<?php

namespace App\Http\Requests;

use App\Enums\DeliveryProvider;
use App\Enums\SystemEnvironment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeliveryEndpointRequest extends FormRequest
{
    /**
     * 判斷是否允許執行此請求。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 取得驗證規則。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $provider = DeliveryProvider::tryFrom(
            (string) $this->input('provider')
        );

        $credentialFields = match ($provider) {
            DeliveryProvider::Discord => [
                'bot_token',
                'channel_id',
            ],
            DeliveryProvider::GoogleChat => [
                'webhook_url',
            ],
            DeliveryProvider::LINE => [
                'channel_access_token',
                'recipient_id',
            ],
            default => [],
        };

        return [
            'provider' => [
                'required',
                Rule::enum(DeliveryProvider::class),
            ],
            'environment' => [
                'required',
                Rule::enum(SystemEnvironment::class),
            ],
            'code' => [
                'required',
                'string',
                'max:100',
                'unique:delivery_endpoints,code',
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'credentials' => $credentialFields
                ? [
                    'required',
                    'array:' . implode(',', $credentialFields),
                ]
                : [
                    'required',
                    'array',
                ],
            ...collect($credentialFields)->mapWithKeys(
                fn(string $field): array => [
                    "credentials.{$field}" => [
                        'required',
                        'string',
                        'max:10000',
                    ],
                ],
            )->all(),
            'queue_name' => [
                'required',
                'string',
                'max:150',
                'unique:delivery_endpoints,queue_name',
            ],
            'rate_limit_count' => [
                'sometimes',
                'integer',
                'min:1',
            ],
            'rate_limit_seconds' => [
                'sometimes',
                'integer',
                'min:1',
            ],
            'max_content_length' => [
                'sometimes',
                'integer',
                'min:1',
            ],
        ];
    }
}
