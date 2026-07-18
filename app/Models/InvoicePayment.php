<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InvoicePayment extends Model
{
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_VOIDED = 'voided';

    public const STATUSES = [
        self::STATUS_COMPLETED,
        self::STATUS_VOIDED,
    ];

    public const METHOD_CASH = 'cash';

    public const METHOD_CARD = 'card';

    public const METHOD_BANK_TRANSFER =
        'bank_transfer';

    public const METHOD_MOBILE_BANKING =
        'mobile_banking';

    public const METHOD_CHEQUE = 'cheque';

    public const METHOD_OTHER = 'other';

    public const PAYMENT_METHODS = [
        self::METHOD_CASH,
        self::METHOD_CARD,
        self::METHOD_BANK_TRANSFER,
        self::METHOD_MOBILE_BANKING,
        self::METHOD_CHEQUE,
        self::METHOD_OTHER,
    ];

    protected $fillable = [
        'business_id',
        'invoice_id',
        'received_by',
        'voided_by',
        'payment_number',
        'status',
        'payment_method',
        'currency',
        'amount',
        'transaction_reference',
        'paid_at',
        'voided_at',
        'void_reason',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    protected $appends = [
        'status_label',
        'payment_method_label',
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

    public function scopeForInvoice(
        Builder $query,
        int $invoiceId,
    ): Builder {
        return $query->where(
            'invoice_id',
            $invoiceId,
        );
    }

    public function scopeStatus(
        Builder $query,
        string $status,
    ): Builder {
        return $query->where(
            'status',
            $status,
        );
    }

    public function scopeCompleted(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_COMPLETED,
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

    public function scopePaymentMethod(
        Builder $query,
        string $paymentMethod,
    ): Builder {
        return $query->where(
            'payment_method',
            $paymentMethod,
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

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'received_by',
        );
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'voided_by',
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => match (
                $this->status
            ) {
                self::STATUS_COMPLETED =>
                    'Completed',

                self::STATUS_VOIDED =>
                    'Voided',

                default =>
                    ucfirst(
                        str_replace(
                            '_',
                            ' ',
                            (string) $this->status,
                        ),
                    ),
            },
        );
    }

    protected function paymentMethodLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => match (
                $this->payment_method
            ) {
                self::METHOD_CASH =>
                    'Cash',

                self::METHOD_CARD =>
                    'Card',

                self::METHOD_BANK_TRANSFER =>
                    'Bank Transfer',

                self::METHOD_MOBILE_BANKING =>
                    'Mobile Banking',

                self::METHOD_CHEQUE =>
                    'Cheque',

                self::METHOD_OTHER =>
                    'Other',

                default =>
                    ucfirst(
                        str_replace(
                            '_',
                            ' ',
                            (string) $this->payment_method,
                        ),
                    ),
            },
        );
    }

    protected function isVoidable(): Attribute
    {
        return Attribute::get(
            fn (): bool =>
                $this->status ===
                self::STATUS_COMPLETED,
        );
    }

    public function cashRegisterTransaction(): HasOne
    {
        return $this->hasOne(
            CashRegisterTransaction::class,
        );
    }
}