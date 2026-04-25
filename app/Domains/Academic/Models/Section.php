<?php

declare(strict_types=1);

namespace App\Domains\Academic\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'class_id', 'code', 'name', 'capacity',
        'class_teacher_user_id', 'room', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
