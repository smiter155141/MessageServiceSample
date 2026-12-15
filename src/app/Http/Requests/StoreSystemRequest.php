<?php

namespace App\Http\Requests;

use App\Enums\SystemEnvironment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSystemRequest extends FormRequest
{
    /**
     * 是否允許此請求。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 取得驗證規則。
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('systems', 'code')
                    ->where('environment', $this->input('environment')),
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
            'environment' => [
                'required',
                Rule::enum(SystemEnvironment::class),
            ],
        ];
    }
}