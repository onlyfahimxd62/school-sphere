<?php

declare(strict_types=1);

namespace App\Domains\Academic\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'code', 'name', 'category', 'is_elective',
        'has_marks', 'has_grade', 'sort_order',
    ];

    protected $casts = [
        'is_elective' => 'boolean',
        'has_marks' => 'boolean',
        'has_grade' => 'boolean',
    ];
}
