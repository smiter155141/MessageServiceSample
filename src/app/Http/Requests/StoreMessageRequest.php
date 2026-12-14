<?php

namespace App\Http\Requests;

use App\Enums\MessagePriority;
use App\Enums\MessageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMessageRequest extends FormRequest
{
    /**
     * 判斷是否允許此請求。
     *
     * 目前 API 尚未加入 Token 驗證，
     * 暫時允許請求通過。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 取得請求驗證規則。
     */
    public function rules(): array
    {
        return [
            'system_uuid' => [
                'required',
                'uuid',
            ],

            'messages' => [
                'required',
                'array',
                'min:1',
            ],

            'messages.*.group_uuids' => [
                'required',
                'array',
                'min:1',
            ],

            'messages.*.group_uuids.*' => [
                'required',
                'uuid',
            ],

            'messages.*.content' => [
                'required',
                'string',
            ],

            'messages.*.message_type' => [
                'sometimes',
                'required',
                Rule::enum(MessageType::class),
            ],

            'messages.*.priority' => [
                'sometimes',
                'required',
                Rule::enum(MessagePriority::class),
            ],

            'messages.*.scheduled_at' => [
                'nullable',
                'date',
            ],
        ];
    }

    /**
     * 執行額外驗證。
     *
     * 1. 訊息內容不可只有空白。
     * 2. 同一則訊息不可重複指定相同群組。
     * 3. 不同訊息可以指定相同群組。
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $messages = $this->input('messages', []);

                if (! is_array($messages)) {
                    return;
                }

                foreach ($messages as $index => $message) {
                    if (! is_array($message)) {
                        continue;
                    }

                    // required|string 無法阻擋只有空白的內容。
                    $content = $message['content'] ?? null;

                    if (
                        is_string($content)
                        && trim($content) === ''
                    ) {
                        $validator->errors()->add(
                            "messages.{$index}.content",
                            '訊息內容不可為空。',
                        );
                    }

                    $groupUuids = $message['group_uuids'] ?? [];

                    if (! is_array($groupUuids)) {
                        continue;
                    }

                    // 只檢查字串 UUID，避免不合法的巢狀陣列
                    // 傳入 array_unique() 時造成型別錯誤。
                    $validGroupUuids = array_filter(
                        $groupUuids,
                        'is_string',
                    );

                    if (
                        count($validGroupUuids)
                        !== count(array_unique($validGroupUuids))
                    ) {
                        $validator->errors()->add(
                            "messages.{$index}.group_uuids",
                            '同一則訊息不可重複指定相同群組。',
                        );
                    }
                }
            },
        ];
    }
}