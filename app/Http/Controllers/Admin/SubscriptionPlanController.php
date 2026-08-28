<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionPlan;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Throwable;

class SubscriptionPlanController extends Controller
{
    private const FEATURES = [
        'inventory' => 'Inventory Management',
        'suppliers' => 'Supplier Management',
        'purchases' => 'Purchase Management',
        'warranties' => 'Warranty Tracking',
        'advanced_reports' => 'Advanced Reports',
        'sms_notifications' => 'SMS Notifications',
        'custom_branding' => 'Custom Branding',
        'data_export' => 'Data Export',
        'api_access' => 'API Access',
        'priority_support' => 'Priority Support',
    ];

    public function __construct(
        private readonly ResponseService $responseService
    ) {
    }

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'status' => [
                'nullable',
                Rule::in([
                    SubscriptionPlan::STATUS_ACTIVE,
                    SubscriptionPlan::STATUS_INACTIVE,
                ]),
            ],
            'per_page' => [
                'nullable',
                'integer',
                Rule::in([
                    10,
                    25,
                    50,
                    100,
                ]),
            ],
        ]);

        $search = trim(
            (string) ($validated['search'] ?? '')
        );

        $status = $validated['status'] ?? '';

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $subscriptionPlans = SubscriptionPlan::query()
            ->when(
                $search,
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'slug',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'description',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
                }
            )
            ->when(
                $status,
                fn ($query) => $query->where(
                    'status',
                    $status
                )
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Admin/SubscriptionPlans/Index',
            [
                'subscriptionPlans' => $this
                    ->responseService
                    ->pagination(
                        $subscriptionPlans,
                        fn (
                            SubscriptionPlan $subscriptionPlan
                        ): array => [
                            'id' => $subscriptionPlan->id,
                            'name' => $subscriptionPlan->name,
                            'slug' => $subscriptionPlan->slug,
                            'price' => (float) $subscriptionPlan->price,
                            'validity_days' => $subscriptionPlan
                                ->validity_days,
                            'max_branches' => $subscriptionPlan
                                ->max_branches,
                            'max_staff' => $subscriptionPlan
                                ->max_staff,
                            'max_monthly_repairs' => $subscriptionPlan
                                ->max_monthly_repairs,
                            'max_inventory_items' => $subscriptionPlan
                                ->max_inventory_items,
                            'status' => $subscriptionPlan->status,
                            'sort_order' => $subscriptionPlan
                                ->sort_order,
                            'created_at' => $subscriptionPlan
                                ->created_at
                                ?->format(
                                    'd M Y, h:i A'
                                ),
                        ]
                    ),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'per_page' => $perPage,
                ],
            ]
        );
    }

    public function create(): Response
    {
        return $this->responseService->render(
            'Admin/SubscriptionPlans/Create',
            [
                'statuses' => $this->statuses(),
                'featureOptions' => $this->featureOptions(),
            ]
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeSlug($request);

        $validated = $request->validate(
            $this->rules()
        );

        try {
            SubscriptionPlan::query()->create([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated[
                    'description'
                ] ?? null,
                'price' => $validated['price'],
                'validity_days' => $validated[
                    'validity_days'
                ],
                'max_branches' => $validated[
                    'max_branches'
                ] ?? null,
                'max_staff' => $validated[
                    'max_staff'
                ] ?? null,
                'max_monthly_repairs' => $validated[
                    'max_monthly_repairs'
                ] ?? null,
                'max_inventory_items' => $validated[
                    'max_inventory_items'
                ] ?? null,
                'features' => $this->normalizeFeatures(
                    $validated['features'] ?? []
                ),
                'status' => $validated['status'],
                'sort_order' => $validated[
                    'sort_order'
                ],
            ]);

            return $this->responseService->success(
                'Subscription plan created successfully.',
                'admin.subscription-plans.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the subscription plan.'
            );
        }
    }

    public function edit(
        SubscriptionPlan $subscriptionPlan
    ): Response {
        return $this->responseService->render(
            'Admin/SubscriptionPlans/Edit',
            [
                'subscriptionPlan' => [
                    'id' => $subscriptionPlan->id,
                    'name' => $subscriptionPlan->name,
                    'slug' => $subscriptionPlan->slug,
                    'description' => $subscriptionPlan
                        ->description,
                    'price' => (float) $subscriptionPlan
                        ->price,
                    'validity_days' => $subscriptionPlan
                        ->validity_days,
                    'max_branches' => $subscriptionPlan
                        ->max_branches,
                    'max_staff' => $subscriptionPlan
                        ->max_staff,
                    'max_monthly_repairs' => $subscriptionPlan
                        ->max_monthly_repairs,
                    'max_inventory_items' => $subscriptionPlan
                        ->max_inventory_items,
                    'features' => $this->normalizeFeatures(
                        $subscriptionPlan->features ?? []
                    ),
                    'status' => $subscriptionPlan->status,
                    'sort_order' => $subscriptionPlan
                        ->sort_order,
                ],
                'statuses' => $this->statuses(),
                'featureOptions' => $this->featureOptions(),
            ]
        );
    }

    public function update(
        Request $request,
        SubscriptionPlan $subscriptionPlan
    ): RedirectResponse {
        $this->normalizeSlug($request);

        $validated = $request->validate(
            $this->rules($subscriptionPlan)
        );

        try {
            $subscriptionPlan->update([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated[
                    'description'
                ] ?? null,
                'price' => $validated['price'],
                'validity_days' => $validated[
                    'validity_days'
                ],
                'max_branches' => $validated[
                    'max_branches'
                ] ?? null,
                'max_staff' => $validated[
                    'max_staff'
                ] ?? null,
                'max_monthly_repairs' => $validated[
                    'max_monthly_repairs'
                ] ?? null,
                'max_inventory_items' => $validated[
                    'max_inventory_items'
                ] ?? null,
                'features' => $this->normalizeFeatures(
                    $validated['features'] ?? []
                ),
                'status' => $validated['status'],
                'sort_order' => $validated[
                    'sort_order'
                ],
            ]);

            return $this->responseService->success(
                'Subscription plan updated successfully.',
                'admin.subscription-plans.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the subscription plan.'
            );
        }
    }

    public function destroy(
        SubscriptionPlan $subscriptionPlan
    ): RedirectResponse {
        $isInUse = BusinessSubscription::query()
            ->where('subscription_plan_id', $subscriptionPlan->id)
            ->exists();

        if ($isInUse) {
            return $this->responseService->fail(
                'This subscription plan is assigned to a business and cannot be deleted.'
            );
        }

        try {
            $subscriptionPlan->delete();

            return $this->responseService->success(
                'Subscription plan deleted successfully.',
                'admin.subscription-plans.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the subscription plan.'
            );
        }
    }

    private function rules(
        ?SubscriptionPlan $subscriptionPlan = null
    ): array {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique(
                    'subscription_plans',
                    'slug'
                )->ignore($subscriptionPlan?->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],
            'validity_days' => [
                'required',
                'integer',
                'min:1',
                'max:3650',
            ],
            'max_branches' => [
                'nullable',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'max_staff' => [
                'nullable',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'max_monthly_repairs' => [
                'nullable',
                'integer',
                'min:1',
                'max:100000000',
            ],
            'max_inventory_items' => [
                'nullable',
                'integer',
                'min:1',
                'max:100000000',
            ],
            'features' => [
                'nullable',
                'array:'.implode(
                    ',',
                    array_keys(self::FEATURES)
                ),
            ],
            ...$this->featureRules(),
            'status' => [
                'required',
                Rule::in([
                    SubscriptionPlan::STATUS_ACTIVE,
                    SubscriptionPlan::STATUS_INACTIVE,
                ]),
            ],
            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
            ],
        ];
    }

    private function featureRules(): array
    {
        $rules = [];

        foreach (array_keys(self::FEATURES) as $feature) {
            $rules["features.{$feature}"] = [
                'nullable',
                'boolean',
            ];
        }

        return $rules;
    }

    private function normalizeSlug(
        Request $request
    ): void {
        $name = trim(
            (string) $request->input('name')
        );

        $slug = trim(
            (string) $request->input('slug')
        );

        $request->merge([
            'name' => $name,
            'slug' => Str::slug(
                $slug !== '' ? $slug : $name
            ),
        ]);
    }

    private function normalizeFeatures(
        array $features
    ): array {
        $normalized = [];

        foreach (array_keys(self::FEATURES) as $feature) {
            $normalized[$feature] = (bool) (
                $features[$feature] ?? false
            );
        }

        return $normalized;
    }

    private function featureOptions(): array
    {
        $options = [];

        foreach (self::FEATURES as $key => $label) {
            $options[] = [
                'key' => $key,
                'label' => $label,
            ];
        }

        return $options;
    }

    private function statuses(): array
    {
        return [
            [
                'label' => 'Active',
                'value' => SubscriptionPlan::STATUS_ACTIVE,
            ],
            [
                'label' => 'Inactive',
                'value' => SubscriptionPlan::STATUS_INACTIVE,
            ],
        ];
    }
}