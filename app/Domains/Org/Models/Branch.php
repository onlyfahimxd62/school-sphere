<?php

declare(strict_types=1);

namespace App\Domains\Org\Models;

use App\Support\Concerns\HasUlid;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use BelongsToTenant;
    use HasUlid;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id', 'ulid', 'code', 'name', 'address', 'city', 'district',
        'postal_code', 'phone', 'email', 'is_main', 'principal_user_id',
        'opens_at', 'closes_at', 'meta',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'meta' => 'array',
    ];

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }
}
