<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Constrains every query on a tenant-scoped model to the active tenant.
 *
 * In central mode (super-admin SaaS surface) the scope is a no-op so
 * platform staff can see across tenants. The scope falls back to a
 * "tenant_id IS NULL" predicate if no tenant has been resolved AND we are
 * not in central mode — this prevents accidental data leaks when the
 * middleware misfires.
 */
final class BelongsToTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isCentral()) {
            return;
        }

        $column = $model->qualifyColumn('tenant_id');

        if (! $context->isResolved()) {
            $builder->whereNull($column);

            return;
        }

        $builder->where($column, $context->tenantId());
    }
}
