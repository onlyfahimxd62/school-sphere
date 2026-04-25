<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Default audit logging policy for tenant-scoped models. Logs every change,
 * uses the model's $fillable as the dirty column set, and writes to the
 * "tenant" log channel so super-admin and tenant audit views can be split.
 */
trait AuditableActions
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('tenant');
    }
}
