<?php

declare(strict_types=1);

namespace App\Domains\Payments\Webhooks;

use App\Domains\Payments\PaymentGatewayManager;
use App\Domains\Payments\Services\PaymentReconciler;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SslCommerzWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGatewayManager $gateways, PaymentReconciler $reconciler): JsonResponse
    {
        $intent = $gateways->for('sslcommerz')->verifyCallback($request);
        $reconciler->reconcile($intent);

        return response()->json(['ok' => true]);
    }
}
