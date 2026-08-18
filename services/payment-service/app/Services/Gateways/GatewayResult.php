<?php

declare(strict_types=1);

namespace App\Services\Gateways;

final class GatewayResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly bool $success,
        public readonly string $gatewayPaymentId,
        public readonly ?string $gatewayTransactionId = null,
        public readonly ?string $checkoutUrl = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function success(
        string $gatewayPaymentId,
        ?string $gatewayTransactionId = null,
        ?string $checkoutUrl = null,
        array $raw = [],
    ): self {
        return new self(
            success: true,
            gatewayPaymentId: $gatewayPaymentId,
            gatewayTransactionId: $gatewayTransactionId,
            checkoutUrl: $checkoutUrl,
            raw: $raw,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function failure(
        string $errorCode,
        string $errorMessage,
        string $gatewayPaymentId = '',
        array $raw = [],
    ): self {
        return new self(
            success: false,
            gatewayPaymentId: $gatewayPaymentId,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            raw: $raw,
        );
    }
}
