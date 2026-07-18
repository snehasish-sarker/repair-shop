<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InventoryMovementController extends Controller
{
    private const MANUAL_MOVEMENT_TYPES = [
        InventoryMovement::TYPE_STOCK_IN,
        InventoryMovement::TYPE_STOCK_OUT,
        InventoryMovement::TYPE_ADJUSTMENT_IN,
        InventoryMovement::TYPE_ADJUSTMENT_OUT,
    ];

    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(
        Request $request,
        int $inventoryItem,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'inventory.adjust',
        );

        $item = $this->tenantInventoryItem(
            $user,
            $inventoryItem,
        );

        $validated = $request->validate([
            'movement_type' => [
                'nullable',
                Rule::in(
                    InventoryMovement::TYPES,
                ),
            ],

            'direction' => [
                'nullable',
                Rule::in([
                    'in',
                    'out',
                ]),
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

        $movementType =
            $validated['movement_type'] ?? null;

        $direction =
            $validated['direction'] ?? null;

        $dateFrom =
            $validated['date_from'] ?? null;

        $dateTo =
            $validated['date_to'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 25
        );

        $movements = InventoryMovement::query()
            ->with([
                'creator:id,name,email',
            ])
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'inventory_item_id',
                $item->id,
            )
            ->when(
                $movementType !== null,
                fn ($query) => $query->where(
                    'movement_type',
                    $movementType,
                ),
            )
            ->when(
                $direction === 'in',
                fn ($query) => $query->where(
                    'quantity_change',
                    '>',
                    0,
                ),
            )
            ->when(
                $direction === 'out',
                fn ($query) => $query->where(
                    'quantity_change',
                    '<',
                    0,
                ),
            )
            ->when(
                $dateFrom !== null,
                fn ($query) => $query->whereDate(
                    'occurred_at',
                    '>=',
                    $dateFrom,
                ),
            )
            ->when(
                $dateTo !== null,
                fn ($query) => $query->whereDate(
                    'occurred_at',
                    '<=',
                    $dateTo,
                ),
            )
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/Inventory/Movements',
            [
                'inventoryItem' => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'barcode' => $item->barcode,
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'cost_price' => $item->cost_price,
                    'selling_price' =>
                        $item->selling_price,
                    'reorder_level' =>
                        $item->reorder_level,
                    'is_low_stock' =>
                        $item->is_low_stock,
                    'is_out_of_stock' =>
                        $item->is_out_of_stock,
                ],

                'movements' => $this
                    ->responseService
                    ->pagination(
                        $movements,
                        fn (
                            InventoryMovement $movement,
                        ): array => [
                            'id' => $movement->id,

                            'movement_type' =>
                                $movement->movement_type,

                            'movement_type_label' =>
                                $movement
                                    ->movement_type_label,

                            'direction' =>
                                $movement->direction,

                            'quantity_change' =>
                                $movement
                                    ->quantity_change,

                            'absolute_quantity' =>
                                $movement
                                    ->absolute_quantity,

                            'quantity_before' =>
                                $movement
                                    ->quantity_before,

                            'quantity_after' =>
                                $movement
                                    ->quantity_after,

                            'unit_cost' =>
                                $movement->unit_cost,

                            'total_cost' =>
                                $movement->total_cost,

                            'reason' =>
                                $movement->reason,

                            'notes' =>
                                $movement->notes,

                            'reference_type' =>
                                $movement
                                    ->reference_type,

                            'reference_id' =>
                                $movement
                                    ->reference_id,

                            'occurred_at' =>
                                $movement->occurred_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),

                            'created_by' =>
                                $movement->creator
                                    ? [
                                        'id' =>
                                            $movement
                                                ->creator
                                                ->id,

                                        'name' =>
                                            $movement
                                                ->creator
                                                ->name,

                                        'email' =>
                                            $movement
                                                ->creator
                                                ->email,
                                    ]
                                    : null,
                        ],
                    ),

                'movementTypes' =>
                    $this->movementTypeOptions(),

                'manualMovementTypes' =>
                    $this->manualMovementTypeOptions(),

                'directionOptions' => [
                    [
                        'label' => 'Stock In',
                        'value' => 'in',
                    ],
                    [
                        'label' => 'Stock Out',
                        'value' => 'out',
                    ],
                ],

                'filters' => [
                    'movement_type' =>
                        $movementType,

                    'direction' =>
                        $direction,

                    'date_from' =>
                        $dateFrom,

                    'date_to' =>
                        $dateTo,

                    'per_page' =>
                        $perPage,
                ],
            ],
        );
    }

    public function store(
        Request $request,
        int $inventoryItem,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'inventory.adjust',
        );

        $this->tenantInventoryItem(
            $user,
            $inventoryItem,
        );

        $this->normalizeInput($request);

        $validated = $request->validate([
            'movement_type' => [
                'required',
                Rule::in(
                    self::MANUAL_MOVEMENT_TYPES,
                ),
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
            ],

            'unit_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'reason' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'occurred_at' => [
                'nullable',
                'date',
            ],
        ]);

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                    $inventoryItem,
                ): void {
                    $item = InventoryItem::query()
                        ->whereKey($inventoryItem)
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    $quantity = round(
                        (float) $validated['quantity'],
                        2,
                    );

                    $quantityChange =
                        $this->quantityChange(
                            $validated[
                                'movement_type'
                            ],
                            $quantity,
                        );

                    $quantityBefore = round(
                        (float) $item->quantity,
                        2,
                    );

                    $quantityAfter = round(
                        $quantityBefore +
                        $quantityChange,
                        2,
                    );

                    if ($quantityAfter < 0) {
                        abort(
                            422,
                            'Stock cannot be reduced below zero.',
                        );
                    }

                    $unitCost = isset(
                        $validated['unit_cost'],
                    )
                        ? round(
                            (float) $validated[
                                'unit_cost'
                            ],
                            2,
                        )
                        : round(
                            (float) $item->cost_price,
                            2,
                        );

                    $totalCost = round(
                        abs($quantityChange) *
                        $unitCost,
                        2,
                    );

                    InventoryMovement::query()
                        ->create([
                            'business_id' =>
                                $user->business_id,

                            'inventory_item_id' =>
                                $item->id,

                            'created_by' =>
                                $user->id,

                            'movement_type' =>
                                $validated[
                                    'movement_type'
                                ],

                            'quantity_change' =>
                                $quantityChange,

                            'quantity_before' =>
                                $quantityBefore,

                            'quantity_after' =>
                                $quantityAfter,

                            'unit_cost' =>
                                $unitCost,

                            'total_cost' =>
                                $totalCost,

                            'reason' =>
                                $validated['reason']
                                ?? null,

                            'notes' =>
                                $validated['notes']
                                ?? null,

                            'occurred_at' =>
                                $validated[
                                    'occurred_at'
                                ]
                                ?? now(),
                        ]);

                    $item->update([
                        'quantity' =>
                            $quantityAfter,
                    ]);
                },
            );

            return redirect()
                ->route(
                    'business.inventory.movements.index',
                    [
                        'inventoryItem' =>
                            $inventoryItem,
                    ],
                )
                ->with(
                    'success',
                    'Inventory stock adjusted successfully.',
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    $exception->getMessage() ===
                    'Stock cannot be reduced below zero.'
                        ? $exception->getMessage()
                        : 'Unable to adjust inventory stock.',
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

    private function tenantInventoryItem(
        User $user,
        int $inventoryItemId,
    ): InventoryItem {
        return InventoryItem::query()
            ->whereKey($inventoryItemId)
            ->where(
                'business_id',
                $user->business_id,
            )
            ->firstOrFail();
    }

    private function quantityChange(
        string $movementType,
        float $quantity,
    ): float {
        return match ($movementType) {
            InventoryMovement::TYPE_STOCK_IN,
            InventoryMovement::TYPE_ADJUSTMENT_IN =>
                abs($quantity),

            InventoryMovement::TYPE_STOCK_OUT,
            InventoryMovement::TYPE_ADJUSTMENT_OUT =>
                -abs($quantity),

            default => 0,
        };
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'unit_cost' => filled(
                $request->input('unit_cost'),
            )
                ? $request->input('unit_cost')
                : null,

            'reason' =>
                $this->nullableTrimmed(
                    $request->input('reason'),
                ),

            'notes' =>
                $this->nullableTrimmed(
                    $request->input('notes'),
                ),

            'occurred_at' => filled(
                $request->input('occurred_at'),
            )
                ? $request->input('occurred_at')
                : null,
        ]);
    }

    private function nullableTrimmed(
        mixed $value,
    ): ?string {
        if (! filled($value)) {
            return null;
        }

        return trim(
            (string) $value,
        );
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function movementTypeOptions(): array
    {
        return collect(
            InventoryMovement::TYPES,
        )
            ->map(
                fn (string $type): array => [
                    'label' => str($type)
                        ->replace('_', ' ')
                        ->title()
                        ->toString(),

                    'value' => $type,
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function manualMovementTypeOptions(): array
    {
        return collect(
            self::MANUAL_MOVEMENT_TYPES,
        )
            ->map(
                fn (string $type): array => [
                    'label' => str($type)
                        ->replace('_', ' ')
                        ->title()
                        ->toString(),

                    'value' => $type,
                ],
            )
            ->values()
            ->all();
    }
}