<?php

declare(strict_types=1);

namespace App\Domains\Org\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'branch_id', 'academic_year_id',
        'date', 'name', 'is_full_day', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'date' => 'date',
        'is_full_day' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];
}
