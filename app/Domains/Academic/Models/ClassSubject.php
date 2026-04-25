<?php

declare(strict_types=1);

namespace App\Domains\Academic\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSubject extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'class_id', 'section_id', 'subject_id',
        'subject_group_id', 'teacher_user_id', 'is_optional',
        'weekly_periods', 'pass_marks', 'full_marks',
    ];

    protected $casts = [
        'is_optional' => 'boolean',
        'pass_marks' => 'decimal:2',
        'full_marks' => 'decimal:2',
    ];

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
