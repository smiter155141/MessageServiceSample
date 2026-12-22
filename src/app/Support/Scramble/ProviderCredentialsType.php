<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;

class ProviderCredentialsType extends Type
{
    /**
     * 各 Provider 所需的憑證欄位。
     */
    private const PROVIDER_FIELDS = [
        'Discord' => [
            'bot_token',
            'channel_id',
        ],
        'Google Chat' => [
            'webhook_url',
        ],
        'LINE' => [
            'channel_access_token',
            'recipient_id',
        ],
    ];

    public function __construct()
    {
        parent::__construct('object');

        $this->setDescription(
            '依照 provider 使用對應的憑證欄位。'
        );
    }

    /**
     * 序列化為 OpenAPI 3.1 Schema。
     */
    public function serializeAs31(): mixed
    {
        return $this->toProviderSchema();
    }

    /**
     * 序列化為 OpenAPI 3.2 Schema。
     */
    public function serializeAs32(): mixed
    {
        return $this->toProviderSchema();
    }

    /**
     * 建立各 Provider 的憑證物件 Schema。
     */
    private function toProviderSchema(): array
    {
        $variants = [];

        foreach (self::PROVIDER_FIELDS as $fields) {
            $variant = new ObjectType;

            foreach ($fields as $field) {
                $variant->addProperty($field, new StringType);
            }

            $variant->setRequired($fields);

            $schema = $variant->serializeAs31();

            // 與 Laravel array:allowed,keys 驗證行為一致。
            $schema['additionalProperties'] = false;

            $variants[] = $schema;
        }

        return [
            'oneOf' => $variants,
            'description' => $this->description,
        ];
    }
}
