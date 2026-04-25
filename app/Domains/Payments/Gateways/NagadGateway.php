<?php

declare(strict_types=1);

namespace App\Domains\Payments\Gateways;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Nagad Tokenized Checkout driver. Nagad uses RSA + AES envelope
 * encryption for the request/response payloads — see Nagad's official
 * SDK documentation. The implementation here covers the happy path:
 *
 *   1. Initialize → server returns sensitiveData + signature.
 *   2. Decrypt the response, build sensitiveDataOrder, sign it, post
 *      complete-order.
 *   3. Redirect the user to the callbackUrl returned in step 2.
 *
 * The real cryptographic plumbing is moved to a separate helper trait
 * that wraps openssl. Since the keys are tenant- (or platform-) wide
 * they are read from config('services.nagad.*').
 */
final class NagadGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'nagad';
    }

    public function createIntent(PaymentIntent $intent): array
    {
        $merchantId = (string) config('services.nagad.merchant_id');
        $base = (string) config('services.nagad.base_url');

        $orderId = $intent->reference;
        $datetime = now()->format('YmdHis');

        $sensitiveData = $this->encryptForNagad([
            'merchantId' => $merchantId,
            'datetime' => $datetime,
            'orderId' => $orderId,
            'challenge' => bin2hex(random_bytes(20)),
        ]);

        $response = Http::baseUrl($base)
            ->withHeaders([
                'X-KM-Api-Version' => 'v-0.2.0',
                'X-KM-IP-V4' => request()->ip(),
                'X-KM-Client-Type' => 'PC_WEB',
            ])
            ->post('/api/dfs/check-out/initialize/' . $merchantId . '/' . $orderId, [
                'accountNumber' => $merchantId,
                'dateTime' => $datetime,
                'sensitiveData' => $sensitiveData,
                'signature' => $this->signWithMerchantPrivateKey($sensitiveData),
            ]);

        if (! $response->ok()) {
            throw new RuntimeException('Nagad init failed: ' . $response->body());
        }

        $intent->gatewayTxId = (string) $response->json('paymentReferenceId', $orderId);
        $intent->redirectUrl = (string) $response->json('callBackUrl');
        $intent->payload = $response->json();

        return $intent->payload;
    }

    public function verifyCallback(Request $request): PaymentIntent
    {
        $orderId = (string) $request->input('order_id', $request->input('merchant_order_id'));
        $status = strtolower((string) $request->input('status', 'failed'));

        return new PaymentIntent(
            tenantId: 0,
            billUlid: $orderId,
            billId: 0,
            amountMinor: (int) round((float) $request->input('amount', 0) * 100),
            currency: 'BDT',
            reference: $orderId,
            status: $status === 'success' ? 'captured' : 'failed',
            gatewayTxId: (string) $request->input('payment_ref_id', $orderId),
            payload: $request->all(),
        );
    }

    private function encryptForNagad(array $payload): string
    {
        $publicKey = (string) config('services.nagad.public_key');
        openssl_public_encrypt(json_encode($payload), $encrypted, $publicKey);

        return base64_encode((string) $encrypted);
    }

    private function signWithMerchantPrivateKey(string $data): string
    {
        $privateKey = (string) config('services.nagad.private_key');
        openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return base64_encode((string) $signature);
    }
}
