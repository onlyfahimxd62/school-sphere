<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'billing_cycle', 'price', 'currency', 'trial_days',
        'max_students', 'max_staff', 'max_branches', 'included_sms',
        'included_storage_mb', 'mobile_app', 'white_label', 'custom_domain',
        'priority_support', 'features', 'is_public', 'is_deprecated', 'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'mobile_app' => 'boolean',
        'white_label' => 'boolean',
        'custom_domain' => 'boolean',
        'priority_support' => 'boolean',
        'is_public' => 'boolean',
        'is_deprecated' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function feature(string $key, mixed $default = null): mixed
    {
        return data_get($this->features, $key, $default);
    }
}
