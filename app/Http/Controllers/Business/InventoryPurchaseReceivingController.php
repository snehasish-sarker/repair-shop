<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InventoryPurchase;
use App\Models\User;
use App\Services\InventoryPurchaseReceivingService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InventoryPurchaseReceivingController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly InventoryPurchaseReceivingService $receivingService,
    ) {
    }

    public function store(
        Request $request,
        int $inventoryPurchase,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'purchases.update');

        $purchase = $this->tenantPurchase($user, $inventoryPurchase);

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules($user, $purchase),
            $this->validationMessages(),
        );

        try {
            $this->receivingService->receive(
                businessId: (int) $user->business_id,
                purchaseId: $purchase->id,
                receivedBy: $user->id,
                items: $validated['items'],
                notes: $validated['notes'] ?? null,
            );

            return $this->responseService->success(
                'Purchase inventory received successfully.',
                'business.inventory-purchases.edit',
                ['inventoryPurchase' => $purchase->id],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to receive the purchase inventory.',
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

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(
        User $user,
        InventoryPurchase $purchase,
    ): array {
        return [
            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.purchase_item_id' => [
                'required',
                'integer',
                'distinct',

                Rule::exists(
                    'inventory_purchase_items',
                    'id',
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

            'items.*.quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'gt:0',
                'max:999999999.999',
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
            'items.required' =>
                'Select at least one purchase item to receive.',

            'items.array' =>
                'The receiving item list is invalid.',

            'items.min' =>
                'Select at least one purchase item to receive.',

            'items.*.purchase_item_id.required' =>
                'A purchase item is required.',

            'items.*.purchase_item_id.exists' =>
                'The selected purchase item is unavailable.',

            'items.*.purchase_item_id.distinct' =>
                'The same purchase item cannot be submitted more than once.',

            'items.*.quantity.required' =>
                'Enter the quantity being received.',

            'items.*.quantity.gt' =>
                'The received quantity must be greater than zero.',

            'items.*.quantity.decimal' =>
                'The received quantity may contain up to three decimal places.',
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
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