<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory;

    public const STATUSES = [
        'active',
        'inactive',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'name',
        'sku',
        'barcode',
        'category',
        'brand',
        'unit',
        'description',
        'cost_price',
        'selling_price',
        'quantity',
        'reorder_level',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'quantity' => 'decimal:3',
            'reorder_level' => 'decimal:3',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function scopeForBusiness(
        Builder $query,
        int $businessId,
    ): Builder {
        return $query->where(
            'business_id',
            $businessId,
        );
    }

    public function scopeActive(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            'active',
        );
    }

    public function scopeLowStock(
        Builder $query,
    ): Builder {
        return $query
            ->where(
                'reorder_level',
                '>',
                0,
            )
            ->whereColumn(
                'quantity',
                '<=',
                'reorder_level',
            );
    }

    public function scopeOutOfStock(
        Builder $query,
    ): Builder {
        return $query->where(
            'quantity',
            '<=',
            0,
        );
    }

    public function getIsLowStockAttribute(): bool
    {
        return (
            (float) $this->reorder_level > 0 &&
            (float) $this->quantity <=
                (float) $this->reorder_level
        );
    }

    public function getIsOutOfStockAttribute(): bool
    {
        return (float) $this->quantity <= 0;
    }

    public function movements(): HasMany
    {
        return $this->hasMany(
            InventoryMovement::class,
        );
    }

    public function getStockValueAttribute(): string
    {
        $value = (
            (float) $this->quantity *
            (float) $this->cost_price
        );

        return number_format(
            $value,
            2,
            '.',
            '',
        );
    }

    public function getPotentialRevenueAttribute(): string
    {
        $value = (
            (float) $this->quantity *
            (float) $this->selling_price
        );

        return number_format(
            $value,
            2,
            '.',
            '',
        );
    }

    public function repairJobParts(): HasMany
    {
        return $this->hasMany(RepairJobPart::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(
            InventoryPurchaseItem::class,
        );
    }
}