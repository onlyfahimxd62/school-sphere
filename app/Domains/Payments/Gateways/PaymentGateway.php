<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Http\Request;

/**
 * Contract every payment gateway driver implements. The driver is
 * responsible for:
 *   - Building a redirect URL / token for the gateway's hosted page.
 *   - Verifying status callbacks (server-to-server) using HMAC or token.
 *   - Translating gateway-specific status codes to our internal enum
 *     (initiated|authorized|captured|failed|refunded|cancelled).
 */
interface PaymentGateway
{
    public function name(): string;

    public function createIntent(PaymentIntent $intent): array;

    public function verifyCallback(Request $request): PaymentIntent;
}
