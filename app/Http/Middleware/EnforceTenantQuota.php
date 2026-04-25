<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domains\Tenancy\Services\QuotaService;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks write operations when the active tenant has exceeded its plan
 * quota for a specific metric (e.g. students, staff, storage_mb, sms).
 *
 * Usage:
 *   Route::post('/students', ...)->middleware('quota:students');
 *
 * Read paths are not blocked. The middleware always allows GET/HEAD so
 * users can still view existing data even when their plan is over limit.
 */
final class EnforceTenantQuota
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly QuotaService $quotas,
    ) {
    }

    public function handle(Request $request, Closure $next, string $metric): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $tenant = $this->context->tenant();

        if ($tenant === null) {
            return $next($request);
        }

        if ($this->quotas->isWithinLimit($tenant, $metric)) {
            return $next($request);
        }

        abort(402, sprintf('Plan quota exceeded for %s.', $metric));
    }
}
