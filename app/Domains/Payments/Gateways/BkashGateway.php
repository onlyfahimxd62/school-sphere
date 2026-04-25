<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * bKash PGW Tokenized Checkout (v1.2.0-beta) driver. Bangladesh's most
 * widely used mobile financial service. The driver follows three steps:
 *
 *   1. Grant token (cached for ~50 minutes).
 *   2. Create payment → returns a paymentID + bkashURL the user is
 *      redirected to.
 *   3. Execute payment after the user authorizes → returns trxID and
 *      final status.
 *
 * Webhook callbacks land at /api/v1/webhooks/payments/bkash where we
 * verify the trxID + status by calling the query-payment endpoint.
 */
final class BkashGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'bkash';
    }

    public function createIntent(PaymentIntent $intent): array
    {
        $token = $this->grantToken();

        $response = $this->client($token)->post('/checkout/payment/create', [
            'mode' => '0011',
            'payerReference' => $intent->reference,
            'callbackURL' => route('payments.bkash.callback', ['ref' => $intent->reference]),
            'amount' => number_format($intent->amountMinor / 100, 2, '.', ''),
            'currency' => $intent->currency,
            'intent' => 'sale',
            'merchantInvoiceNumber' => $intent->reference,
        ]);

        $body = $response->json();

        if (! ($response->ok() && ($body['statusCode'] ?? '') === '0000')) {
            throw new RuntimeException('bKash create-payment failed: ' . ($body['statusMessage'] ?? 'unknown'));
        }

        $intent->gatewayTxId = $body['paymentID'];
        $intent->redirectUrl = $body['bkashURL'] ?? null;
        $intent->payload = $body;

        return $body;
    }

    public function verifyCallback(Request $request): PaymentIntent
    {
        $token = $this->grantToken();

        $paymentId = (string) $request->input('paymentID');

        $response = $this->client($token)->post('/checkout/payment/execute', [
            'paymentID' => $paymentId,
        ]);

        $body = $response->json();
        $status = ($body['transactionStatus'] ?? '') === 'Completed' ? 'captured' : 'failed';

        return new PaymentIntent(
            tenantId: 0,
            billUlid: (string) ($body['merchantInvoiceNumber'] ?? ''),
            billId: 0,
            amountMinor: (int) round((float) ($body['amount'] ?? 0) * 100),
            currency: (string) ($body['currency'] ?? 'BDT'),
            reference: (string) ($body['merchantInvoiceNumber'] ?? $paymentId),
            status: $status,
            gatewayTxId: (string) ($body['trxID'] ?? $paymentId),
            payload: $body,
        );
    }

    private function grantToken(): string
    {
        return Cache::remember('bkash:grant_token', 2700, function (): string {
            $base = (string) config('services.bkash.base_url');
            $response = Http::baseUrl($base)
                ->withHeaders([
                    'username' => (string) config('services.bkash.username'),
                    'password' => (string) config('services.bkash.password'),
                ])
                ->post('/checkout/token/grant', [
                    'app_key' => (string) config('services.bkash.app_key'),
                    'app_secret' => (string) config('services.bkash.app_secret'),
                ]);

            if (! $response->ok() || ! $response->json('id_token')) {
                throw new RuntimeException('bKash grant_token failed: ' . $response->body());
            }

            return (string) $response->json('id_token');
        });
    }

    private function client(string $token): PendingRequest
    {
        return Http::baseUrl((string) config('services.bkash.base_url'))
            ->withHeaders([
                'Authorization' => $token,
                'X-APP-Key' => (string) config('services.bkash.app_key'),
                'Accept' => 'application/json',
            ])
            ->acceptJson();
    }
}
