<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryPurchase extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_ORDERED = 'ordered';

    public const STATUS_PARTIALLY_RECEIVED =
        'partially_received';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ORDERED,
        self::STATUS_PARTIALLY_RECEIVED,
        self::STATUS_RECEIVED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'business_id',
        'supplier_id',
        'created_by',
        'received_by',
        'purchase_number',
        'invoice_number',
        'supplier_name',
        'supplier_contact_person',
        'supplier_phone',
        'supplier_email',
        'status',
        'purchase_date',
        'expected_delivery_date',
        'received_at',
        'cancelled_at',
        'subtotal',
        'discount',
        'tax',
        'shipping_cost',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'supplier_id' => 'integer',
            'created_by' => 'integer',
            'received_by' => 'integer',
            'purchase_date' => 'date',
            'expected_delivery_date' => 'date',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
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

    public function scopeDraft(
        Builder $query,
    ): Builder {
        return $query->where(
            $this->qualifyColumn('status'),
            self::STATUS_DRAFT,
        );
    }

    public function scopeReceived(
        Builder $query,
    ): Builder {
        return $query->where(
            $this->qualifyColumn('status'),
            self::STATUS_RECEIVED,
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(
            Supplier::class,
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by',
        );
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'received_by',
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            InventoryPurchaseItem::class,
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return str($this->status)
            ->replace('_', ' ')
            ->title()
            ->toString();
    }

    public function getIsEditableAttribute(): bool
    {
        return in_array(
            $this->status,
            [
                self::STATUS_DRAFT,
                self::STATUS_ORDERED,
            ],
            true,
        );
    }

    public function getIsReceivableAttribute(): bool
    {
        return in_array(
            $this->status,
            [
                self::STATUS_ORDERED,
                self::STATUS_PARTIALLY_RECEIVED,
            ],
            true,
        );
    }

    public function getIsCancellableAttribute(): bool
    {
        return in_array(
            $this->status,
            [
                self::STATUS_DRAFT,
                self::STATUS_ORDERED,
            ],
            true,
        );
    }
}