<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('delivery_groups', 'code')
                    ->ignore($this->route('uuid'), 'uuid'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'default_retention_days' => ['sometimes', 'integer', 'min:0'],
            'enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => '群組代碼',
            'name' => '群組名稱',
            'description' => '群組描述',
            'default_retention_days' => '預設保留天數',
            'enabled' => '啟用狀態',
        ];
    }
}