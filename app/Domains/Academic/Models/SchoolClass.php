<?php

declare(strict_types=1);

namespace App\Domains\Academic\Models;

use App\Support\Concerns\HasUlid;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * "class" is a reserved word in PHP, so the model is named SchoolClass and
 * tied explicitly to the `classes` table.
 */
class SchoolClass extends Model
{
    use BelongsToTenant;
    use HasUlid;

    protected $table = 'classes';

    protected $fillable = [
        'tenant_id', 'branch_id', 'ulid', 'code', 'name',
        'level', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class, 'class_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }
}
