<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'customer_id',
        'device_type',
        'brand',
        'model',
        'serial_number',
        'imei',
        'color',
        'condition_notes',
        'accessories',
        'notes',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'customer_id' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            Customer::class,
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

    public function scopeForCustomer(
        Builder $query,
        int $customerId,
    ): Builder {
        return $query->where(
            'customer_id',
            $customerId,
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

    public function repairJobs(): HasMany
    {
        return $this->hasMany(
            RepairJob::class,
        );
    }

    public function getDisplayNameAttribute(): string
    {
        $parts = array_filter([
            $this->brand,
            $this->model,
        ]);

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return $this->device_type;
    }
}