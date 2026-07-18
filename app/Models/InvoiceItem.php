<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    public const TYPE_SERVICE = 'service';

    public const TYPE_PART = 'part';

    public const TYPE_CUSTOM = 'custom';

    public const TYPES = [
        self::TYPE_SERVICE,
        self::TYPE_PART,
        self::TYPE_CUSTOM,
    ];

    protected $fillable = [
        'business_id',
        'invoice_id',
        'repair_job_service_id',
        'repair_job_part_id',
        'type',
        'name',
        'description',
        'sku',
        'unit',
        'quantity',
        'unit_price',
        'subtotal',
        'discount',
        'tax',
        'total',
        'sort_order',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    protected $appends = [
        'type_label',
    ];

    public function scopeForBusiness(
        Builder $query,
        int $businessId,
    ): Builder {
        return $query->where(
            'business_id',
            $businessId,
        );
    }

    public function scopeForInvoice(
        Builder $query,
        int $invoiceId,
    ): Builder {
        return $query->where(
            'invoice_id',
            $invoiceId,
        );
    }

    public function scopeType(
        Builder $query,
        string $type,
    ): Builder {
        return $query->where(
            'type',
            $type,
        );
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(
            Invoice::class,
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function repairJobService(): BelongsTo
    {
        return $this->belongsTo(
            RepairJobService::class,
        );
    }

    public function repairJobPart(): BelongsTo
    {
        return $this->belongsTo(
            RepairJobPart::class,
        );
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => match (
                $this->type
            ) {
                self::TYPE_SERVICE =>
                    'Service',

                self::TYPE_PART =>
                    'Part',

                self::TYPE_CUSTOM =>
                    'Custom',

                default =>
                    ucfirst(
                        str_replace(
                            '_',
                            ' ',
                            (string) $this->type,
                        ),
                    ),
            },
        );
    }
}