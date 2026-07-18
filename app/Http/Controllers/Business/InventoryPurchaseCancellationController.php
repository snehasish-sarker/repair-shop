<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InventoryPurchaseCancellationController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function store(Request $request, int $inventoryPurchase): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'purchases.update');

        try {
            DB::transaction(function () use ($user, $inventoryPurchase): void {
                $purchase = InventoryPurchase::query()
                    ->where('business_id', $user->business_id)
                    ->whereKey($inventoryPurchase)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$purchase->is_cancellable) {
                    throw ValidationException::withMessages([
                        'purchase' => 'Only draft or ordered purchases can be cancelled.',
                    ]);
                }

                $hasReceivedStock = InventoryPurchaseItem::query()
                    ->where('business_id', $user->business_id)
                    ->where('inventory_purchase_id', $purchase->id)
                    ->where('received_quantity', '>', 0)
                    ->lockForUpdate()
                    ->exists();

                if ($hasReceivedStock) {
                    throw ValidationException::withMessages([
                        'purchase' => 'A purchase containing received stock cannot be cancelled.',
                    ]);
                }

                $purchase->update([
                    'status' => InventoryPurchase::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                    'received_by' => null,
                    'received_at' => null,
                ]);
            }, 3);

            return $this->responseService->success(
                'Inventory purchase cancelled successfully.',
                'business.inventory-purchases.edit',
                ['inventoryPurchase' => $inventoryPurchase],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to cancel the inventory purchase.',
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
}