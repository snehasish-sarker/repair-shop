<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepairJob extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending',
        'diagnosing',
        'waiting_for_approval',
        'approved',
        'in_progress',
        'waiting_for_parts',
        'completed',
        'delivered',
        'cancelled',
    ];

    public const PRIORITIES = [
        'low',
        'normal',
        'high',
        'urgent',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_id',
        'customer_id',
        'device_id',
        'assigned_to',
        'job_number',
        'status',
        'priority',
        'reported_issue',
        'diagnosis',
        'work_notes',
        'completion_notes',
        'estimated_cost',
        'final_cost',
        'expected_completion_at',
        'started_at',
        'completed_at',
        'delivered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'customer_id' => 'integer',
            'device_id' => 'integer',
            'assigned_to' => 'integer',

            'estimated_cost' => 'decimal:2',
            'final_cost' => 'decimal:2',

            'expected_completion_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(
            Business::class,
        );
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            Customer::class,
        );
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(
            Device::class,
        );
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to',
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

    public function scopeWithStatus(
        Builder $query,
        string $status,
    ): Builder {
        return $query->where(
            'status',
            $status,
        );
    }

    public function scopeWithPriority(
        Builder $query,
        string $priority,
    ): Builder {
        return $query->where(
            'priority',
            $priority,
        );
    }

    public function scopeAssignedTo(
        Builder $query,
        int $userId,
    ): Builder {
        return $query->where(
            'assigned_to',
            $userId,
        );
    }

    public function scopeOpen(
        Builder $query,
    ): Builder {
        return $query->whereNotIn(
            'status',
            [
                'delivered',
                'cancelled',
            ],
        );
    }

    public function scopeClosed(
        Builder $query,
    ): Builder {
        return $query->whereIn(
            'status',
            [
                'delivered',
                'cancelled',
            ],
        );
    }

    public function getIsClosedAttribute(): bool
    {
        return in_array(
            $this->status,
            [
                'delivered',
                'cancelled',
            ],
            true,
        );
    }

    public function getStatusLabelAttribute(): string
    {
        return str(
            $this->status,
        )
            ->replace('_', ' ')
            ->title()
            ->toString();
    }

    public function services(): HasMany
    {
        return $this->hasMany(
            RepairJobService::class,
        );
    }

    public function getPriorityLabelAttribute(): string
    {
        return str(
            $this->priority,
        )
            ->title()
            ->toString();
    }

    public function parts(): HasMany
    {
        return $this->hasMany(RepairJobPart::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(
            Invoice::class,
        );
    }
}