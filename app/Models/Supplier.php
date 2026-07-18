<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
    ];

    protected $fillable = [
        'business_id',
        'name',
        'contact_person',
        'email',
        'phone',
        'alternate_phone',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'tax_number',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
        ];
    }

    public function scopeForBusiness(
        Builder $query,
        int $businessId,
    ): Builder {
        return $query->where(
            $this->qualifyColumn('business_id'),
            $businessId,
        );
    }

    public function scopeActive(
        Builder $query,
    ): Builder {
        return $query->where(
            $this->qualifyColumn('status'),
            self::STATUS_ACTIVE,
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function getFullAddressAttribute(): ?string
    {
        $address = collect([
            $this->address_line_1,
            $this->address_line_2,
            $this->city,
            $this->state,
            $this->postal_code,
            $this->country,
        ])
            ->filter(
                fn (?string $value): bool => filled(
                    $value,
                ),
            )
            ->implode(', ');

        return $address !== ''
            ? $address
            : null;
    }

    public function inventoryPurchases(): HasMany
    {
        return $this->hasMany(
            InventoryPurchase::class,
        );
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(
            Expense::class,
        );
    }
}