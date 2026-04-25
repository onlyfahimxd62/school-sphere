<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Domains\Tenancy\Services\QuotaService;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Tenant landing page. Surfaces the most critical numbers a principal /
 * owner wants on first login: total students, today's attendance,
 * outstanding fees, latest notices.
 */
class DashboardController extends Controller
{
    public function __invoke(TenantContext $context, QuotaService $quotas): View
    {
        $tenant = $context->require();

        $students = (int) DB::table('students')
            ->where('tenant_id', $tenant->id)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->count();

        $employees = (int) DB::table('employees')
            ->where('tenant_id', $tenant->id)
            ->where('status', '<>', 'separated')
            ->count();

        $todayAttendance = (int) DB::table('student_attendance')
            ->where('tenant_id', $tenant->id)
            ->whereDate('date', today())
            ->where('status', 'present')
            ->count();

        $dueFees = (float) DB::table('fee_bills')
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->sum(DB::raw('total_due - amount_paid'));

        $latestNotices = DB::table('notices')
            ->where('tenant_id', $tenant->id)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get(['id', 'title', 'published_at']);

        $quota = $quotas->snapshot($tenant);

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'students' => $students,
            'employees' => $employees,
            'todayAttendance' => $todayAttendance,
            'dueFees' => $dueFees,
            'latestNotices' => $latestNotices,
            'quota' => $quota,
        ]);
    }
}
