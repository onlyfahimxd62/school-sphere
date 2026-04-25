<?php

declare(strict_types=1);

namespace App\Domains\HR\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeContract extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'employee_id', 'starts_on', 'ends_on',
        'designation', 'monthly_gross', 'currency', 'employment_type',
        'probation_ends_on', 'is_active', 'document_path', 'notes',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'probation_ends_on' => 'date',
        'is_active' => 'boolean',
        'monthly_gross' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
