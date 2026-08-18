<?php

declare(strict_types=1);

namespace App\Services\Gateways;

use App\Models\Payment;
use InvalidArgumentException;

final class GatewayFactory
{
    public function make(string $gateway): PaymentGateway
    {
        return match ($gateway) {
            Payment::GATEWAY_COD => new CodGateway,
            Payment::GATEWAY_STRIPE,
            Payment::GATEWAY_PAYPAL,
            Payment::GATEWAY_SSLCOMMERZ => new SimulatedOnlineGateway($gateway),
            default => throw new InvalidArgumentException("Unsupported payment gateway [{$gateway}]."),
        };
    }
}
