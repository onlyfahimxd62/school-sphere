<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Stripe Checkout driver — used for international tenants and cross-border
 * SaaS subscription billing. We never store card data ourselves; the
 * Stripe Checkout session redirects to a hosted page and the webhook
 * confirms the payment.
 */
final class StripeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'stripe';
    }

    public function createIntent(PaymentIntent $intent): array
    {
        $secret = (string) config('services.stripe.secret');

        $response = Http::asForm()
            ->withToken($secret)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'line_items[0][price_data][currency]' => strtolower($intent->currency),
                'line_items[0][price_data][product_data][name]' => 'School Fees',
                'line_items[0][price_data][unit_amount]' => $intent->amountMinor,
                'line_items[0][quantity]' => 1,
                'success_url' => route('payments.stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('payments.stripe.cancel'),
                'client_reference_id' => $intent->reference,
                'metadata[bill_ulid]' => $intent->billUlid,
            ]);

        if (! $response->ok()) {
            throw new RuntimeException('Stripe session failed: ' . $response->body());
        }

        $body = $response->json();

        $intent->gatewayTxId = (string) $body['id'];
        $intent->redirectUrl = (string) $body['url'];
        $intent->payload = $body;

        return $body;
    }

    public function verifyCallback(Request $request): PaymentIntent
    {
        $payload = $request->all();
        $type = (string) data_get($payload, 'type');
        $session = data_get($payload, 'data.object');

        $status = $type === 'checkout.session.completed' && data_get($session, 'payment_status') === 'paid'
            ? 'captured'
            : 'failed';

        return new PaymentIntent(
            tenantId: 0,
            billUlid: (string) data_get($session, 'metadata.bill_ulid'),
            billId: 0,
            amountMinor: (int) data_get($session, 'amount_total', 0),
            currency: strtoupper((string) data_get($session, 'currency', 'usd')),
            reference: (string) data_get($session, 'client_reference_id'),
            status: $status,
            gatewayTxId: (string) data_get($session, 'id'),
            payload: $payload,
        );
    }
}
