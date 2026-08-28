<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Services\ResponseService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController extends Controller
{
    private const SUBSCRIPTION_STATUSES = [
        'pending',
        'active',
        'expired',
        'cancelled',
    ];

    private const EXPIRING_SOON_DAYS = 14;

    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
        $admin = $this->adminUser($request);

        $now = now();
        $expiringSoonBy = $now->copy()->addDays(self::EXPIRING_SOON_DAYS);

        return $this->responseService->render(
            'Admin/Dashboard',
            [
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                ],

                'overview' => [
                    'total_businesses_count' =>
                        Business::query()->count(),

                    'active_businesses_count' =>
                        Business::query()
                            ->where('status', 'active')
                            ->count(),

                    'total_admins_count' =>
                        Admin::query()->count(),

                    'active_subscriptions_count' =>
                        $this->activeSubscriptionsQuery($now)->count(),

                    'pending_subscriptions_count' =>
                        BusinessSubscription::query()
                            ->where('status', 'pending')
                            ->count(),

                    'expiring_soon_count' =>
                        $this->activeSubscriptionsQuery($now)
                            ->whereNotNull('ends_at')
                            ->where('ends_at', '<=', $expiringSoonBy)
                            ->count(),
                ],

                'estimatedMonthlyRevenue' =>
                    $this->formatMoney(
                        $this->estimatedMonthlyRevenue($now),
                    ),

                'subscriptionStatuses' =>
                    $this->subscriptionStatuses(),

                'monthlyBusinessSignups' =>
                    $this->monthlyBusinessSignups(),

                'recentBusinesses' =>
                    Business::query()
                        ->latest('id')
                        ->limit(5)
                        ->get([
                            'id',
                            'name',
                            'slug',
                            'email',
                            'status',
                            'created_at',
                        ])
                        ->map(
                            fn (Business $business): array => [
                                'id' => $business->id,
                                'name' => $business->name,
                                'slug' => $business->slug,
                                'email' => $business->email,
                                'status' => $business->status,
                                'created_at' => $business->created_at
                                    ?->format('d M Y, h:i A'),
                            ],
                        )
                        ->values()
                        ->all(),

                'expiringSubscriptions' =>
                    $this->activeSubscriptionsQuery($now)
                        ->whereNotNull('ends_at')
                        ->with('business:id,name')
                        ->orderBy('ends_at')
                        ->limit(5)
                        ->get([
                            'id',
                            'business_id',
                            'plan_name',
                            'ends_at',
                        ])
                        ->map(
                            fn (BusinessSubscription $subscription): array => [
                                'id' => $subscription->id,
                                'business_id' => $subscription->business_id,
                                'business_name' =>
                                    $subscription->business?->name,
                                'plan_name' => $subscription->plan_name,
                                'ends_at' => $subscription->ends_at
                                    ?->format('d M Y, h:i A'),
                                'days_remaining' => max(
                                    0,
                                    $now->copy()->startOfDay()->diffInDays(
                                        $subscription->ends_at
                                            ->copy()
                                            ->startOfDay(),
                                        false,
                                    ),
                                ),
                            ],
                        )
                        ->values()
                        ->all(),

                'planDistribution' =>
                    $this->planDistribution($now),
            ],
        );
    }

    private function adminUser(Request $request): Admin
    {
        /** @var Admin|null $admin */
        $admin = $request->user('admin');

        abort_if($admin === null, 403);

        return $admin;
    }

    private function activeSubscriptionsQuery(CarbonInterface $now): Builder
    {
        return BusinessSubscription::query()
            ->where('status', 'active')
            ->where(
                fn ($query) => $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now),
            )
            ->where(
                fn ($query) => $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now),
            );
    }

    private function estimatedMonthlyRevenue(CarbonInterface $now): float
    {
        return (float) $this->activeSubscriptionsQuery($now)
            ->get(['price', 'validity_days'])
            ->sum(function (BusinessSubscription $subscription): float {
                if ($subscription->validity_days <= 0) {
                    return 0.0;
                }

                return ((float) $subscription->price / $subscription->validity_days) * 30;
            });
    }

    /**
     * @return array<int, array{status: string, label: string, count: int}>
     */
    private function subscriptionStatuses(): array
    {
        $counts = BusinessSubscription::query()
            ->select(['status'])
            ->selectRaw('COUNT(*) as status_count')
            ->groupBy('status')
            ->pluck('status_count', 'status');

        return collect(self::SUBSCRIPTION_STATUSES)
            ->map(
                fn (string $status): array => [
                    'status' => $status,
                    'label' => $this->label($status),
                    'count' => (int) ($counts[$status] ?? 0),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{month: string, label: string, count: int}>
     */
    private function monthlyBusinessSignups(): array
    {
        $trend = [];

        $currentMonth = now()->startOfMonth();

        for ($monthsAgo = 5; $monthsAgo >= 0; $monthsAgo--) {
            $month = $currentMonth->copy()->subMonthsNoOverflow($monthsAgo);

            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $count = Business::query()
                ->whereBetween('created_at', [$start, $end])
                ->count();

            $trend[] = [
                'month' => $month->format('Y-m'),
                'label' => $month->format('M Y'),
                'count' => $count,
            ];
        }

        return $trend;
    }

    /**
     * @return array<int, array{plan_name: string, count: int}>
     */
    private function planDistribution(CarbonInterface $now): array
    {
        return $this->activeSubscriptionsQuery($now)
            ->select(['plan_name'])
            ->selectRaw('COUNT(*) as plan_count')
            ->groupBy('plan_name')
            ->orderByDesc('plan_count')
            ->limit(6)
            ->get()
            ->map(
                fn ($row): array => [
                    'plan_name' => $row->plan_name,
                    'count' => (int) $row->plan_count,
                ],
            )
            ->values()
            ->all();
    }

    private function formatMoney(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function label(string $value): string
    {
        return str($value)
            ->replace('_', ' ')
            ->title()
            ->toString();
    }
}
