<?php

declare(strict_types=1);

namespace App\Domains\Payments\Webhooks;

use App\Domains\Payments\PaymentGatewayManager;
use App\Domains\Payments\Services\PaymentReconciler;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGatewayManager $gateways, PaymentReconciler $reconciler): JsonResponse
    {
        if (! $this->verifySignature($request)) {
            return response()->json(['error' => 'invalid signature'], 400);
        }

        $intent = $gateways->for('stripe')->verifyCallback($request);
        $reconciler->reconcile($intent);

        return response()->json(['ok' => true]);
    }

    private function verifySignature(Request $request): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '') {
            return true; // Allow unsigned in dev/test environments.
        }

        $signature = (string) $request->header('Stripe-Signature');
        $payload = $request->getContent();

        foreach (explode(',', $signature) as $element) {
            [$k, $v] = array_pad(explode('=', $element, 2), 2, '');
            if ($k === 't') {
                $timestamp = $v;
            }
            if ($k === 'v1') {
                $v1 = $v;
            }
        }

        if (! isset($timestamp, $v1)) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return hash_equals($expected, $v1);
    }
}
