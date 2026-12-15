<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeliveryGroupEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'delivery_endpoint_uuid' => [
                'required',
                'string',
                'uuid',
                Rule::exists('delivery_endpoints', 'uuid'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_endpoint_uuid.required' => '請選擇傳送端點。',
            'delivery_endpoint_uuid.uuid' => '傳送端點 UUID 格式錯誤。',
            'delivery_endpoint_uuid.exists' => '指定的傳送端點不存在。',
        ];
    }
}