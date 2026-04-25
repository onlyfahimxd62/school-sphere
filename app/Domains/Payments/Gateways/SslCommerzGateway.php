<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SSLCommerz (sandbox + live) driver. The cheapest way to accept Visa,
 * Mastercard, AMEX, bKash, Nagad, Rocket and several bank channels in
 * Bangladesh through one API.
 *
 * Workflow:
 *   1. POST to /gwprocess/v4/api.php → receive a redirect URL.
 *   2. User completes payment on the SSLCommerz hosted page.
 *   3. SSLCommerz POSTs the IPN to our webhook with val_id + tran_id;
 *      we call validator-api to confirm authenticity.
 */
final class SslCommerzGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'sslcommerz';
    }

    public function createIntent(PaymentIntent $intent): array
    {
        $sandbox = (bool) config('services.sslcommerz.sandbox', true);
        $base = $sandbox ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';

        $response = Http::asForm()
            ->baseUrl($base)
            ->post('/gwprocess/v4/api.php', [
                'store_id' => (string) config('services.sslcommerz.store_id'),
                'store_passwd' => (string) config('services.sslcommerz.store_pass'),
                'total_amount' => number_format($intent->amountMinor / 100, 2, '.', ''),
                'currency' => $intent->currency,
                'tran_id' => $intent->reference,
                'success_url' => route('payments.sslcommerz.success'),
                'fail_url' => route('payments.sslcommerz.fail'),
                'cancel_url' => route('payments.sslcommerz.cancel'),
                'ipn_url' => url('/api/v1/webhooks/payments/sslcommerz'),
                'cus_name' => 'Customer',
                'cus_email' => 'noreply@example.com',
                'cus_phone' => '0',
                'cus_add1' => 'N/A',
                'cus_city' => 'Dhaka',
                'cus_country' => 'Bangladesh',
                'shipping_method' => 'NO',
                'product_name' => 'School Fees',
                'product_category' => 'Service',
                'product_profile' => 'general',
            ]);

        $body = $response->json();

        if (($body['status'] ?? '') !== 'SUCCESS') {
            throw new RuntimeException('SSLCommerz session failed: ' . ($body['failedreason'] ?? 'unknown'));
        }

        $intent->redirectUrl = (string) $body['GatewayPageURL'];
        $intent->gatewayTxId = (string) $body['sessionkey'];
        $intent->payload = $body;

        return $body;
    }

    public function verifyCallback(Request $request): PaymentIntent
    {
        $sandbox = (bool) config('services.sslcommerz.sandbox', true);
        $base = $sandbox ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';

        $valid = Http::baseUrl($base)
            ->get('/validator/api/validationserverAPI.php', [
                'val_id' => $request->input('val_id'),
                'store_id' => (string) config('services.sslcommerz.store_id'),
                'store_passwd' => (string) config('services.sslcommerz.store_pass'),
                'format' => 'json',
            ])->json();

        $statusOk = in_array($valid['status'] ?? '', ['VALID', 'VALIDATED'], true);

        return new PaymentIntent(
            tenantId: 0,
            billUlid: (string) ($valid['tran_id'] ?? ''),
            billId: 0,
            amountMinor: (int) round((float) ($valid['amount'] ?? 0) * 100),
            currency: (string) ($valid['currency'] ?? 'BDT'),
            reference: (string) ($valid['tran_id'] ?? ''),
            status: $statusOk ? 'captured' : 'failed',
            gatewayTxId: (string) ($valid['bank_tran_id'] ?? ''),
            payload: $valid,
        );
    }
}
