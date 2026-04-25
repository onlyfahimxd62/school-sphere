<?php

declare(strict_types=1);

namespace App\Domains\HR\Models;

use App\Domains\Identity\Models\User;
use App\Domains\Org\Models\Branch;
use App\Domains\Org\Models\Department;
use App\Support\Concerns\HasUlid;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use BelongsToTenant;
    use HasUlid;

    protected $fillable = [
        'tenant_id', 'branch_id', 'department_id', 'ulid',
        'employee_no', 'employee_type', 'designation', 'user_id',
        'first_name', 'last_name', 'gender', 'date_of_birth',
        'date_of_joining', 'date_of_separation', 'blood_group',
        'national_id', 'tin', 'photo_path', 'address', 'phone',
        'email', 'emergency_contact_name', 'emergency_contact_phone',
        'bank_name', 'bank_account_no', 'bank_branch', 'bank_routing_no',
        'mobile_banking_provider', 'mobile_banking_no',
        'is_teacher', 'status', 'meta',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_of_joining' => 'date',
        'date_of_separation' => 'date',
        'is_teacher' => 'boolean',
        'meta' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class);
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
