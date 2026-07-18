<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryPurchaseService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InventoryPurchaseController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly InventoryPurchaseService $inventoryPurchaseService,
    ) {
    }

    public function index(
        Request $request,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'purchases.view',
        );

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in(
                    InventoryPurchase::STATUSES,
                ),
            ],

            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists(
                    'suppliers',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $user->business_id,
                    ),
                ),
            ],

            'date_from' => [
                'nullable',
                'date',
            ],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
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

        $supplierId = isset(
            $validated['supplier_id'],
        )
            ? (int) $validated['supplier_id']
            : null;

        $dateFrom =
            $validated['date_from'] ?? null;

        $dateTo =
            $validated['date_to'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $purchases = InventoryPurchase::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->with([
                'creator:id,name',
                'receiver:id,name',
            ])
            ->withCount('items')
            ->withSum(
                'items as ordered_quantity',
                'quantity',
            )
            ->withSum(
                'items as received_quantity',
                'received_quantity',
            )
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use (
                            $search,
                        ): void {
                            $query
                                ->where(
                                    'purchase_number',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'invoice_number',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'supplier_name',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'supplier_contact_person',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'supplier_phone',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'supplier_email',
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
                $supplierId !== null,
                fn ($query) => $query->where(
                    'supplier_id',
                    $supplierId,
                ),
            )
            ->when(
                $dateFrom !== null,
                fn ($query) => $query->whereDate(
                    'purchase_date',
                    '>=',
                    $dateFrom,
                ),
            )
            ->when(
                $dateTo !== null,
                fn ($query) => $query->whereDate(
                    'purchase_date',
                    '<=',
                    $dateTo,
                ),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/InventoryPurchases/Index',
            [
                'purchases' => $this
                    ->responseService
                    ->pagination(
                        $purchases,
                        fn (
                            InventoryPurchase $purchase,
                        ): array => [
                            'id' => $purchase->id,

                            'purchase_number' =>
                                $purchase->purchase_number,

                            'invoice_number' =>
                                $purchase->invoice_number,

                            'supplier_id' =>
                                $purchase->supplier_id,

                            'supplier_name' =>
                                $purchase->supplier_name,

                            'status' =>
                                $purchase->status,

                            'status_label' =>
                                $purchase->status_label,

                            'purchase_date' =>
                                $purchase
                                    ->purchase_date
                                    ?->format('d M Y'),

                            'expected_delivery_date' =>
                                $purchase
                                    ->expected_delivery_date
                                    ?->format('d M Y'),

                            'subtotal' =>
                                $purchase->subtotal,

                            'discount' =>
                                $purchase->discount,

                            'tax' =>
                                $purchase->tax,

                            'shipping_cost' =>
                                $purchase->shipping_cost,

                            'total' =>
                                $purchase->total,

                            'items_count' =>
                                (int) $purchase->items_count,

                            'ordered_quantity' =>
                                number_format(
                                    (float) (
                                        $purchase
                                            ->ordered_quantity
                                        ?? 0
                                    ),
                                    3,
                                    '.',
                                    '',
                                ),

                            'received_quantity' =>
                                number_format(
                                    (float) (
                                        $purchase
                                            ->received_quantity
                                        ?? 0
                                    ),
                                    3,
                                    '.',
                                    '',
                                ),

                            'created_by' =>
                                $purchase->creator
                                    ? [
                                        'id' =>
                                            $purchase
                                                ->creator
                                                ->id,

                                        'name' =>
                                            $purchase
                                                ->creator
                                                ->name,
                                    ]
                                    : null,

                            'received_by' =>
                                $purchase->receiver
                                    ? [
                                        'id' =>
                                            $purchase
                                                ->receiver
                                                ->id,

                                        'name' =>
                                            $purchase
                                                ->receiver
                                                ->name,
                                    ]
                                    : null,

                            'received_at' =>
                                $purchase
                                    ->received_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),

                            'created_at' =>
                                $purchase
                                    ->created_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),

                            'is_editable' =>
                                $purchase->is_editable,

                            'is_receivable' =>
                                $purchase->is_receivable,

                            'is_cancellable' =>
                                $purchase->is_cancellable,
                        ],
                    ),

                'suppliers' =>
                    $this->supplierOptions($user),

                'statuses' =>
                    $this->statusOptions(),

                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'supplier_id' => $supplierId,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'per_page' => $perPage,
                ],
            ],
        );
    }

    public function create(
        Request $request,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'purchases.create',
        );

        return $this->responseService->render(
            'Business/InventoryPurchases/Create',
            [
                'suppliers' =>
                    $this->supplierOptions($user),
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'purchases.create',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->storeRules($user),
        );

        try {
            $purchase = DB::transaction(
                function () use (
                    $validated,
                    $user,
                ): InventoryPurchase {
                    $supplier = Supplier::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->whereKey(
                            $validated['supplier_id'],
                        )
                        ->where(
                            'status',
                            Supplier::STATUS_ACTIVE,
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    $tax = $this->moneyToCents(
                        $validated['tax'] ?? 0,
                    );

                    $shippingCost =
                        $this->moneyToCents(
                            $validated[
                                'shipping_cost'
                            ] ?? 0,
                        );

                    return InventoryPurchase::query()
                        ->create([
                            'business_id' =>
                                $user->business_id,

                            'supplier_id' =>
                                $supplier->id,

                            'created_by' =>
                                $user->id,

                            'received_by' =>
                                null,

                            'purchase_number' =>
                                $this
                                    ->generatePurchaseNumber(
                                        (int) $user
                                            ->business_id,
                                    ),

                            'invoice_number' =>
                                $validated[
                                    'invoice_number'
                                ] ?? null,

                            'supplier_name' =>
                                $supplier->name,

                            'supplier_contact_person' =>
                                $supplier
                                    ->contact_person,

                            'supplier_phone' =>
                                $supplier->phone,

                            'supplier_email' =>
                                $supplier->email,

                            /*
                             * New purchases start as drafts.
                             * They may be ordered after items
                             * have been added.
                             */
                            'status' =>
                                InventoryPurchase::
                                    STATUS_DRAFT,

                            'purchase_date' =>
                                $validated[
                                    'purchase_date'
                                ],

                            'expected_delivery_date' =>
                                $validated[
                                    'expected_delivery_date'
                                ] ?? null,

                            'received_at' =>
                                null,

                            'cancelled_at' =>
                                null,

                            'subtotal' =>
                                '0.00',

                            'discount' =>
                                '0.00',

                            'tax' =>
                                $this->formatMoney(
                                    $tax,
                                ),

                            'shipping_cost' =>
                                $this->formatMoney(
                                    $shippingCost,
                                ),

                            'total' =>
                                $this->formatMoney(
                                    $tax +
                                    $shippingCost,
                                ),

                            'notes' =>
                                $validated['notes']
                                ?? null,
                        ]);
                },
                3,
            );

            return $this->responseService->success(
                'Purchase created successfully. Add the purchase items next.',
                'business.inventory-purchases.edit',
                [
                    'inventoryPurchase' =>
                        $purchase->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the purchase.',
            );
        }
    }

    public function edit(
        Request $request,
        int $inventoryPurchase,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'purchases.update',
        );

        $purchase = $this->tenantPurchase(
            $user,
            $inventoryPurchase,
        );

        $purchaseItems =
            InventoryPurchaseItem::query()
                ->where(
                    'business_id',
                    $user->business_id,
                )
                ->where(
                    'inventory_purchase_id',
                    $purchase->id,
                )
                ->with([
                    'inventoryItem' => function (
                        $query
                    ) use ($user): void {
                        $query
                            ->where(
                                'business_id',
                                $user->business_id,
                            )
                            ->select([
                                'id',
                                'business_id',
                                'name',
                                'quantity',
                                'unit',
                                'status',
                            ]);
                    },
                ])
                ->orderBy('id')
                ->get();

        return $this->responseService->render(
            'Business/InventoryPurchases/Edit',
            [
                'purchase' => [
                    'id' => $purchase->id,

                    'supplier_id' =>
                        $purchase->supplier_id,

                    'purchase_number' =>
                        $purchase->purchase_number,

                    'invoice_number' =>
                        $purchase->invoice_number,

                    'supplier_name' =>
                        $purchase->supplier_name,

                    'status' =>
                        $purchase->status,

                    'status_label' =>
                        $purchase->status_label,

                    'purchase_date' =>
                        $purchase
                            ->purchase_date
                            ?->format('Y-m-d'),

                    'expected_delivery_date' =>
                        $purchase
                            ->expected_delivery_date
                            ?->format('Y-m-d'),

                    'discount' =>
                        $purchase->discount,

                    'tax' =>
                        $purchase->tax,

                    'shipping_cost' =>
                        $purchase->shipping_cost,

                    'notes' =>
                        $purchase->notes,

                    'received_at' =>
                        $purchase
                            ->received_at
                            ?->format(
                                'd M Y, h:i A',
                            ),

                    'cancelled_at' =>
                        $purchase
                            ->cancelled_at
                            ?->format(
                                'd M Y, h:i A',
                            ),

                    'is_editable' =>
                        $purchase->is_editable,

                    'is_receivable' =>
                        $purchase->is_receivable,

                    'is_cancellable' =>
                        $purchase->is_cancellable,
                ],

                'suppliers' =>
                    $this->supplierOptions(
                        $user,
                        $purchase,
                    ),

                'statuses' =>
                    $this->editableStatusOptions(),

                'inventoryItems' =>
                    $this->inventoryItemOptions($user),

                'purchaseItems' =>
                    $purchaseItems
                        ->map(
                            fn (
                                InventoryPurchaseItem $item,
                            ): array => [
                                'id' => $item->id,

                                'inventory_item_id' =>
                                    $item
                                        ->inventory_item_id,

                                'item_name' =>
                                    $item->item_name,

                                'item_sku' =>
                                    $item->item_sku,

                                'item_barcode' =>
                                    $item->item_barcode,

                                'item_category' =>
                                    $item->item_category,

                                'item_brand' =>
                                    $item->item_brand,

                                'item_unit' =>
                                    $item->item_unit,

                                'item_description' =>
                                    $item
                                        ->item_description,

                                'quantity' =>
                                    $item->quantity,

                                'received_quantity' =>
                                    $item
                                        ->received_quantity,

                                'remaining_quantity' =>
                                    $item
                                        ->remaining_quantity,

                                'unit_cost' =>
                                    $item->unit_cost,

                                'discount' =>
                                    $item->discount,

                                'subtotal' =>
                                    $item->subtotal,

                                'total' =>
                                    $item->total,

                                'notes' =>
                                    $item->notes,

                                'inventory_item_exists' =>
                                    $item
                                        ->inventoryItem
                                        !== null,

                                'is_fully_received' =>
                                    $item
                                        ->is_fully_received,

                                'is_partially_received' =>
                                    $item
                                        ->is_partially_received,
                            ],
                        )
                        ->values()
                        ->all(),

                'purchaseTotals' => [
                    'subtotal' =>
                        $purchase->subtotal,

                    'discount' =>
                        $purchase->discount,

                    'tax' =>
                        $purchase->tax,

                    'shipping_cost' =>
                        $purchase->shipping_cost,

                    'total' =>
                        $purchase->total,
                ],
            ],
        );
    }

    public function update(
        Request $request,
        int $inventoryPurchase,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'purchases.update',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->updateRules(
                $user,
                $inventoryPurchase,
            ),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                    $inventoryPurchase,
                ): void {
                    $purchase =
                        $this->lockedTenantPurchase(
                            $user,
                            $inventoryPurchase,
                        );

                    $this->ensureEditable(
                        $purchase,
                    );

                    if (
                        $validated['status'] ===
                        InventoryPurchase::
                            STATUS_ORDERED
                    ) {
                        $hasItems =
                            InventoryPurchaseItem::query()
                                ->where(
                                    'business_id',
                                    $user->business_id,
                                )
                                ->where(
                                    'inventory_purchase_id',
                                    $purchase->id,
                                )
                                ->exists();

                        if (!$hasItems) {
                            throw ValidationException::withMessages([
                                'status' =>
                                    'Add at least one item before marking the purchase as ordered.',
                            ]);
                        }
                    }

                    $supplier = Supplier::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->whereKey(
                            $validated['supplier_id'],
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    $purchase->update([
                        'supplier_id' =>
                            $supplier->id,

                        'invoice_number' =>
                            $validated[
                                'invoice_number'
                            ] ?? null,

                        'supplier_name' =>
                            $supplier->name,

                        'supplier_contact_person' =>
                            $supplier
                                ->contact_person,

                        'supplier_phone' =>
                            $supplier->phone,

                        'supplier_email' =>
                            $supplier->email,

                        'status' =>
                            $validated['status'],

                        'purchase_date' =>
                            $validated[
                                'purchase_date'
                            ],

                        'expected_delivery_date' =>
                            $validated[
                                'expected_delivery_date'
                            ] ?? null,

                        'discount' =>
                            $validated['discount'],

                        'tax' =>
                            $validated['tax'],

                        'shipping_cost' =>
                            $validated[
                                'shipping_cost'
                            ],

                        'notes' =>
                            $validated['notes']
                            ?? null,
                    ]);

                    $this
                        ->inventoryPurchaseService
                        ->refreshTotals(
                            (int) $user->business_id,
                            $purchase->id,
                        );
                },
                3,
            );

            return $this->responseService->success(
                'Purchase updated successfully.',
                'business.inventory-purchases.edit',
                [
                    'inventoryPurchase' =>
                        $inventoryPurchase,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the purchase.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $inventoryPurchase,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'purchases.delete',
        );

        try {
            DB::transaction(
                function () use (
                    $user,
                    $inventoryPurchase,
                ): void {
                    $purchase =
                        $this->lockedTenantPurchase(
                            $user,
                            $inventoryPurchase,
                        );

                    if (
                        $purchase->status !==
                        InventoryPurchase::
                            STATUS_DRAFT
                    ) {
                        throw ValidationException::withMessages([
                            'purchase' =>
                                'Only draft purchases can be deleted.',
                        ]);
                    }

                    $hasReceivedItems =
                        InventoryPurchaseItem::query()
                            ->where(
                                'business_id',
                                $user->business_id,
                            )
                            ->where(
                                'inventory_purchase_id',
                                $purchase->id,
                            )
                            ->where(
                                'received_quantity',
                                '>',
                                0,
                            )
                            ->exists();

                    if ($hasReceivedItems) {
                        throw ValidationException::withMessages([
                            'purchase' =>
                                'A purchase containing received stock cannot be deleted.',
                        ]);
                    }

                    $purchase->delete();
                },
                3,
            );

            return $this->responseService->success(
                'Purchase deleted successfully.',
                'business.inventory-purchases.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the purchase.',
            );
        }
    }

    private function businessUser(
        Request $request,
    ): User {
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

    private function ensureCan(
        User $user,
        string $permission,
    ): void {
        abort_unless(
            $user->isOwner() ||
            $user->can($permission),
            403,
        );
    }

    private function tenantPurchase(
        User $user,
        int $purchaseId,
    ): InventoryPurchase {
        return InventoryPurchase::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->whereKey($purchaseId)
            ->firstOrFail();
    }

    private function lockedTenantPurchase(
        User $user,
        int $purchaseId,
    ): InventoryPurchase {
        return InventoryPurchase::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->whereKey($purchaseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureEditable(
        InventoryPurchase $purchase,
    ): void {
        if (!$purchase->is_editable) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'This purchase can no longer be edited.',
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function storeRules(
        User $user,
    ): array {
        return [
            'supplier_id' => [
                'required',
                'integer',

                Rule::exists(
                    'suppliers',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'status',
                            Supplier::STATUS_ACTIVE,
                        ),
                ),
            ],

            'invoice_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'purchase_date' => [
                'required',
                'date',
            ],

            'expected_delivery_date' => [
                'nullable',
                'date',
                'after_or_equal:purchase_date',
            ],

            'tax' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'shipping_cost' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function updateRules(
        User $user,
        int $purchaseId,
    ): array {
        $purchase = $this->tenantPurchase(
            $user,
            $purchaseId,
        );

        return [
            'supplier_id' => [
                'required',
                'integer',

                Rule::exists(
                    'suppliers',
                    'id',
                )->where(
                    function ($query) use (
                        $user,
                        $purchase,
                    ): void {
                        $query->where(
                            'business_id',
                            $user->business_id,
                        );

                        $query->where(
                            function ($query) use (
                                $purchase,
                            ): void {
                                $query->where(
                                    'status',
                                    Supplier::STATUS_ACTIVE,
                                );

                                if (
                                    $purchase
                                        ->supplier_id
                                    !== null
                                ) {
                                    $query->orWhere(
                                        'id',
                                        $purchase
                                            ->supplier_id,
                                    );
                                }
                            },
                        );
                    },
                ),
            ],

            'invoice_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'required',
                Rule::in([
                    InventoryPurchase::STATUS_DRAFT,
                    InventoryPurchase::STATUS_ORDERED,
                ]),
            ],

            'purchase_date' => [
                'required',
                'date',
            ],

            'expected_delivery_date' => [
                'nullable',
                'date',
                'after_or_equal:purchase_date',
            ],

            'discount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'tax' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'shipping_cost' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'invoice_number' =>
                $this->nullableTrimmed(
                    $request->input(
                        'invoice_number',
                    ),
                ),

            'expected_delivery_date' =>
                filled(
                    $request->input(
                        'expected_delivery_date',
                    ),
                )
                    ? $request->input(
                        'expected_delivery_date',
                    )
                    : null,

            'discount' =>
                filled(
                    $request->input('discount'),
                )
                    ? $request->input('discount')
                    : '0.00',

            'tax' =>
                filled(
                    $request->input('tax'),
                )
                    ? $request->input('tax')
                    : '0.00',

            'shipping_cost' =>
                filled(
                    $request->input(
                        'shipping_cost',
                    ),
                )
                    ? $request->input(
                        'shipping_cost',
                    )
                    : '0.00',

            'notes' =>
                $this->nullableTrimmed(
                    $request->input('notes'),
                ),
        ]);
    }

    private function nullableTrimmed(
        mixed $value,
    ): ?string {
        if (!filled($value)) {
            return null;
        }

        return trim(
            (string) $value,
        );
    }

    private function generatePurchaseNumber(
        int $businessId,
    ): string {
        for (
            $attempt = 0;
            $attempt < 20;
            $attempt++
        ) {
            $purchaseNumber = sprintf(
                'PO-%s-%s',
                now()->format('Ymd'),
                Str::upper(
                    Str::random(8),
                ),
            );

            $exists =
                InventoryPurchase::query()
                    ->where(
                        'business_id',
                        $businessId,
                    )
                    ->where(
                        'purchase_number',
                        $purchaseNumber,
                    )
                    ->exists();

            if (!$exists) {
                return $purchaseNumber;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique purchase number.',
        );
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     contact_person: string|null,
     *     phone: string|null,
     *     email: string|null
     * }>
     */
    private function supplierOptions(
        User $user,
        ?InventoryPurchase $purchase = null,
    ): array {
        return Supplier::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                function ($query) use (
                    $purchase,
                ): void {
                    $query->where(
                        'status',
                        Supplier::STATUS_ACTIVE,
                    );

                    if (
                        $purchase?->supplier_id
                        !== null
                    ) {
                        $query->orWhereKey(
                            $purchase->supplier_id,
                        );
                    }
                },
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'contact_person',
                'phone',
                'email',
            ])
            ->map(
                fn (Supplier $supplier): array => [
                    'id' => $supplier->id,

                    'name' =>
                        $supplier->name,

                    'contact_person' =>
                        $supplier
                            ->contact_person,

                    'phone' =>
                        $supplier->phone,

                    'email' =>
                        $supplier->email,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function inventoryItemOptions(
        User $user,
    ): array {
        return InventoryItem::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'status',
                'active',
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'sku',
                'barcode',
                'category',
                'brand',
                'unit',
                'cost_price',
                'selling_price',
                'quantity',
                'status',
            ])
            ->map(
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

                    'cost_price' =>
                        $item->cost_price,

                    'selling_price' =>
                        $item->selling_price,

                    'quantity' =>
                        $item->quantity,

                    'status' =>
                        $item->status,
                ],
            )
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
            InventoryPurchase::STATUSES,
        )
            ->map(
                fn (string $status): array => [
                    'label' => str($status)
                        ->replace('_', ' ')
                        ->title()
                        ->toString(),

                    'value' => $status,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function editableStatusOptions(): array
    {
        return collect([
            InventoryPurchase::STATUS_DRAFT,
            InventoryPurchase::STATUS_ORDERED,
        ])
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

    private function moneyToCents(
        string|int|float $value,
    ): int {
        $normalized = trim(
            (string) $value,
        );

        if (
            !preg_match(
                '/^\d+(?:\.\d{1,2})?$/',
                $normalized,
            )
        ) {
            throw ValidationException::withMessages([
                'amount' =>
                    'An invalid monetary value was provided.',
            ]);
        }

        [
            $whole,
            $fraction,
        ] = array_pad(
            explode(
                '.',
                $normalized,
                2,
            ),
            2,
            '',
        );

        return (
            (int) $whole * 100
        ) + (int) str_pad(
            $fraction,
            2,
            '0',
        );
    }

    private function formatMoney(
        int $cents,
    ): string {
        return sprintf(
            '%d.%02d',
            intdiv($cents, 100),
            $cents % 100,
        );
    }
}