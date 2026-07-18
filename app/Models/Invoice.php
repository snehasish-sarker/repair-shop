<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_PARTIALLY_PAID =
        'partially_paid';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ISSUED,
        self::STATUS_PARTIALLY_PAID,
        self::STATUS_PAID,
        self::STATUS_VOID,
    ];

    protected $fillable = [
        'business_id',
        'repair_job_id',
        'customer_id',
        'created_by',
        'invoice_number',
        'status',
        'currency',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_address',
        'invoice_date',
        'due_date',
        'issued_at',
        'paid_at',
        'voided_at',
        'subtotal',
        'discount',
        'tax',
        'total',
        'paid_amount',
        'balance_due',
        'notes',
        'terms',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
    ];

    protected $appends = [
        'status_label',
        'is_editable',
        'is_issuable',
        'is_payable',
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

    public function scopeStatus(
        Builder $query,
        string $status,
    ): Builder {
        return $query->where(
            'status',
            $status,
        );
    }

    public function scopeDraft(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_DRAFT,
        );
    }

    public function scopeIssued(
        Builder $query,
    ): Builder {
        return $query->whereIn(
            'status',
            [
                self::STATUS_ISSUED,
                self::STATUS_PARTIALLY_PAID,
            ],
        );
    }

    public function scopeOutstanding(
        Builder $query,
    ): Builder {
        return $query
            ->whereIn(
                'status',
                [
                    self::STATUS_ISSUED,
                    self::STATUS_PARTIALLY_PAID,
                ],
            )
            ->where(
                'balance_due',
                '>',
                0,
            );
    }

    public function scopePaid(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_PAID,
        );
    }

    public function scopeVoid(
        Builder $query,
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_VOID,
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            Customer::class,
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by',
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            InvoiceItem::class,
        )->orderBy('sort_order')
            ->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            InvoicePayment::class,
        )->latest('paid_at')
            ->latest('id');
    }

    public function completedPayments(): HasMany
    {
        return $this->hasMany(
            InvoicePayment::class,
        )->where(
            'status',
            InvoicePayment::STATUS_COMPLETED,
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(
            fn (): string => match (
                $this->status
            ) {
                self::STATUS_DRAFT =>
                    'Draft',

                self::STATUS_ISSUED =>
                    'Issued',

                self::STATUS_PARTIALLY_PAID =>
                    'Partially Paid',

                self::STATUS_PAID =>
                    'Paid',

                self::STATUS_VOID =>
                    'Void',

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

    protected function isEditable(): Attribute
    {
        return Attribute::get(
            fn (): bool =>
                $this->status ===
                self::STATUS_DRAFT,
        );
    }

    protected function isIssuable(): Attribute
    {
        return Attribute::get(
            fn (): bool =>
                $this->status ===
                    self::STATUS_DRAFT &&
                $this->items()->exists() &&
                (float) $this->total > 0,
        );
    }

    protected function isPayable(): Attribute
    {
        return Attribute::get(
            fn (): bool =>
                in_array(
                    $this->status,
                    [
                        self::STATUS_ISSUED,
                        self::STATUS_PARTIALLY_PAID,
                    ],
                    true,
                ) &&
                (float) $this->balance_due > 0,
        );
    }

    protected function isVoidable(): Attribute
    {
        return Attribute::get(
            fn (): bool =>
                in_array(
                    $this->status,
                    [
                        self::STATUS_ISSUED,
                        self::STATUS_PARTIALLY_PAID,
                    ],
                    true,
                ),
        );
    }
}