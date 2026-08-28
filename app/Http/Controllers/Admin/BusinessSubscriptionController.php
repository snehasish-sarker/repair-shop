<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPlan;
use App\Services\ResponseService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Throwable;

class BusinessSubscriptionController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        $perPage = min(
            max((int) $request->input('per_page', 10), 5),
            100,
        );

        $subscriptions = BusinessSubscription::query()
            ->select([
                'id',
                'business_id',
                'subscription_plan_id',
                'plan_name',
                'price',
                'validity_days',
                'starts_at',
                'ends_at',
                'status',
                'created_at',
            ])
            ->with([
                'business:id,name',
                'subscriptionPlan:id,name',
            ])
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where('plan_name', 'like', "%{$search}%")
                                ->orWhereHas(
                                    'business',
                                    fn ($businessQuery) => $businessQuery
                                        ->where(
                                            'name',
                                            'like',
                                            "%{$search}%",
                                        ),
                                );
                        },
                    );
                },
            )
            ->when(
                in_array(
                    $status,
                    ['pending', 'active', 'expired', 'cancelled'],
                    true,
                ),
                fn ($query) => $query->where('status', $status),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Admin/BusinessSubscriptions/Index',
            [
                'subscriptions' => $this->responseService->pagination(
                    $subscriptions,
                    fn (BusinessSubscription $subscription): array => [
                        'id' => $subscription->id,
                        'business_id' => $subscription->business_id,
                        'business_name' => $subscription->business?->name,
                        'subscription_plan_id' =>
                            $subscription->subscription_plan_id,
                        'plan_name' => $subscription->plan_name,
                        'price' => $subscription->price,
                        'validity_days' => $subscription->validity_days,
                        'starts_at' => $subscription->starts_at?->format(
                            'd M Y, h:i A',
                        ),
                        'ends_at' => $subscription->ends_at?->format(
                            'd M Y, h:i A',
                        ),
                        'status' => $subscription->status,
                        'created_at' => $subscription->created_at?->format(
                            'd M Y, h:i A',
                        ),
                    ],
                ),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'per_page' => $perPage,
                ],
                'statusOptions' => $this->statusOptions(),
            ],
        );
    }

    public function create(): Response
    {
        return $this->responseService->render(
            'Admin/BusinessSubscriptions/Create',
            [
                'businesses' => Business::query()
                    ->select([
                        'id',
                        'name',
                    ])
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get(),
                'subscriptionPlans' => SubscriptionPlan::query()
                    ->select([
                        'id',
                        'name',
                        'price',
                        'validity_days',
                        'max_branches',
                        'max_staff',
                        'max_monthly_repairs',
                        'max_inventory_items',
                    ])
                    ->active()
                    ->ordered()
                    ->get(),
                'statusOptions' => $this->createStatusOptions(),
            ],
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists('businesses', 'id')->where(
                    fn ($query) => $query->where('status', 'active'),
                ),
            ],
            'subscription_plan_id' => [
                'required',
                'integer',
                Rule::exists('subscription_plans', 'id')->where(
                    fn ($query) => $query->where('status', 'active'),
                ),
            ],
            'starts_at' => [
                'nullable',
                'date',
                'required_if:status,active',
            ],
            'status' => [
                'required',
                Rule::in(['pending', 'active']),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if (
            $validated['status'] === 'active' &&
            $this->hasActiveSubscription(
                (int) $validated['business_id'],
            )
        ) {
            throw ValidationException::withMessages([
                'business_id' => 'This business already has an active subscription.',
            ]);
        }

        try {
            $plan = SubscriptionPlan::query()
                ->active()
                ->findOrFail($validated['subscription_plan_id']);

            $startsAt = isset($validated['starts_at'])
                ? Carbon::parse($validated['starts_at'])
                : null;

            BusinessSubscription::query()->create([
                'business_id' => $validated['business_id'],
                'subscription_plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'price' => $plan->price,
                'validity_days' => $plan->validity_days,
                'max_branches' => $plan->max_branches,
                'max_staff' => $plan->max_staff,
                'max_monthly_repairs' => $plan->max_monthly_repairs,
                'max_inventory_items' => $plan->max_inventory_items,
                'features' => $plan->features,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt?->copy()->addDays(
                    $plan->validity_days,
                ),
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            return $this->responseService->success(
                'Business subscription created successfully.',
                'admin.business-subscriptions.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the business subscription.',
            );
        }
    }

    public function edit(
        BusinessSubscription $businessSubscription,
    ): Response {
        return $this->responseService->render(
            'Admin/BusinessSubscriptions/Edit',
            [
                'subscription' => [
                    'id' => $businessSubscription->id,
                    'business_id' => $businessSubscription->business_id,
                    'subscription_plan_id' =>
                        $businessSubscription->subscription_plan_id,
                    'plan_name' => $businessSubscription->plan_name,
                    'price' => $businessSubscription->price,
                    'validity_days' =>
                        $businessSubscription->validity_days,
                    'starts_at' => $businessSubscription->starts_at?->format(
                        'Y-m-d\TH:i',
                    ),
                    'ends_at' => $businessSubscription->ends_at?->format(
                        'Y-m-d\TH:i',
                    ),
                    'status' => $businessSubscription->status,
                    'notes' => $businessSubscription->notes,
                ],
                'businesses' => Business::query()
                    ->select([
                        'id',
                        'name',
                    ])
                    ->where(
                        function ($query) use (
                            $businessSubscription,
                        ): void {
                            $query
                                ->where('status', 'active')
                                ->orWhere(
                                    'id',
                                    $businessSubscription->business_id,
                                );
                        },
                    )
                    ->orderBy('name')
                    ->get(),
                'subscriptionPlans' => SubscriptionPlan::query()
                    ->select([
                        'id',
                        'name',
                        'price',
                        'validity_days',
                        'max_branches',
                        'max_staff',
                        'max_monthly_repairs',
                        'max_inventory_items',
                    ])
                    ->where(
                        function ($query) use (
                            $businessSubscription,
                        ): void {
                            $query
                                ->where('status', 'active')
                                ->when(
                                    $businessSubscription
                                        ->subscription_plan_id,
                                    fn ($query) => $query->orWhere(
                                        'id',
                                        $businessSubscription
                                            ->subscription_plan_id,
                                    ),
                                );
                        },
                    )
                    ->ordered()
                    ->get(),
                'statusOptions' => $this->statusOptions(),
            ],
        );
    }

    public function update(
        Request $request,
        BusinessSubscription $businessSubscription,
    ): RedirectResponse {
        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists('businesses', 'id')->where(
                    fn ($query) => $query
                        ->where('status', 'active')
                        ->orWhere(
                            'id',
                            $businessSubscription->business_id,
                        ),
                ),
            ],
            'subscription_plan_id' => [
                'required',
                'integer',
                Rule::exists('subscription_plans', 'id')->where(
                    fn ($query) => $query
                        ->where('status', 'active')
                        ->orWhere(
                            'id',
                            $businessSubscription->subscription_plan_id,
                        ),
                ),
            ],
            'starts_at' => [
                'nullable',
                'date',
                'required_if:status,active',
            ],
            'status' => [
                'required',
                Rule::in([
                    'pending',
                    'active',
                    'expired',
                    'cancelled',
                ]),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if (
            $validated['status'] === 'active' &&
            $this->hasActiveSubscription(
                (int) $validated['business_id'],
                $businessSubscription->id,
            )
        ) {
            throw ValidationException::withMessages([
                'business_id' => 'This business already has an active subscription.',
            ]);
        }

        try {
            $planChanged = (int) $validated['subscription_plan_id'] !==
                (int) $businessSubscription->subscription_plan_id;

            $plan = SubscriptionPlan::query()->findOrFail(
                $validated['subscription_plan_id'],
            );

            $validityDays = $planChanged
                ? $plan->validity_days
                : $businessSubscription->validity_days;

            $startsAt = isset($validated['starts_at'])
                ? Carbon::parse($validated['starts_at'])
                : null;

            $data = [
                'business_id' => $validated['business_id'],
                'subscription_plan_id' =>
                    $validated['subscription_plan_id'],
                'starts_at' => $startsAt,
                'ends_at' => $startsAt?->copy()->addDays($validityDays),
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ];

            if ($planChanged) {
                $data = array_merge($data, [
                    'plan_name' => $plan->name,
                    'price' => $plan->price,
                    'validity_days' => $plan->validity_days,
                    'max_branches' => $plan->max_branches,
                    'max_staff' => $plan->max_staff,
                    'max_monthly_repairs' =>
                        $plan->max_monthly_repairs,
                    'max_inventory_items' =>
                        $plan->max_inventory_items,
                    'features' => $plan->features,
                ]);
            }

            $businessSubscription->update($data);

            return $this->responseService->success(
                'Business subscription updated successfully.',
                'admin.business-subscriptions.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the business subscription.',
            );
        }
    }

    public function destroy(
        BusinessSubscription $businessSubscription,
    ): RedirectResponse {
        try {
            $businessSubscription->delete();

            return $this->responseService->success(
                'Business subscription deleted successfully.',
                'admin.business-subscriptions.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the business subscription.',
            );
        }
    }

    private function hasActiveSubscription(
        int $businessId,
        ?int $ignoredSubscriptionId = null,
    ): bool {
        return BusinessSubscription::query()
            ->where('business_id', $businessId)
            ->where('status', 'active')
            ->where(
                fn ($query) => $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now()),
            )
            ->where(
                fn ($query) => $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now()),
            )
            ->when(
                $ignoredSubscriptionId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $ignoredSubscriptionId,
                ),
            )
            ->exists();
    }

    private function createStatusOptions(): array
    {
        return [
            [
                'label' => 'Pending',
                'value' => 'pending',
            ],
            [
                'label' => 'Active',
                'value' => 'active',
            ],
        ];
    }

    private function statusOptions(): array
    {
        return [
            [
                'label' => 'Pending',
                'value' => 'pending',
            ],
            [
                'label' => 'Active',
                'value' => 'active',
            ],
            [
                'label' => 'Expired',
                'value' => 'expired',
            ],
            [
                'label' => 'Cancelled',
                'value' => 'cancelled',
            ],
        ];
    }
}