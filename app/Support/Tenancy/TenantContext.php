<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Log;

/**
 * Resolved tenant context held for the duration of a request, console
 * command, or queued job. The container binds a singleton instance so any
 * service that needs the active tenant can inject {@see TenantContext}.
 *
 * The context is intentionally narrow: it stores only the tenant identity
 * and a "central mode" flag (used when the request hits the SaaS super-admin
 * surface). Mutations are limited to two methods to make leakage between
 * tenants easier to audit.
 */
final class TenantContext
{
    private ?Tenant $tenant = null;

    private bool $centralMode = false;

    public function setTenant(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->centralMode = false;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->centralMode = false;
    }

    public function enterCentralMode(): void
    {
        $this->tenant = null;
        $this->centralMode = true;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function tenantId(): ?int
    {
        return $this->tenant?->id;
    }

    public function isResolved(): bool
    {
        return $this->tenant !== null;
    }

    public function isCentral(): bool
    {
        return $this->centralMode;
    }

    public function require(): Tenant
    {
        if ($this->tenant === null) {
            Log::warning('Tenant context required but not set', [
                'central_mode' => $this->centralMode,
            ]);

            throw new TenantMissingException();
        }

        return $this->tenant;
    }
}
