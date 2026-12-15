<?php

namespace App\Http\Requests;

use App\Enums\SystemEnvironment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSystemRequest extends FormRequest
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
                Rule::unique('systems', 'code')
                    ->where('environment', $this->input('environment'))
                    ->ignore($this->route('uuid'), 'uuid'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'environment' => [
                'required',
                Rule::enum(SystemEnvironment::class),
            ],
        ];
    }
}
