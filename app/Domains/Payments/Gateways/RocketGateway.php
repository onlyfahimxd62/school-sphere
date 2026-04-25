<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Http\Request;

/**
 * Rocket (Dutch-Bangla Mobile Banking) is reachable in two ways:
 *  - Through their direct merchant API (DBBL Nexus) which requires a
 *    contract + IP whitelisting.
 *  - Indirectly through SSLCommerz (most schools use this path).
 *
 * To keep the SaaS deployable on cPanel without any IP whitelisting
 * paperwork, the default Rocket driver delegates to SSLCommerz. Tenants
 * who have signed a direct DBBL contract can swap this driver via the
 * payments.php config.
 */
final class RocketGateway implements PaymentGateway
{
    public function __construct(private readonly SslCommerzGateway $delegate)
    {
    }

    public function name(): string
    {
        return 'rocket';
    }

    public function createIntent(PaymentIntent $intent): array
    {
        return $this->delegate->createIntent($intent);
    }

    public function verifyCallback(Request $request): PaymentIntent
    {
        return $this->delegate->verifyCallback($request);
    }
}
