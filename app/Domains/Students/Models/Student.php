<?php

declare(strict_types=1);

namespace App\Domains\Students\Models;

use App\Domains\Academic\Models\Section;
use App\Domains\Academic\Models\SchoolClass;
use App\Domains\Identity\Models\User;
use App\Domains\Org\Models\Branch;
use App\Support\Concerns\HasUlid;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use BelongsToTenant;
    use HasUlid;
    use SoftDeletes;

    protected $fillable = [
        'tenant_id', 'branch_id', 'ulid', 'admission_no', 'roll_no',
        'class_id', 'section_id', 'academic_year_id',
        'first_name', 'last_name', 'gender', 'date_of_birth',
        'blood_group', 'religion', 'nationality', 'mother_tongue',
        'birth_certificate_no', 'national_id', 'student_card_no',
        'photo_path', 'address', 'city', 'district', 'postal_code',
        'phone', 'email', 'emergency_contact_name', 'emergency_contact_phone',
        'admission_date', 'previous_school', 'previous_class',
        'medical_notes', 'house', 'transport_route_id', 'hostel_room_id',
        'status', 'user_id', 'meta',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'admission_date' => 'date',
        'meta' => 'array',
    ];

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(StudentParent::class, 'student_parent_links', 'student_id', 'parent_id')
            ->withPivot('relation', 'is_primary_contact', 'has_pickup_authority')
            ->withTimestamps();
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(StudentTransfer::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
