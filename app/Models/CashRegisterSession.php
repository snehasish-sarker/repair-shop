<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegisterSession extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'business_id',
        'opened_by',
        'closed_by',
        'session_number',
        'status',
        'open_session_key',
        'currency',
        'opening_balance',
        'cash_in_total',
        'cash_out_total',
        'expected_closing_balance',
        'actual_closing_balance',
        'closing_variance',
        'opened_at',
        'closed_at',
        'opening_notes',
        'closing_notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'cash_in_total' => 'decimal:2',
        'cash_out_total' => 'decimal:2',
        'expected_closing_balance' => 'decimal:2',
        'actual_closing_balance' => 'decimal:2',
        'closing_variance' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected $appends = [
        'status_label',
        'is_open',
        'is_closed',
        'can_receive_transactions',
        'can_close',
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

    public function scopeOpen(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_OPEN,
        );
    }

    public function scopeClosed(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_CLOSED,
        );
    }

    public function scopeStatus(
        Builder $query,
        ?string $status,
    ): Builder {
        if (!filled($status)) {
            return $query;
        }

        return $query->where(
            'status',
            $status,
        );
    }

    public function scopeDateBetween(
        Builder $query,
        ?string $dateFrom,
        ?string $dateTo,
    ): Builder {
        return $query
            ->when(
                filled($dateFrom),
                fn (Builder $query): Builder => $query->whereDate(
                    'opened_at',
                    '>=',
                    $dateFrom,
                ),
            )
            ->when(
                filled($dateTo),
                fn (Builder $query): Builder => $query->whereDate(
                    'opened_at',
                    '<=',
                    $dateTo,
                ),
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
                        'session_number',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'opening_notes',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'closing_notes',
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

    public function opener(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'opened_by',
        );
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'closed_by',
        );
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(
            CashRegisterTransaction::class,
        );
    }

    public function recordedTransactions(): HasMany
    {
        return $this->transactions()->where(
            'status',
            CashRegisterTransaction::STATUS_RECORDED,
        );
    }

    public function cashInTransactions(): HasMany
    {
        return $this->transactions()
            ->where(
                'status',
                CashRegisterTransaction::STATUS_RECORDED,
            )
            ->where(
                'direction',
                CashRegisterTransaction::DIRECTION_CASH_IN,
            );
    }

    public function cashOutTransactions(): HasMany
    {
        return $this->transactions()
            ->where(
                'status',
                CashRegisterTransaction::STATUS_RECORDED,
            )
            ->where(
                'direction',
                CashRegisterTransaction::DIRECTION_CASH_OUT,
            );
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'Open',
            self::STATUS_CLOSED => 'Closed',
            default => ucfirst(
                str_replace(
                    '_',
                    ' ',
                    $this->status,
                ),
            ),
        };
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function getIsClosedAttribute(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function getCanReceiveTransactionsAttribute(): bool
    {
        return $this->is_open;
    }

    public function getCanCloseAttribute(): bool
    {
        return $this->is_open;
    }
}