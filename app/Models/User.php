<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected string $guard_name = 'web';

    protected $fillable = [
        'business_id',
        'user_type',
        'name',
        'email',
        'phone',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Business where this user works as a staff member.
     *
     * Uses the users.business_id column.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
            'business_id'
        );
    }

    /**
     * Business owned by this user.
     *
     * Uses the businesses.owner_id column.
     */
    public function ownedBusiness(): HasOne
    {
        return $this->hasOne(
            Business::class,
            'owner_id'
        );
    }

    public function assignedRepairJobs(): HasMany
    {
        return $this->hasMany(
            RepairJob::class,
            'assigned_to',
        );
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(
            InventoryMovement::class,
            'created_by',
        );
    }

    public function isOwner(): bool
    {
        return $this->user_type === 'owner';
    }

    public function isStaff(): bool
    {
        return $this->user_type === 'staff';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function createdInventoryPurchases(): HasMany
    {
        return $this->hasMany(
            InventoryPurchase::class,
            'created_by',
        );
    }

    public function receivedInventoryPurchases(): HasMany
    {
        return $this->hasMany(
            InventoryPurchase::class,
            'received_by',
        );
    }

    public function createdInvoices(): HasMany
    {
        return $this->hasMany(
            Invoice::class,
            'created_by',
        );
    }

    public function receivedInvoicePayments(): HasMany
    {
        return $this->hasMany(
            InvoicePayment::class,
            'received_by',
        );
    }

    public function voidedInvoicePayments(): HasMany
    {
        return $this->hasMany(
            InvoicePayment::class,
            'voided_by',
        );
    }

    public function createdExpenses(): HasMany
    {
        return $this->hasMany(
            Expense::class,
            'created_by',
        );
    }

    public function voidedExpenses(): HasMany
    {
        return $this->hasMany(
            Expense::class,
            'voided_by',
        );
    }

    public function openedCashRegisterSessions(): HasMany
    {
        return $this->hasMany(
            CashRegisterSession::class,
            'opened_by',
        );
    }

    public function closedCashRegisterSessions(): HasMany
    {
        return $this->hasMany(
            CashRegisterSession::class,
            'closed_by',
        );
    }

    public function createdCashRegisterTransactions(): HasMany
    {
        return $this->hasMany(
            CashRegisterTransaction::class,
            'created_by',
        );
    }

    public function voidedCashRegisterTransactions(): HasMany
    {
        return $this->hasMany(
            CashRegisterTransaction::class,
            'voided_by',
        );
    }
}