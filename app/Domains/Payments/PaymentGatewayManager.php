<?php

declare(strict_types=1);

namespace App\Domains\Payments;

use App\Domains\Payments\Gateways\BkashGateway;
use App\Domains\Payments\Gateways\NagadGateway;
use App\Domains\Payments\Gateways\PaymentGateway;
use App\Domains\Payments\Gateways\RocketGateway;
use App\Domains\Payments\Gateways\SslCommerzGateway;
use App\Domains\Payments\Gateways\StripeGateway;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Tiny manager to resolve a {@see PaymentGateway} by name. Avoids using
 * Laravel's full driver/manager scaffolding to keep cold-start fast.
 */
final class PaymentGatewayManager
{
    public function __construct(private readonly Container $container)
    {
    }

    public function for(string $name): PaymentGateway
    {
        return match ($name) {
            'bkash' => $this->container->make(BkashGateway::class),
            'nagad' => $this->container->make(NagadGateway::class),
            'rocket' => $this->container->make(RocketGateway::class),
            'sslcommerz' => $this->container->make(SslCommerzGateway::class),
            'stripe' => $this->container->make(StripeGateway::class),
            default => throw new InvalidArgumentException("Unknown payment gateway: {$name}"),
        };
    }
}
