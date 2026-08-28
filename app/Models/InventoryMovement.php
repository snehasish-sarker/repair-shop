<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasFactory;

    public const TYPE_OPENING_STOCK =
        'opening_stock';

    public const TYPE_STOCK_IN =
        'stock_in';

    public const TYPE_STOCK_OUT =
        'stock_out';

    public const TYPE_ADJUSTMENT_IN =
        'adjustment_in';

    public const TYPE_ADJUSTMENT_OUT =
        'adjustment_out';

    public const TYPE_PURCHASE =
        'purchase';

    public const TYPE_PURCHASE_RETURN =
        'purchase_return';

    public const TYPE_REPAIR_USAGE =
        'repair_usage';

    public const TYPE_REPAIR_RETURN =
        'repair_return';

    public const TYPES = [
        self::TYPE_OPENING_STOCK,
        self::TYPE_STOCK_IN,
        self::TYPE_STOCK_OUT,
        self::TYPE_ADJUSTMENT_IN,
        self::TYPE_ADJUSTMENT_OUT,
        self::TYPE_PURCHASE,
        self::TYPE_PURCHASE_RETURN,
        self::TYPE_REPAIR_USAGE,
        self::TYPE_REPAIR_RETURN,
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'inventory_item_id',
        'created_by',
        'movement_type',
        'quantity_change',
        'quantity_before',
        'quantity_after',
        'unit_cost',
        'total_cost',
        'reference_type',
        'reference_id',
        'reason',
        'notes',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'inventory_item_id' => 'integer',
            'created_by' => 'integer',
            'quantity_change' => 'decimal:3',
            'quantity_before' => 'decimal:3',
            'quantity_after' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'reference_id' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(
            InventoryItem::class,
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by',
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

    public function scopeForItem(
        Builder $query,
        int $inventoryItemId,
    ): Builder {
        return $query->where(
            'inventory_item_id',
            $inventoryItemId,
        );
    }

    public function scopeWithType(
        Builder $query,
        ?string $movementType,
    ): Builder {
        return $query->when(
            filled($movementType),
            fn (Builder $query): Builder =>
                $query->where(
                    'movement_type',
                    $movementType,
                ),
        );
    }

    public function scopeStockIn(
        Builder $query,
    ): Builder {
        return $query->where(
            'quantity_change',
            '>',
            0,
        );
    }

    public function scopeStockOut(
        Builder $query,
    ): Builder {
        return $query->where(
            'quantity_change',
            '<',
            0,
        );
    }

    public function getIsStockInAttribute(): bool
    {
        return (
            (float) $this->quantity_change > 0
        );
    }

    public function getIsStockOutAttribute(): bool
    {
        return (
            (float) $this->quantity_change < 0
        );
    }

    public function getAbsoluteQuantityAttribute(): string
    {
        return number_format(
            abs(
                (float) $this->quantity_change,
            ),
            2,
            '.',
            '',
        );
    }

    public function getMovementTypeLabelAttribute(): string
    {
        return str(
            $this->movement_type,
        )
            ->replace('_', ' ')
            ->title()
            ->toString();
    }

    public function getDirectionAttribute(): string
    {
        if ($this->is_stock_in) {
            return 'in';
        }

        if ($this->is_stock_out) {
            return 'out';
        }

        return 'none';
    }
}