<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryPurchaseItem extends Model
{
    protected $fillable = [
        'business_id',
        'inventory_purchase_id',
        'inventory_item_id',
        'item_name',
        'item_sku',
        'item_barcode',
        'item_category',
        'item_brand',
        'item_unit',
        'item_description',
        'quantity',
        'received_quantity',
        'unit_cost',
        'discount',
        'subtotal',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'inventory_purchase_id' => 'integer',
            'inventory_item_id' => 'integer',
            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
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

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(
            InventoryPurchase::class,
            'inventory_purchase_id',
        );
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function getRemainingQuantityAttribute(): string
    {
        $quantity = (float) $this->quantity;

        $receivedQuantity = (float) (
            $this->received_quantity
        );

        return number_format(
            max(
                0,
                $quantity - $receivedQuantity,
            ),
            3,
            '.',
            '',
        );
    }

    public function getIsFullyReceivedAttribute(): bool
    {
        return (float) $this->received_quantity
            >= (float) $this->quantity;
    }

    public function getIsPartiallyReceivedAttribute(): bool
    {
        $receivedQuantity = (float) (
            $this->received_quantity
        );

        return $receivedQuantity > 0
            && $receivedQuantity
                < (float) $this->quantity;
    }
}