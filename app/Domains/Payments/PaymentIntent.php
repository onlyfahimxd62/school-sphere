<?php

declare(strict_types=1);

namespace App\Domains\Payments;

/**
 * In-memory representation of a payment instruction passed between the
 * fee module and a {@see Gateways\PaymentGateway} driver. It does NOT
 * map to a specific table: gateway-specific state is persisted in
 * `fee_payments` plus `fee_payments.gateway_payload` JSON.
 */
final class PaymentIntent
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $billUlid,
        public readonly int $billId,
        public readonly int $amountMinor,
        public readonly string $currency,
        public readonly string $reference,
        public string $status = 'initiated',
        public ?string $gatewayTxId = null,
        public ?string $redirectUrl = null,
        public array $payload = [],
    ) {
    }
}
