<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSubscription extends Model
{
    protected $fillable = [
        'business_id',
        'subscription_plan_id',
        'plan_name',
        'price',
        'validity_days',
        'max_branches',
        'max_staff',
        'max_monthly_repairs',
        'max_inventory_items',
        'features',
        'starts_at',
        'ends_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'features' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }
}