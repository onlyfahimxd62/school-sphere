<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domains\Tenancy\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active tenant for the current request and binds it to the
 * shared {@see TenantContext} singleton.
 *
 * Resolution strategy (in priority order):
 *  1. Subdomain on the central domain (e.g. `acme.schoolsphere.com`).
 *  2. Custom domain configured on the tenant (e.g. `school.example.com`).
 *  3. Authenticated user's `tenant_id` (used when running from `localhost`
 *     during development).
 *
 * If the URL belongs to the central marketing/SaaS surface, we explicitly
 * enter "central mode" so super-admin queries can see all tenants. Routes
 * that legitimately need a tenant must be guarded with {@see require}.
 */
final class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly PermissionRegistrar $permissions,
    ) {
    }

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        if ($mode === 'central' || $this->isCentralHost($request)) {
            $this->context->enterCentralMode();
            $this->permissions->setPermissionsTeamId(null);

            return $next($request);
        }

        $tenant = $this->resolveBySubdomain($request)
            ?? $this->resolveByCustomDomain($request)
            ?? $this->resolveByAuthenticatedUser($request);

        if ($tenant === null) {
            abort(404, 'Tenant not found.');
        }

        if (! $tenant->isOperational()) {
            abort(503, 'This tenant is currently suspended.');
        }

        $this->context->setTenant($tenant);
        $this->permissions->setPermissionsTeamId($tenant->id);

        config([
            'app.locale' => $tenant->locale,
            'app.timezone' => $tenant->timezone,
        ]);
        date_default_timezone_set($tenant->timezone);

        return $next($request);
    }

    private function isCentralHost(Request $request): bool
    {
        $host = $request->getHost();
        $central = (string) config('tenancy.central_domain', env('CENTRAL_DOMAIN', 'localhost'));

        return $host === $central
            || $host === 'admin.' . $central
            || $host === 'localhost';
    }

    private function resolveBySubdomain(Request $request): ?Tenant
    {
        $host = $request->getHost();
        $central = (string) config('tenancy.central_domain', env('CENTRAL_DOMAIN', 'localhost'));

        if (! str_ends_with($host, '.' . $central)) {
            return null;
        }

        $subdomain = substr($host, 0, -strlen('.' . $central));

        if ($subdomain === '' || $subdomain === 'www' || $subdomain === 'admin') {
            return null;
        }

        return Tenant::query()->where('subdomain', $subdomain)->first();
    }

    private function resolveByCustomDomain(Request $request): ?Tenant
    {
        return Tenant::query()->where('custom_domain', $request->getHost())->first();
    }

    private function resolveByAuthenticatedUser(Request $request): ?Tenant
    {
        $user = $request->user();

        if ($user === null || $user->tenant_id === null) {
            return null;
        }

        return Tenant::query()->find($user->tenant_id);
    }
}
