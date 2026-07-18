<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
    ];

    protected $fillable = [
        'business_id',
        'name',
        'status',
        'description',
    ];

    protected $appends = [
        'status_label',
        'is_active',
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

    public function scopeActive(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_ACTIVE,
        );
    }

    public function scopeInactive(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_INACTIVE,
        );
    }

    public function scopeSearch(
        Builder $query,
        ?string $search,
    ): Builder {
        if (!filled($search)) {
            return $query;
        }

        $search = trim($search);

        return $query->where(
            function (Builder $query) use ($search): void {
                $query
                    ->where(
                        'name',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'description',
                        'like',
                        "%{$search}%",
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

    public function expenses(): HasMany
    {
        return $this->hasMany(
            Expense::class,
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE =>
                'Active',

            self::STATUS_INACTIVE =>
                'Inactive',

            default =>
                ucfirst(
                    str_replace(
                        '_',
                        ' ',
                        $this->status,
                    ),
                ),
        };
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status ===
            self::STATUS_ACTIVE;
    }
}