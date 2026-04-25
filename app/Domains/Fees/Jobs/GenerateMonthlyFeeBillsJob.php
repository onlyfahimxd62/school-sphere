<?php

declare(strict_types=1);

namespace App\Domains\Fees\Jobs;

use App\Support\Identifiers\IdentifierGenerator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generates the monthly tuition bills for an entire tenant. The job is
 * idempotent on (student_id, period_label) so re-running for the same
 * month does not duplicate bills.
 *
 * Designed to be dispatched once per tenant on the 1st of the month by
 * the scheduler. With ~3000 students per tenant it completes in under a
 * minute on shared hosting.
 */
class GenerateMonthlyFeeBillsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly int $tenantId, public readonly string $periodLabel)
    {
    }

    public function handle(IdentifierGenerator $identifiers, TenantContext $context): void
    {
        $context->enterCentralMode(); // Bypass global scope so we see all rows.

        DB::table('students')
            ->where('tenant_id', $this->tenantId)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->orderBy('id')
            ->chunkById(500, function ($students) use ($identifiers): void {
                foreach ($students as $student) {
                    $exists = DB::table('fee_bills')
                        ->where('tenant_id', $this->tenantId)
                        ->where('student_id', $student->id)
                        ->where('period_label', $this->periodLabel)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $structure = DB::table('fee_structures')
                        ->where('tenant_id', $this->tenantId)
                        ->where('class_id', $student->class_id)
                        ->where('is_active', true)
                        ->orderByDesc('id')
                        ->first();

                    if ($structure === null) {
                        continue;
                    }

                    $heads = DB::table('fee_structure_items as fsi')
                        ->where('fsi.fee_structure_id', $structure->id)
                        ->get(['fsi.fee_head_id', 'fsi.amount']);

                    if ($heads->isEmpty()) {
                        continue;
                    }

                    $billNumber = $identifiers->next($this->tenantId, 'fee_bill', 'BL-', date('Y'));
                    $total = (float) $heads->sum('amount');

                    $billId = DB::table('fee_bills')->insertGetId([
                        'tenant_id' => $this->tenantId,
                        'ulid' => (string) Str::ulid(),
                        'bill_number' => $billNumber,
                        'student_id' => $student->id,
                        'class_id' => $student->class_id,
                        'section_id' => $student->section_id,
                        'period_label' => $this->periodLabel,
                        'fee_structure_id' => $structure->id,
                        'total_due' => $total,
                        'amount_paid' => 0,
                        'status' => 'unpaid',
                        'issued_at' => now(),
                        'due_date' => now()->endOfMonth()->toDateString(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    foreach ($heads as $head) {
                        DB::table('fee_bill_items')->insert([
                            'tenant_id' => $this->tenantId,
                            'fee_bill_id' => $billId,
                            'fee_head_id' => $head->fee_head_id,
                            'amount' => $head->amount,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
    }
}
