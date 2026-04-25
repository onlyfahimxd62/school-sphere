<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Subscription extends Model
{
    protected $fillable = [
        'tenant_id', 'plan_id', 'status', 'billing_cycle',
        'current_period_starts_at', 'current_period_ends_at',
        'trial_ends_at', 'canceled_at', 'ended_at',
        'cancel_at_period_end', 'meta',
    ];

    protected $casts = [
        'current_period_starts_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'canceled_at' => 'datetime',
        'ended_at' => 'datetime',
        'cancel_at_period_end' => 'boolean',
        'meta' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionItem::class);
    }

    public function dunning(): HasOne
    {
        return $this->hasOne(DunningState::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && (! $this->current_period_ends_at || $this->current_period_ends_at->isFuture());
    }

    public function isInTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }
}
