<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'name',
        'code',
        'description',
        'default_price',
        'estimated_duration_minutes',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'default_price' => 'decimal:2',
            'estimated_duration_minutes' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function repairJobServices(): HasMany
    {
        return $this->hasMany(
            RepairJobService::class,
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

    public function getFormattedDurationAttribute(): ?string
    {
        $minutes = $this->estimated_duration_minutes;

        if ($minutes === null) {
            return null;
        }

        if ($minutes < 60) {
            return sprintf(
                '%d min',
                $minutes,
            );
        }

        $hours = intdiv(
            $minutes,
            60,
        );

        $remainingMinutes = $minutes % 60;

        if ($remainingMinutes === 0) {
            return sprintf(
                '%d hr',
                $hours,
            );
        }

        return sprintf(
            '%d hr %d min',
            $hours,
            $remainingMinutes,
        );
    }
}