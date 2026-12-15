<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSystemCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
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
            'notes' => '憑證備註',
            'expires_at' => '到期時間',
        ];
    }
}