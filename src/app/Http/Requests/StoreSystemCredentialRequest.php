<?php

namespace App\Http\Requests;

use App\Enums\CredentialTokenType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSystemCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 驗證新增來源系統憑證的資料。
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'token_type' => [
                'sometimes',
                'string',
                Rule::enum(CredentialTokenType::class),
            ],
            'notes' => ['nullable', 'string'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    /**
     * 驗證欄位的中文名稱。
     */
    public function attributes(): array
    {
        return [
            'name' => '憑證名稱',
            'token_type' => 'Token 類型',
            'notes' => '憑證備註',
            'expires_at' => '到期時間',
        ];
    }

    /**
     * 自訂驗證錯誤訊息。
     */
    public function messages(): array
    {
        return [
            'token_type.enum' => 'Token 類型不正確。',
        ];
    }
}
