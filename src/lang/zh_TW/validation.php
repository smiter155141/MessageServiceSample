<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 驗證錯誤訊息
    |--------------------------------------------------------------------------
    */

    'accepted' => ':attribute 必須接受。',
    'boolean' => ':attribute 必須是布林值。',
    'confirmed' => ':attribute 與確認欄位不一致。',
    'email' => ':attribute 必須是有效的電子郵件地址。',
    'enum' => ':attribute 選擇的值無效。',
    'integer' => ':attribute 必須是整數。',
    'max' => [
        'array' => ':attribute 最多只能有 :max 個項目。',
        'file' => ':attribute 不得大於 :max KB。',
        'numeric' => ':attribute 不得大於 :max。',
        'string' => ':attribute 長度不得超過 :max 個字元。',
    ],
    'min' => [
        'array' => ':attribute 至少需要 :min 個項目。',
        'file' => ':attribute 不得小於 :min KB。',
        'numeric' => ':attribute 不得小於 :min。',
        'string' => ':attribute 長度至少需要 :min 個字元。',
    ],
    'numeric' => ':attribute 必須是數字。',
    'required' => ':attribute 為必填欄位。',
    'string' => ':attribute 必須是文字。',
    'unique' => ':attribute 已經存在。',
    'url' => ':attribute 必須是有效的網址。',
    'uuid' => ':attribute 必須是有效的 UUID。',

    /*
    |--------------------------------------------------------------------------
    | 自訂欄位名稱
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'code' => '系統代碼',
        'name' => '系統名稱',
        'description' => '系統描述',
        'environment' => '系統環境',
        'is_enabled' => '啟用狀態',
    ],

];
