<?php

namespace App\Http\Requests;

use App\Enums\MessagePriority;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MessageIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 驗證訊息列表查詢條件。
     */
    public function rules(): array
    {
        return [
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::enum(MessageStatus::class),
            ],
            'message_type' => [
                'sometimes',
                'nullable',
                'string',
                Rule::enum(MessageType::class),
            ],
            'priority' => [
                'sometimes',
                'nullable',
                'string',
                Rule::enum(MessagePriority::class),
            ],
            'delivery_group_uuid' => [
                'sometimes',
                'nullable',
                'string',
                'uuid',
                Rule::exists('delivery_groups', 'uuid'),
            ],
            'created_from' => [
                'sometimes',
                'nullable',
                'date',
            ],
            'created_to' => [
                'sometimes',
                'nullable',
                'date',
                'after_or_equal:created_from',
            ],
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    /**
     * 自訂驗證錯誤訊息。
     */
    public function messages(): array
    {
        return [
            'status.enum' => '訊息狀態不正確。',
            'message_type.enum' => '訊息類型不正確。',
            'priority.enum' => '訊息優先權不正確。',
            'delivery_group_uuid.uuid' => '派送群組 UUID 格式錯誤。',
            'delivery_group_uuid.exists' => '指定的派送群組不存在。',
            'created_from.date' => '建立日期起始格式不正確。',
            'created_to.date' => '建立日期結束格式不正確。',
            'created_to.after_or_equal' => '建立日期結束不可早於起始日期。',
            'per_page.integer' => '每頁筆數必須是整數。',
            'per_page.min' => '每頁至少需要 1 筆資料。',
            'per_page.max' => '每頁最多只能查詢 100 筆資料。',
        ];
    }
}
