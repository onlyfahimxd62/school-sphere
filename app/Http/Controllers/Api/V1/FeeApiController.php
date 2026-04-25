<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeApiController extends Controller
{
    public function mine(Request $request, TenantContext $context): JsonResponse
    {
        $user = $request->user();

        $studentRow = $request->query('student_id')
            ? DB::table('students')->where('ulid', $request->query('student_id'))->where('tenant_id', $context->tenantId())->first()
            : DB::table('students')->where('user_id', $user->id)->first();

        if ($studentRow === null) {
            return response()->json(['data' => []]);
        }

        $rows = DB::table('fee_bills')
            ->where('tenant_id', $context->tenantId())
            ->where('student_id', $studentRow->id)
            ->orderByDesc('id')
            ->get([
                'id', 'ulid', 'bill_number', 'period_label',
                'total_due', 'amount_paid', 'status', 'due_date',
            ]);

        return response()->json(['data' => $rows]);
    }

    public function pay(Request $request, string $bill, TenantContext $context): JsonResponse
    {
        $data = $request->validate([
            'method' => ['required', 'string', 'in:bkash,nagad,rocket,sslcommerz,stripe'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $billRow = DB::table('fee_bills')
            ->where('tenant_id', $context->tenantId())
            ->where('ulid', $bill)
            ->first();

        if ($billRow === null) {
            abort(404);
        }

        // The actual payment intent is created by the gateway driver.
        // This endpoint returns a "redirect_url" the mobile app opens
        // in an in-app browser to complete the payment.
        $intentUrl = url("/pay/initiate/{$data['method']}/{$bill}?amount=" . $data['amount']);

        return response()->json([
            'redirect_url' => $intentUrl,
        ]);
    }
}
