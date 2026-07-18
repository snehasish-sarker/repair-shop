<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairJobService extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'repair_job_id',
        'service_id',
        'service_name',
        'service_code',
        'description',
        'quantity',
        'unit_price',
        'discount_amount',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'repair_job_id' => 'integer',
            'service_id' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(
            function (
                RepairJobService $repairJobService,
            ): void {
                $quantity = max(
                    1,
                    (int) (
                        $repairJobService->quantity ?? 1
                    ),
                );

                $unitPrice = (float) (
                    $repairJobService->unit_price ?? 0
                );

                $discountAmount = max(
                    0,
                    (float) (
                        $repairJobService
                            ->discount_amount ?? 0
                    ),
                );

                $subtotal = round(
                    $quantity * $unitPrice,
                    2,
                );

                $repairJobService->quantity =
                    $quantity;

                $repairJobService->discount_amount =
                    min(
                        $discountAmount,
                        $subtotal,
                    );

                $repairJobService->total_amount =
                    round(
                        $subtotal -
                        $repairJobService
                            ->discount_amount,
                        2,
                    );
            },
        );
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function repairJob(): BelongsTo
    {
        return $this->belongsTo(
            RepairJob::class,
        );
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(
            Service::class,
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

    public function getSubtotalAttribute(): string
    {
        $subtotal = (
            (int) $this->quantity
            * (float) $this->unit_price
        );

        return number_format(
            $subtotal,
            2,
            '.',
            '',
        );
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(
            InvoiceItem::class,
        );
    }
}