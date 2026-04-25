<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Payments\PaymentIntent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Reconciles a verified gateway callback against the corresponding
 * `fee_bills` and `fee_payments` rows. Uses an atomic transaction so a
 * payment cannot partially update the bill.
 */
final class PaymentReconciler
{
    public function reconcile(PaymentIntent $intent): void
    {
        DB::transaction(function () use ($intent): void {
            $bill = DB::table('fee_bills')
                ->where('ulid', $intent->billUlid)
                ->lockForUpdate()
                ->first();

            if ($bill === null) {
                Log::warning('Reconciler could not match bill', [
                    'reference' => $intent->reference,
                    'gateway_tx' => $intent->gatewayTxId,
                ]);

                return;
            }

            $existing = DB::table('fee_payments')
                ->where('tenant_id', $bill->tenant_id)
                ->where('gateway_tx_id', $intent->gatewayTxId)
                ->first();

            if ($existing !== null) {
                return; // Idempotent: webhook can be re-delivered.
            }

            $amountMajor = $intent->amountMinor / 100;

            $paymentId = DB::table('fee_payments')->insertGetId([
                'tenant_id' => $bill->tenant_id,
                'fee_bill_id' => $bill->id,
                'student_id' => $bill->student_id,
                'method' => 'gateway',
                'gateway' => $intent->payload['gateway'] ?? null,
                'gateway_tx_id' => $intent->gatewayTxId,
                'reference' => $intent->reference,
                'amount' => $amountMajor,
                'status' => $intent->status,
                'paid_at' => now(),
                'gateway_payload' => json_encode($intent->payload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($intent->status !== 'captured') {
                return;
            }

            $newPaid = $bill->amount_paid + $amountMajor;
            $newStatus = match (true) {
                $newPaid >= $bill->total_due => 'paid',
                $newPaid > 0 => 'partial',
                default => $bill->status,
            };

            DB::table('fee_bills')
                ->where('id', $bill->id)
                ->update([
                    'amount_paid' => $newPaid,
                    'status' => $newStatus,
                    'last_payment_id' => $paymentId,
                    'updated_at' => now(),
                ]);
        });
    }
}
