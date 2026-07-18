<?php

namespace App\Services;

use App\Models\BusinessSubscription;
use App\Models\InventoryItem;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BusinessSubscriptionService
{
    public function activeSubscription(
        int $businessId,
        bool $lockForUpdate = false,
    ): ?BusinessSubscription {
        $query = $this->activeSubscriptionQuery(
            $businessId,
        );

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query
            ->latest('starts_at')
            ->latest('id')
            ->first();
    }

    public function requireActiveSubscription(
        int $businessId,
        bool $lockForUpdate = false,
    ): BusinessSubscription {
        $subscription = $this->activeSubscription(
            $businessId,
            $lockForUpdate,
        );

        if ($subscription === null) {
            throw ValidationException::withMessages([
                'subscription' =>
                    'Your business does not have an active subscription.',
            ]);
        }

        return $subscription;
    }

    public function ensureStaffCapacity(
        int $businessId,
        int $additionalStaff = 1,
    ): BusinessSubscription {
        $this->ensurePositiveQuantity(
            $additionalStaff,
        );

        $subscription =
            $this->requireActiveSubscription(
                $businessId,
                true,
            );

        if ($subscription->max_staff === null) {
            return $subscription;
        }

        $usedStaff = User::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'user_type',
                'staff',
            )
            ->count();

        $limit =
            (int) $subscription->max_staff;

        if (
            $usedStaff + $additionalStaff >
            $limit
        ) {
            throw ValidationException::withMessages([
                'subscription' =>
                    "Your subscription allows a maximum of {$limit} staff members.",
            ]);
        }

        return $subscription;
    }

    public function ensureMonthlyRepairCapacity(
        int $businessId,
        int $additionalRepairs = 1,
    ): BusinessSubscription {
        $this->ensurePositiveQuantity(
            $additionalRepairs,
        );

        $subscription =
            $this->requireActiveSubscription(
                $businessId,
                true,
            );

        if (
            $subscription
                ->max_monthly_repairs === null
        ) {
            return $subscription;
        }

        $usedRepairs = RepairJob::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->whereBetween(
                'created_at',
                [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ],
            )
            ->count();

        $limit = (int) $subscription
            ->max_monthly_repairs;

        if (
            $usedRepairs + $additionalRepairs >
            $limit
        ) {
            throw ValidationException::withMessages([
                'subscription' =>
                    "Your subscription allows a maximum of {$limit} repair jobs per month.",
            ]);
        }

        return $subscription;
    }

    public function ensureInventoryItemCapacity(
        int $businessId,
        int $additionalItems = 1,
    ): BusinessSubscription {
        $this->ensurePositiveQuantity(
            $additionalItems,
        );

        $subscription =
            $this->requireActiveSubscription(
                $businessId,
                true,
            );

        if (
            $subscription
                ->max_inventory_items === null
        ) {
            return $subscription;
        }

        $usedItems = InventoryItem::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->count();

        $limit = (int) $subscription
            ->max_inventory_items;

        if (
            $usedItems + $additionalItems >
            $limit
        ) {
            throw ValidationException::withMessages([
                'subscription' =>
                    "Your subscription allows a maximum of {$limit} inventory items.",
            ]);
        }

        return $subscription;
    }

    public function ensureFeatureEnabled(
        int $businessId,
        string $feature,
        bool $lockForUpdate = false,
    ): BusinessSubscription {
        $feature = trim($feature);

        if ($feature === '') {
            throw new InvalidArgumentException(
                'The subscription feature key cannot be empty.',
            );
        }

        $subscription =
            $this->requireActiveSubscription(
                $businessId,
                $lockForUpdate,
            );

        if (
            !$this->featureIsEnabled(
                $subscription,
                $feature,
            )
        ) {
            throw ValidationException::withMessages([
                'subscription' =>
                    'This feature is not included in your current subscription plan.',
            ]);
        }

        return $subscription;
    }

    public function featureIsEnabled(
        BusinessSubscription $subscription,
        string $feature,
    ): bool {
        $features =
            $subscription->features ?? [];

        if (!array_key_exists($feature, $features)) {
            return false;
        }

        return filter_var(
            $features[$feature],
            FILTER_VALIDATE_BOOL,
        );
    }

    private function activeSubscriptionQuery(
        int $businessId,
    ): Builder {
        return BusinessSubscription::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'status',
                'active',
            )
            ->where(
                function (Builder $query): void {
                    $query
                        ->whereNull('starts_at')
                        ->orWhere(
                            'starts_at',
                            '<=',
                            now(),
                        );
                },
            )
            ->where(
                function (Builder $query): void {
                    $query
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>=',
                            now(),
                        );
                },
            );
    }

    private function ensurePositiveQuantity(
        int $quantity,
    ): void {
        if ($quantity < 1) {
            throw new InvalidArgumentException(
                'The additional quantity must be at least one.',
            );
        }
    }
}