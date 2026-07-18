<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashRegisterTransaction extends Model
{
    use HasFactory;

    public const STATUS_RECORDED = 'recorded';

    public const STATUS_VOIDED = 'voided';

    public const STATUSES = [
        self::STATUS_RECORDED,
        self::STATUS_VOIDED,
    ];

    public const DIRECTION_CASH_IN = 'cash_in';

    public const DIRECTION_CASH_OUT = 'cash_out';

    public const DIRECTIONS = [
        self::DIRECTION_CASH_IN,
        self::DIRECTION_CASH_OUT,
    ];

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_INVOICE_PAYMENT = 'invoice_payment';

    public const SOURCE_EXPENSE = 'expense';

    public const SOURCES = [
        self::SOURCE_MANUAL,
        self::SOURCE_INVOICE_PAYMENT,
        self::SOURCE_EXPENSE,
    ];

    protected $fillable = [
        'business_id',
        'cash_register_session_id',
        'invoice_payment_id',
        'expense_id',
        'created_by',
        'voided_by',
        'transaction_number',
        'status',
        'direction',
        'source',
        'currency',
        'amount',
        'occurred_at',
        'description',
        'reference',
        'notes',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'occurred_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    protected $appends = [
        'status_label',
        'direction_label',
        'source_label',
        'is_recorded',
        'is_voided',
        'is_manual',
        'is_cash_in',
        'is_cash_out',
        'is_voidable',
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

    public function scopeForSession(
        Builder $query,
        int $sessionId,
    ): Builder {
        return $query->where(
            'cash_register_session_id',
            $sessionId,
        );
    }

    public function scopeRecorded(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_RECORDED,
        );
    }

    public function scopeVoided(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_VOIDED,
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

    public function scopeDirection(
        Builder $query,
        ?string $direction,
    ): Builder {
        if (!filled($direction)) {
            return $query;
        }

        return $query->where(
            'direction',
            $direction,
        );
    }

    public function scopeSource(
        Builder $query,
        ?string $source,
    ): Builder {
        if (!filled($source)) {
            return $query;
        }

        return $query->where(
            'source',
            $source,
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
                    'occurred_at',
                    '>=',
                    $dateFrom,
                ),
            )
            ->when(
                filled($dateTo),
                fn (Builder $query): Builder => $query->whereDate(
                    'occurred_at',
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
                        'transaction_number',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'description',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'reference',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'notes',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'void_reason',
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

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            CashRegisterSession::class,
            'cash_register_session_id',
        );
    }

    public function invoicePayment(): BelongsTo
    {
        return $this->belongsTo(
            InvoicePayment::class,
        );
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(
            Expense::class,
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by',
        );
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'voided_by',
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_RECORDED => 'Recorded',
            self::STATUS_VOIDED => 'Voided',
            default => ucfirst(
                str_replace(
                    '_',
                    ' ',
                    $this->status,
                ),
            ),
        };
    }

    public function getDirectionLabelAttribute(): string
    {
        return match ($this->direction) {
            self::DIRECTION_CASH_IN => 'Cash In',
            self::DIRECTION_CASH_OUT => 'Cash Out',
            default => ucfirst(
                str_replace(
                    '_',
                    ' ',
                    $this->direction,
                ),
            ),
        };
    }

    public function getSourceLabelAttribute(): string
    {
        return match ($this->source) {
            self::SOURCE_MANUAL => 'Manual',
            self::SOURCE_INVOICE_PAYMENT => 'Invoice Payment',
            self::SOURCE_EXPENSE => 'Expense',
            default => ucfirst(
                str_replace(
                    '_',
                    ' ',
                    $this->source,
                ),
            ),
        };
    }

    public function getIsRecordedAttribute(): bool
    {
        return $this->status === self::STATUS_RECORDED;
    }

    public function getIsVoidedAttribute(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function getIsManualAttribute(): bool
    {
        return $this->source === self::SOURCE_MANUAL;
    }

    public function getIsCashInAttribute(): bool
    {
        return $this->direction === self::DIRECTION_CASH_IN;
    }

    public function getIsCashOutAttribute(): bool
    {
        return $this->direction === self::DIRECTION_CASH_OUT;
    }

    public function getIsVoidableAttribute(): bool
    {
        return $this->is_recorded &&
            $this->is_manual &&
            $this->session?->is_open === true;
    }
}