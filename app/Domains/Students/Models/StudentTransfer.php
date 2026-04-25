<?php

declare(strict_types=1);

namespace App\Domains\Students\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTransfer extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'student_id', 'from_class_id', 'to_class_id',
        'from_section_id', 'to_section_id', 'from_branch_id', 'to_branch_id',
        'effective_on', 'reason', 'requested_by', 'approved_by', 'status',
    ];

    protected $casts = [
        'effective_on' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
