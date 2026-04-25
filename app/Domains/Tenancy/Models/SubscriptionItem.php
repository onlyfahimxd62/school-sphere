<?php

declare(strict_types=1);

namespace App\Domains\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionItem extends Model
{
    protected $fillable = [
        'subscription_id', 'item_type', 'item_code',
        'quantity', 'unit_price', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'unit_price' => 'decimal:2',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
