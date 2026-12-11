<?php

namespace App\Services;

/**
 * 訊息平台派送結果。
 */
class DeliveryResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?int $httpStatus = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly ?array $response = null,
    ) {}
}
