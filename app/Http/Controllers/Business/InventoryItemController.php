<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\User;
use App\Services\BusinessSubscriptionService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InventoryItemController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly BusinessSubscriptionService $businessSubscriptionService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'inventory.view');

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in(
                    InventoryItem::STATUSES,
                ),
            ],

            'category' => [
                'nullable',
                'string',
                'max:150',
            ],

            'stock' => [
                'nullable',
                Rule::in([
                    'in_stock',
                    'low_stock',
                    'out_of_stock',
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
            (string) ($validated['search'] ?? ''),
        );

        $status = $validated['status'] ?? null;

        $category = isset(
            $validated['category'],
        )
            ? trim($validated['category'])
            : null;

        $stock = $validated['stock'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $inventoryItems = InventoryItem::query()
            ->where('business_id', $user->business_id)
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use (
                            $search,
                        ): void {
                            $query
                                ->where(
                                    'name',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'sku',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'barcode',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'category',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'brand',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'description',
                                    'like',
                                    "%{$search}%",
                                );
                        },
                    );
                },
            )
            ->when(
                $status !== null,
                fn ($query) => $query->where(
                    'status',
                    $status,
                ),
            )
            ->when(
                $category !== null &&
                $category !== '',
                fn ($query) => $query->where(
                    'category',
                    $category,
                ),
            )
            ->when(
                $stock === 'in_stock',
                fn ($query) => $query->where(
                    'quantity',
                    '>',
                    0,
                ),
            )
            ->when(
                $stock === 'low_stock',
                fn ($query) => $query
                    ->where(
                        'reorder_level',
                        '>',
                        0,
                    )
                    ->whereColumn(
                        'quantity',
                        '<=',
                        'reorder_level',
                    ),
            )
            ->when(
                $stock === 'out_of_stock',
                fn ($query) => $query->where(
                    'quantity',
                    '<=',
                    0,
                ),
            )
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $baseQuery = InventoryItem::query()
            ->where('business_id', $user->business_id);

        return $this->responseService->render(
            'Business/Inventory/Index',
            [
                'inventoryItems' => $this
                    ->responseService
                    ->pagination(
                        $inventoryItems,
                        fn (
                            InventoryItem $item,
                        ): array => [
                            'id' => $item->id,
                            'name' => $item->name,
                            'sku' => $item->sku,
                            'barcode' => $item->barcode,
                            'category' => $item->category,
                            'brand' => $item->brand,
                            'unit' => $item->unit,
                            'description' =>
                                $item->description,

                            'cost_price' =>
                                $item->cost_price,

                            'selling_price' =>
                                $item->selling_price,

                            'quantity' =>
                                $item->quantity,

                            'reorder_level' =>
                                $item->reorder_level,

                            'status' => $item->status,

                            'is_low_stock' =>
                                $item->is_low_stock,

                            'is_out_of_stock' =>
                                $item->is_out_of_stock,

                            'stock_value' =>
                                $item->stock_value,

                            'potential_revenue' =>
                                $item->potential_revenue,

                            'created_at' =>
                                $item->created_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),
                        ],
                    ),

                'categories' =>
                    $this->categoryOptions($user),

                'statuses' =>
                    $this->statusOptions(),

                'stockOptions' => [
                    [
                        'label' => 'In Stock',
                        'value' => 'in_stock',
                    ],
                    [
                        'label' => 'Low Stock',
                        'value' => 'low_stock',
                    ],
                    [
                        'label' => 'Out of Stock',
                        'value' => 'out_of_stock',
                    ],
                ],

                'summary' => [
                    'total_items' =>
                        (clone $baseQuery)->count(),

                    'active_items' =>
                        (clone $baseQuery)
                            ->where(
                                'status',
                                'active',
                            )
                            ->count(),

                    'low_stock_items' =>
                        (clone $baseQuery)
                            ->where(
                                'reorder_level',
                                '>',
                                0,
                            )
                            ->whereColumn(
                                'quantity',
                                '<=',
                                'reorder_level',
                            )
                            ->count(),

                    'out_of_stock_items' =>
                        (clone $baseQuery)
                            ->where(
                                'quantity',
                                '<=',
                                0,
                            )
                            ->count(),

                    'stock_value' => number_format(
                        (float) (
                            (clone $baseQuery)->sum(
                                DB::raw(
                                    'quantity * cost_price',
                                ),
                            )
                        ),
                        2,
                        '.',
                        '',
                    ),
                ],

                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'category' => $category,
                    'stock' => $stock,
                    'per_page' => $perPage,
                ],
            ],
        );
    }

    public function create(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'inventory.create');

        return $this->responseService->render(
            'Business/Inventory/Create',
            [
                'categories' =>
                    $this->categoryOptions($user),

                'statuses' =>
                    $this->statusOptions(),
            ],
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'inventory.create');
        $this->normalizeInput($request);

        $validated = $request->validate($this->rules($user, null, true));

        try {
            DB::transaction(function () use ($validated, $user): void {
                $this->businessSubscriptionService->ensureInventoryItemCapacity(
                    (int) $user->business_id,
                );

                $item = InventoryItem::query()->create([
                    'business_id' => $user->business_id,
                    ...$validated,
                ]);

                $openingQuantity = round((float) $item->quantity, 2);

                if ($openingQuantity <= 0) {
                    return;
                }

                $unitCost = round((float) $item->cost_price, 2);

                InventoryMovement::query()->create([
                    'business_id' => $user->business_id,
                    'inventory_item_id' => $item->id,
                    'created_by' => $user->id,
                    'movement_type' => InventoryMovement::TYPE_OPENING_STOCK,
                    'quantity_change' => $openingQuantity,
                    'quantity_before' => 0,
                    'quantity_after' => $openingQuantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($openingQuantity * $unitCost, 2),
                    'reason' => 'Opening stock',
                    'occurred_at' => $item->created_at ?? now(),
                ]);
            }, 3);

            return $this->responseService->success(
                'Inventory item created successfully.',
                'business.inventory.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the inventory item.',
            );
        }
    }

    public function edit(Request $request, int $inventoryItem): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'inventory.update');

        $item = $this->tenantInventoryItem(
            $user,
            $inventoryItem,
        );

        return $this->responseService->render(
            'Business/Inventory/Edit',
            [
                'inventoryItem' => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'barcode' => $item->barcode,
                    'category' => $item->category,
                    'brand' => $item->brand,
                    'unit' => $item->unit,
                    'description' =>
                        $item->description,

                    'cost_price' =>
                        $item->cost_price,

                    'selling_price' =>
                        $item->selling_price,

                    'quantity' =>
                        $item->quantity,

                    'reorder_level' =>
                        $item->reorder_level,

                    'status' => $item->status,
                ],

                'categories' =>
                    $this->categoryOptions($user),

                'statuses' =>
                    $this->statusOptions(),
            ],
        );
    }

    public function update(
        Request $request,
        int $inventoryItem,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'inventory.update');

        $item = $this->tenantInventoryItem(
            $user,
            $inventoryItem,
        );

        $this->normalizeInput(
            $request,
            false,
        );

        $validated = $request->validate(
            $this->rules(
                $user,
                $item->id,
                false,
            ),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $item,
                ): void {
                    $item->update($validated);
                },
            );

            return $this->responseService->success(
                'Inventory item updated successfully.',
                'business.inventory.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the inventory item.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $inventoryItem,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'inventory.delete');

        $item = $this->tenantInventoryItem(
            $user,
            $inventoryItem,
        );

        try {
            DB::transaction(
                function () use ($item): void {
                    $item->delete();
                },
            );

            return $this->responseService->success(
                'Inventory item deleted successfully.',
                'business.inventory.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the inventory item.',
            );
        }
    }

    private function businessUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null ||
            $user->business_id === null,
            403,
        );

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId(
                $user->business_id,
            );

        return $user;
    }

    private function ensureCan(User $user, string $permission): void
    {
        abort_unless(
            $user->isOwner() ||
            $user->can($permission),
            403,
        );
    }

    private function tenantInventoryItem(
        User $user,
        int $inventoryItemId,
    ): InventoryItem {
        return InventoryItem::query()
            ->whereKey($inventoryItemId)
            ->where('business_id', $user->business_id)
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(
        User $user,
        ?int $inventoryItemId = null,
        bool $includeQuantity = true,
    ): array {
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:100',

                Rule::unique(
                    'inventory_items',
                    'sku',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($inventoryItemId),
            ],

            'barcode' => [
                'nullable',
                'string',
                'max:100',

                Rule::unique(
                    'inventory_items',
                    'barcode',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($inventoryItemId),
            ],

            'category' => [
                'nullable',
                'string',
                'max:150',
            ],

            'brand' => [
                'nullable',
                'string',
                'max:150',
            ],

            'unit' => [
                'required',
                'string',
                'max:50',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'cost_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'selling_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'reorder_level' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'status' => [
                'required',
                Rule::in(
                    InventoryItem::STATUSES,
                ),
            ],
        ];

        if ($includeQuantity) {
            $rules['quantity'] = [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ];
        }

        return $rules;
    }

    private function normalizeInput(
        Request $request,
        bool $includeQuantity = true,
    ): void {
        $normalized = [
            'name' => trim(
                (string) $request->input('name'),
            ),

            'sku' => $this->nullableUppercase(
                $request->input('sku'),
            ),

            'barcode' => $this->nullableTrimmed(
                $request->input('barcode'),
            ),

            'category' => $this->nullableTrimmed(
                $request->input('category'),
            ),

            'brand' => $this->nullableTrimmed(
                $request->input('brand'),
            ),

            'unit' => trim(
                (string) (
                    $request->input('unit') ??
                    'piece'
                ),
            ),

            'description' =>
                $this->nullableTrimmed(
                    $request->input(
                        'description',
                    ),
                ),

            'cost_price' => filled(
                $request->input('cost_price'),
            )
                ? $request->input('cost_price')
                : 0,

            'selling_price' => filled(
                $request->input('selling_price'),
            )
                ? $request->input('selling_price')
                : 0,

            'reorder_level' => filled(
                $request->input('reorder_level'),
            )
                ? $request->input('reorder_level')
                : 0,
        ];

        if ($includeQuantity) {
            $normalized['quantity'] = filled(
                $request->input('quantity'),
            )
                ? $request->input('quantity')
                : 0;
        }

        $request->merge($normalized);
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        return trim(
            (string) $value,
        );
    }

    private function nullableUppercase(mixed $value): ?string
    {
        $trimmed = $this->nullableTrimmed($value);

        return $trimmed === null
            ? null
            : mb_strtoupper($trimmed);
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(User $user): array
    {
        return InventoryItem::query()
            ->where('business_id', $user->business_id)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function statusOptions(): array
    {
        return collect(
            InventoryItem::STATUSES,
        )
            ->map(
                fn (string $status): array => [
                    'label' => str($status)
                        ->title()
                        ->toString(),

                    'value' => $status,
                ],
            )
            ->all();
    }
}