<?php

declare(strict_types=1);

namespace App\Domains\Students\Models;

use App\Domains\Identity\Models\User;
use App\Support\Concerns\HasUlid;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StudentParent extends Model
{
    use BelongsToTenant;
    use HasUlid;

    protected $table = 'parents';

    protected $fillable = [
        'tenant_id', 'ulid', 'user_id', 'name', 'phone', 'email',
        'relation', 'occupation', 'workplace', 'monthly_income',
        'address', 'national_id', 'photo_path', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'monthly_income' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_parent_links', 'parent_id', 'student_id')
            ->withPivot('relation', 'is_primary_contact', 'has_pickup_authority')
            ->withTimestamps();
    }
}
