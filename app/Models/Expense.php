<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Expense extends Model
{
    use HasFactory;

    public const STATUS_RECORDED = 'recorded';

    public const STATUS_VOIDED = 'voided';

    public const STATUSES = [
        self::STATUS_RECORDED,
        self::STATUS_VOIDED,
    ];

    public const PAYMENT_METHOD_CASH = 'cash';

    public const PAYMENT_METHOD_CARD = 'card';

    public const PAYMENT_METHOD_BANK_TRANSFER = 'bank_transfer';

    public const PAYMENT_METHOD_MOBILE_BANKING = 'mobile_banking';

    public const PAYMENT_METHOD_CHEQUE = 'cheque';

    public const PAYMENT_METHOD_OTHER = 'other';

    public const PAYMENT_METHODS = [
        self::PAYMENT_METHOD_CASH,
        self::PAYMENT_METHOD_CARD,
        self::PAYMENT_METHOD_BANK_TRANSFER,
        self::PAYMENT_METHOD_MOBILE_BANKING,
        self::PAYMENT_METHOD_CHEQUE,
        self::PAYMENT_METHOD_OTHER,
    ];

    protected $fillable = [
        'business_id',
        'expense_category_id',
        'supplier_id',
        'created_by',
        'voided_by',
        'expense_number',
        'status',
        'currency',
        'amount',
        'expense_date',
        'category_name',
        'supplier_name',
        'payee_name',
        'payment_method',
        'transaction_reference',
        'description',
        'notes',
        'receipt_path',
        'receipt_original_name',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
        'voided_at' => 'datetime',
    ];

    protected $appends = [
        'status_label',
        'payment_method_label',
        'receipt_url',
        'has_receipt',
        'is_editable',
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

    public function scopeCategory(
        Builder $query,
        ?int $categoryId,
    ): Builder {
        if ($categoryId === null) {
            return $query;
        }

        return $query->where(
            'expense_category_id',
            $categoryId,
        );
    }

    public function scopeSupplier(
        Builder $query,
        ?int $supplierId,
    ): Builder {
        if ($supplierId === null) {
            return $query;
        }

        return $query->where(
            'supplier_id',
            $supplierId,
        );
    }

    public function scopePaymentMethod(
        Builder $query,
        ?string $paymentMethod,
    ): Builder {
        if (!filled($paymentMethod)) {
            return $query;
        }

        return $query->where(
            'payment_method',
            $paymentMethod,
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
                fn (Builder $query) =>
                    $query->whereDate(
                        'expense_date',
                        '>=',
                        $dateFrom,
                    ),
            )
            ->when(
                filled($dateTo),
                fn (Builder $query) =>
                    $query->whereDate(
                        'expense_date',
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
                        'expense_number',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'description',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'category_name',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'supplier_name',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'payee_name',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'transaction_reference',
                        'like',
                        "%{$search}%",
                    )
                    ->orWhere(
                        'notes',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            ExpenseCategory::class,
            'expense_category_id',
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
            self::STATUS_RECORDED =>
                'Recorded',

            self::STATUS_VOIDED =>
                'Voided',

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

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            self::PAYMENT_METHOD_CASH =>
                'Cash',

            self::PAYMENT_METHOD_CARD =>
                'Card',

            self::PAYMENT_METHOD_BANK_TRANSFER =>
                'Bank Transfer',

            self::PAYMENT_METHOD_MOBILE_BANKING =>
                'Mobile Banking',

            self::PAYMENT_METHOD_CHEQUE =>
                'Cheque',

            self::PAYMENT_METHOD_OTHER =>
                'Other',

            default =>
                ucfirst(
                    str_replace(
                        '_',
                        ' ',
                        $this->payment_method,
                    ),
                ),
        };
    }

    public function getReceiptUrlAttribute(): ?string
    {
        if (!filled($this->receipt_path)) {
            return null;
        }

        return Storage::disk('public')->url(
            $this->receipt_path,
        );
    }

    public function getHasReceiptAttribute(): bool
    {
        return filled(
            $this->receipt_path,
        );
    }

    public function getIsEditableAttribute(): bool
    {
        return $this->status ===
            self::STATUS_RECORDED;
    }

    public function getIsVoidableAttribute(): bool
    {
        return $this->status ===
            self::STATUS_RECORDED;
    }

    public function cashRegisterTransaction(): HasOne
    {
        return $this->hasOne(
            CashRegisterTransaction::class,
        );
    }
}