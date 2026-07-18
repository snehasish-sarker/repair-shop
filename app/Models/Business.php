<?php

namespace App\Models;

use App\Enums\BusinessCurrency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'email',
        'phone',
        'logo',
        'address',
        'currency',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'currency' => BusinessCurrency::class,
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BusinessSubscription::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owners(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('user_type', 'owner');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'owner_id',
        );
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class)
            ->where('user_type', 'staff');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(
            Customer::class,
        );
    }

    public function devices(): HasMany
    {
        return $this->hasMany(
            Device::class,
        );
    }

    public function services(): HasMany
    {
        return $this->hasMany(
            Service::class,
        );
    }

    public function repairJobs(): HasMany
    {
        return $this->hasMany(
            RepairJob::class,
        );
    }

    public function repairJobServices(): HasMany
    {
        return $this->hasMany(
            RepairJobService::class,
        );
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(
            InventoryItem::class,
        );
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(
            InventoryMovement::class,
        );
    }

    public function formatAmount(
        int|float|string $amount,
        int $decimals = 2,
    ): string {
        return sprintf(
            '%s %s',
            $this->currency->value,
            number_format((float) $amount, $decimals),
        );
    }

    public function repairJobParts(): HasMany
    {
        return $this->hasMany(RepairJobPart::class);
    }

    public function inventoryPurchases(): HasMany
    {
        return $this->hasMany(
            InventoryPurchase::class,
        );
    }

    public function inventoryPurchaseItems(): HasMany
    {
        return $this->hasMany(
            InventoryPurchaseItem::class,
        );
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(
            Invoice::class,
        );
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(
            InvoiceItem::class,
        );
    }

    public function invoicePayments(): HasMany
    {
        return $this->hasMany(
            InvoicePayment::class,
        );
    }

    public function expenseCategories(): HasMany
    {
        return $this->hasMany(
            ExpenseCategory::class,
        );
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(
            Expense::class,
        );
    }

    public function cashRegisterSessions(): HasMany
    {
        return $this->hasMany(
            CashRegisterSession::class,
        );
    }

    public function cashRegisterTransactions(): HasMany
    {
        return $this->hasMany(
            CashRegisterTransaction::class,
        );
    }
}