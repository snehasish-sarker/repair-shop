<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\User;
use App\Services\InventoryPurchaseService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InventoryPurchaseItemController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly InventoryPurchaseService $inventoryPurchaseService,
    ) {
    }

    public function store(
        Request $request,
        int $inventoryPurchase,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'purchases.update',
        );

        $purchase = $this->tenantPurchase(
            $user,
            $inventoryPurchase,
        );

        $this->normalizeInput(
            $request,
        );

        $validated = $request->validate(
            $this->storeRules(
                $user,
                $purchase,
            ),
            $this->validationMessages(),
        );

        try {
            $this->inventoryPurchaseService
                ->addItem(
                    businessId: (int) $user
                        ->business_id,
                    purchaseId: $purchase->id,
                    data: $validated,
                );

            return $this->responseService->success(
                'Purchase item added successfully.',
                'business.inventory-purchases.edit',
                [
                    'inventoryPurchase' =>
                        $purchase->id,
                ],
            );
        } catch (
            ValidationException $exception
        ) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to add the purchase item.',
            );
        }
    }

    public function update(
        Request $request,
        int $inventoryPurchase,
        int $purchaseItem,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'purchases.update',
        );

        $purchase = $this->tenantPurchase(
            $user,
            $inventoryPurchase,
        );

        $item = $this->tenantPurchaseItem(
            $user,
            $purchase,
            $purchaseItem,
        );

        $this->normalizeInput(
            $request,
        );

        $validated = $request->validate(
            $this->updateRules(),
            $this->validationMessages(),
        );

        try {
            $this->inventoryPurchaseService
                ->updateItem(
                    businessId: (int) $user
                        ->business_id,
                    purchaseId: $purchase->id,
                    purchaseItemId: $item->id,
                    data: $validated,
                );

            return $this->responseService->success(
                'Purchase item updated successfully.',
                'business.inventory-purchases.edit',
                [
                    'inventoryPurchase' =>
                        $purchase->id,
                ],
            );
        } catch (
            ValidationException $exception
        ) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the purchase item.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $inventoryPurchase,
        int $purchaseItem,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'purchases.update',
        );

        $purchase = $this->tenantPurchase(
            $user,
            $inventoryPurchase,
        );

        $item = $this->tenantPurchaseItem(
            $user,
            $purchase,
            $purchaseItem,
        );

        try {
            $this->inventoryPurchaseService
                ->removeItem(
                    businessId: (int) $user
                        ->business_id,
                    purchaseId: $purchase->id,
                    purchaseItemId: $item->id,
                );

            return $this->responseService->success(
                'Purchase item removed successfully.',
                'business.inventory-purchases.edit',
                [
                    'inventoryPurchase' =>
                        $purchase->id,
                ],
            );
        } catch (
            ValidationException $exception
        ) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to remove the purchase item.',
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
            ->whereKey(
                $purchaseId,
            )
            ->firstOrFail();
    }

    private function tenantPurchaseItem(
        User $user,
        InventoryPurchase $purchase,
        int $purchaseItemId,
    ): InventoryPurchaseItem {
        return InventoryPurchaseItem::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'inventory_purchase_id',
                $purchase->id,
            )
            ->whereKey(
                $purchaseItemId,
            )
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function storeRules(
        User $user,
        InventoryPurchase $purchase,
    ): array {
        return [
            'inventory_item_id' => [
                'required',
                'integer',

                Rule::exists(
                    'inventory_items',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'status',
                            'active',
                        ),
                ),

                Rule::unique(
                    'inventory_purchase_items',
                    'inventory_item_id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'inventory_purchase_id',
                            $purchase->id,
                        ),
                ),
            ],

            'quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'gt:0',
                'max:999999999.999',
            ],

            'unit_cost' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'discount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function updateRules(): array
    {
        return [
            'quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'gt:0',
                'max:999999999.999',
            ],

            'unit_cost' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'discount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'inventory_item_id.required' =>
                'Please select an inventory item.',

            'inventory_item_id.exists' =>
                'The selected inventory item is unavailable.',

            'inventory_item_id.unique' =>
                'This inventory item has already been added to the purchase.',

            'quantity.required' =>
                'Please enter the ordered quantity.',

            'quantity.gt' =>
                'The ordered quantity must be greater than zero.',

            'quantity.decimal' =>
                'The quantity may contain up to three decimal places.',

            'unit_cost.required' =>
                'Please enter the unit cost.',

            'unit_cost.min' =>
                'The unit cost cannot be negative.',

            'unit_cost.decimal' =>
                'The unit cost may contain up to two decimal places.',

            'discount.min' =>
                'The discount cannot be negative.',

            'discount.decimal' =>
                'The discount may contain up to two decimal places.',
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'discount' => filled(
                $request->input(
                    'discount',
                ),
            )
                ? $request->input(
                    'discount',
                )
                : '0.00',

            'notes' =>
                $this->nullableTrimmed(
                    $request->input(
                        'notes',
                    ),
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
}