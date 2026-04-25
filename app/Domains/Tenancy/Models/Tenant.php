<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Models;

use App\Domains\Identity\Models\User;
use App\Support\Concerns\HasUlid;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tenants are the central anchor of the SaaS. Every tenant-scoped model
 * carries a `tenant_id` referencing this row. The {@see Tenant} model
 * itself is **not** tenant-scoped (super-admin views all tenants).
 */
class Tenant extends Model
{
    use HasFactory;
    use HasUlid;
    use SoftDeletes;

    protected $fillable = [
        'ulid', 'name', 'subdomain', 'custom_domain', 'status', 'plan_id',
        'trial_ends_at', 'owner_user_id', 'timezone', 'locale', 'currency',
        'logo_path', 'favicon_path', 'primary_color', 'secondary_color',
        'feature_flags', 'meta', 'activated_at', 'suspended_at', 'terminated_at',
    ];

    protected $casts = [
        'feature_flags' => 'array',
        'meta' => 'array',
        'trial_ends_at' => 'datetime',
        'activated_at' => 'datetime',
        'suspended_at' => 'datetime',
        'terminated_at' => 'datetime',
    ];

    public const STATUS_TRIAL = 'trial';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAST_DUE = 'past_due';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_TERMINATED = 'terminated';

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->whereIn('status', ['active', 'past_due'])
            ->orderByDesc('current_period_ends_at')
            ->first();
    }

    public function feature(string $key, mixed $default = null): mixed
    {
        return data_get($this->feature_flags, $key, $default);
    }

    public function isOperational(): bool
    {
        return in_array($this->status, [
            self::STATUS_TRIAL,
            self::STATUS_ACTIVE,
            self::STATUS_PAST_DUE,
        ], true);
    }

    protected static function newFactory(): TenantFactory
    {
        return TenantFactory::new();
    }
}
