<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DunningState extends Model
{
    protected $fillable = [
        'tenant_id', 'subscription_id', 'state', 'attempt_count',
        'next_attempt_at', 'grace_ends_at', 'history',
    ];

    protected $casts = [
        'next_attempt_at' => 'datetime',
        'grace_ends_at' => 'datetime',
        'history' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
