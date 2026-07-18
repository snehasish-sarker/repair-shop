<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairJobPart extends Model
{
    protected $fillable = [
        'business_id',
        'repair_job_id',
        'inventory_item_id',
        'part_name',
        'part_sku',
        'part_barcode',
        'part_category',
        'part_brand',
        'part_unit',
        'part_description',
        'quantity',
        'cost_price',
        'selling_price',
        'discount',
        'subtotal',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'repair_job_id' => 'integer',
            'inventory_item_id' => 'integer',
            'quantity' => 'decimal:3',
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function scopeForBusiness(
        Builder $query,
        int $businessId
    ): Builder {
        return $query->where(
            $this->qualifyColumn('business_id'),
            $businessId
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(RepairJob::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(
            InvoiceItem::class,
        );
    }
}