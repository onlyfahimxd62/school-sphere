<?php

declare(strict_types=1);

namespace App\Http\Controllers\Saas;

use App\Domains\Tenancy\Models\Tenant;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Super-admin landing page. Aggregates platform-wide KPIs (active tenants,
 * trials, MRR, support backlog) across the entire SaaS.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $tenantStats = Tenant::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $mrr = (float) DB::table('subscriptions')
            ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->where('subscriptions.status', 'active')
            ->where('subscriptions.billing_cycle', 'monthly')
            ->sum('plans.price');

        $openSupport = (int) DB::table('support_tickets')
            ->whereIn('status', ['open', 'pending'])
            ->count();

        $latestTenants = Tenant::query()
            ->latest('id')
            ->limit(8)
            ->get(['id', 'name', 'subdomain', 'status', 'created_at']);

        return view('saas.dashboard', [
            'tenantStats' => $tenantStats,
            'mrr' => $mrr,
            'openSupport' => $openSupport,
            'latestTenants' => $latestTenants,
        ]);
    }
}
