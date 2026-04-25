<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Adds tenant scoping to any Eloquent model. By including this trait, a
 * model gets:
 *  - A {@see BelongsToTenantScope} global scope that automatically filters
 *    queries to the active tenant (skipped in central mode).
 *  - An auto-fill of `tenant_id` on creating events.
 *  - A {@see tenant()} relation back to {@see Tenant}.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new BelongsToTenantScope());

        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id') !== null) {
                return;
            }

            $context = app(TenantContext::class);

            if (! $context->isResolved()) {
                return;
            }

            $model->setAttribute('tenant_id', $context->tenantId());
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
