<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'name',
        'phone',
        'email',
        'address',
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

    public function devices(): HasMany
    {
        return $this->hasMany(
            Device::class,
        );
    }

    public function repairJobs(): HasMany
    {
        return $this->hasMany(
            RepairJob::class,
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

    public function invoices(): HasMany
    {
        return $this->hasMany(
            Invoice::class,
        );
    }
}