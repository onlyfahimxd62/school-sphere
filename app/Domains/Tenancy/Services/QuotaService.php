<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Services;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Computes "used vs limit" for the metrics enforced on a per-plan basis.
 *
 * The plan defines limits in `plans.max_students`, `plans.max_staff`,
 * `plans.max_branches`, `plans.included_storage_mb`. Additional metrics
 * (sms, email_recipients) live inside `plans.features` JSON.
 */
final class QuotaService
{
    /**
     * @return array<string, array{used:int|float,limit:int|float|null,within:bool}>
     */
    public function snapshot(Tenant $tenant): array
    {
        $tenant->loadMissing('plan');
        $plan = $tenant->plan;

        $studentLimit = $plan?->max_students;
        $staffLimit = $plan?->max_staff;
        $branchLimit = $plan?->max_branches;
        $storageLimit = $plan?->included_storage_mb;

        $studentsUsed = (int) DB::table('students')->where('tenant_id', $tenant->id)->whereNull('deleted_at')->count();
        $staffUsed = (int) DB::table('employees')->where('tenant_id', $tenant->id)->where('status', '<>', 'separated')->count();
        $branchesUsed = (int) DB::table('branches')->where('tenant_id', $tenant->id)->whereNull('deleted_at')->count();
        $storageUsed = (int) DB::table('document_files')->where('tenant_id', $tenant->id)->sum('size_bytes') / (1024 * 1024);

        return [
            'students' => $this->row($studentsUsed, $studentLimit),
            'staff' => $this->row($staffUsed, $staffLimit),
            'branches' => $this->row($branchesUsed, $branchLimit),
            'storage_mb' => $this->row($storageUsed, $storageLimit),
        ];
    }

    public function isWithinLimit(Tenant $tenant, string $metric): bool
    {
        $snapshot = $this->snapshot($tenant);

        return ($snapshot[$metric]['within'] ?? true) === true;
    }

    /**
     * @return array{used:int|float,limit:int|float|null,within:bool}
     */
    private function row(int|float $used, int|float|null $limit): array
    {
        if ($limit === null || $limit <= 0) {
            return ['used' => $used, 'limit' => null, 'within' => true];
        }

        return ['used' => $used, 'limit' => $limit, 'within' => $used < $limit];
    }
}
