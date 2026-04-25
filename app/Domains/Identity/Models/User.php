<?php

declare(strict_types=1);

namespace App\Domains\Identity\Models;

use App\Domains\Tenancy\Models\Tenant;
use App\Support\Concerns\HasUlid;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Application user. Carries a `tenant_id` for tenant scoping and a
 * `user_type` enum that decides which polymorphic profile (student,
 * employee, parent) the user maps to.
 *
 * Authentication uses Sanctum personal access tokens for the mobile API
 * and the standard session guard for the web app. Tenant resolution for
 * the active user is handled by the {@see ResolveTenant} middleware which
 * sets the spatie permission team key to {@see User::$tenant_id} so role
 * checks are tenant-aware.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use HasUlid;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'ulid', 'tenant_id', 'name', 'email', 'phone', 'password',
        'locale', 'timezone', 'avatar_path', 'is_active',
        'user_type', 'linked_student_id', 'linked_employee_id',
        'linked_parent_id', 'must_change_password', 'meta',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
        'last_login_at' => 'datetime',
        'locked_until' => 'datetime',
        'password_changed_at' => 'datetime',
        'meta' => 'array',
    ];

    public const TYPE_SAAS = 'saas';
    public const TYPE_STAFF = 'staff';
    public const TYPE_TEACHER = 'teacher';
    public const TYPE_STUDENT = 'student';
    public const TYPE_PARENT = 'parent';
    public const TYPE_APPLICANT = 'applicant';

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isSaasUser(): bool
    {
        return $this->user_type === self::TYPE_SAAS;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function recordSuccessfulLogin(?string $ip = null): void
    {
        $this->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
            'failed_login_count' => 0,
            'locked_until' => null,
        ])->saveQuietly();
    }

    public function recordFailedLogin(int $maxAttempts = 5, int $lockMinutes = 15): void
    {
        $count = $this->failed_login_count + 1;
        $update = ['failed_login_count' => $count];

        if ($count >= $maxAttempts) {
            $update['locked_until'] = now()->addMinutes($lockMinutes);
        }

        $this->forceFill($update)->saveQuietly();
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
