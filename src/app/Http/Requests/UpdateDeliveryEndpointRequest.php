<?php

namespace App\Http\Requests;

use App\Enums\DeliveryProvider;
use App\Models\DeliveryEndpoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryEndpointRequest extends FormRequest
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
        $endpoint = DeliveryEndpoint::where(
            'uuid',
            $this->route('uuid'),
        )->firstOrFail();

        $credentialFields = match ($endpoint->provider) {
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
        };

        return [
            'provider' => [
                'prohibited',
            ],
            'environment' => [
                'prohibited',
            ],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('delivery_endpoints', 'code')
                    ->ignore($endpoint->id),
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'credentials' => [
                'sometimes',
                'required',
                'array:' . implode(',', $credentialFields),
            ],
            ...collect($credentialFields)->mapWithKeys(
                fn(string $field): array => [
                    "credentials.{$field}" => [
                        'required_with:credentials',
                        'string',
                        'max:10000',
                    ],
                ],
            )->all(),
            'queue_name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('delivery_endpoints', 'queue_name')
                    ->ignore($endpoint->id),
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
            'concurrency_limit' => [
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
