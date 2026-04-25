<?php

declare(strict_types=1);

namespace App\Domains\Org\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Term extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'academic_year_id', 'code', 'name',
        'starts_on', 'ends_on', 'sort_order',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
