<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryPurchaseReceivingService
{
    /**
     * @param array<int, array{
     *     purchase_item_id: int,
     *     quantity: string|int|float
     * }> $items
     */
    public function receive(
        int $businessId,
        int $purchaseId,
        int $receivedBy,
        array $items,
        ?string $notes = null,
    ): InventoryPurchase {
        return DB::transaction(
            function () use (
                $businessId,
                $purchaseId,
                $receivedBy,
                $items,
                $notes,
            ): InventoryPurchase {
                $purchase =
                    InventoryPurchase::query()
                        ->where(
                            'business_id',
                            $businessId,
                        )
                        ->whereKey(
                            $purchaseId,
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $this->ensureReceivable(
                    $purchase,
                );

                if ($items === []) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Select at least one purchase item to receive.',
                    ]);
                }

                $receivedItemIds = [];

                foreach ($items as $index => $itemData) {
                    $purchaseItemId = (int) (
                        $itemData[
                            'purchase_item_id'
                        ] ?? 0
                    );

                    if (
                        $purchaseItemId <= 0
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.purchase_item_id" =>
                                'The selected purchase item is invalid.',
                        ]);
                    }

                    if (
                        in_array(
                            $purchaseItemId,
                            $receivedItemIds,
                            true,
                        )
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.purchase_item_id" =>
                                'The same purchase item cannot be received more than once in a single submission.',
                        ]);
                    }

                    $receivedItemIds[] =
                        $purchaseItemId;

                    $purchaseItem =
                        InventoryPurchaseItem::query()
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->where(
                                'inventory_purchase_id',
                                $purchase->id,
                            )
                            ->whereKey(
                                $purchaseItemId,
                            )
                            ->lockForUpdate()
                            ->firstOrFail();

                    $receiveQuantity =
                        $this->quantityToUnits(
                            $itemData['quantity']
                            ?? 0,
                            "items.{$index}.quantity",
                        );

                    if (
                        $receiveQuantity <= 0
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" =>
                                'The received quantity must be greater than zero.',
                        ]);
                    }

                    $orderedQuantity =
                        $this->quantityToUnits(
                            $purchaseItem->quantity,
                            "items.{$index}.quantity",
                        );

                    $alreadyReceived =
                        $this->quantityToUnits(
                            $purchaseItem
                                ->received_quantity,
                            "items.{$index}.quantity",
                        );

                    $remainingQuantity =
                        $orderedQuantity -
                        $alreadyReceived;

                    if (
                        $remainingQuantity <= 0
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" =>
                                "{$purchaseItem->item_name} has already been fully received.",
                        ]);
                    }

                    if (
                        $receiveQuantity >
                        $remainingQuantity
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" =>
                                sprintf(
                                    'Only %s %s remains to be received for %s.',
                                    $this->formatQuantity(
                                        $remainingQuantity,
                                    ),
                                    $purchaseItem
                                        ->item_unit,
                                    $purchaseItem
                                        ->item_name,
                                ),
                        ]);
                    }

                    if (
                        $purchaseItem
                            ->inventory_item_id
                        === null
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.purchase_item_id" =>
                                "The inventory item for {$purchaseItem->item_name} no longer exists.",
                        ]);
                    }

                    $inventoryItem =
                        InventoryItem::query()
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->whereKey(
                                $purchaseItem
                                    ->inventory_item_id,
                            )
                            ->lockForUpdate()
                            ->first();

                    if (
                        $inventoryItem === null
                    ) {
                        throw ValidationException::withMessages([
                            "items.{$index}.purchase_item_id" =>
                                "The inventory item for {$purchaseItem->item_name} is unavailable.",
                        ]);
                    }

                    $quantityBefore =
                        $this->quantityToUnits(
                            $inventoryItem->quantity,
                            "items.{$index}.quantity",
                        );

                    $quantityAfter =
                        $quantityBefore +
                        $receiveQuantity;

                    $inventoryItem->update([
                        'quantity' =>
                            $this->formatQuantity(
                                $quantityAfter,
                            ),
                    ]);

                    $newReceivedQuantity =
                        $alreadyReceived +
                        $receiveQuantity;

                    $purchaseItem->update([
                        'received_quantity' =>
                            $this->formatQuantity(
                                $newReceivedQuantity,
                            ),
                    ]);

                    $unitCost =
                        $this->moneyToCents(
                            $purchaseItem->unit_cost,
                            "items.{$index}.unit_cost",
                        );

                    $totalCost = intdiv(
                        (
                            $receiveQuantity *
                            $unitCost
                        ) + 500,
                        1000,
                    );

                    InventoryMovement::query()
                        ->create([
                            'business_id' =>
                                $businessId,

                            'inventory_item_id' =>
                                $inventoryItem->id,

                            'created_by' =>
                                $receivedBy,

                            'movement_type' =>
                                InventoryMovement::TYPE_PURCHASE,

                            'quantity_change' =>
                                $this->formatQuantity(
                                    $receiveQuantity,
                                ),

                            'quantity_before' =>
                                $this->formatQuantity(
                                    $quantityBefore,
                                ),

                            'quantity_after' =>
                                $this->formatQuantity(
                                    $quantityAfter,
                                ),

                            'unit_cost' =>
                                $this->formatMoney(
                                    $unitCost,
                                ),

                            'total_cost' =>
                                $this->formatMoney(
                                    $totalCost,
                                ),

                            'reference_type' =>
                                InventoryPurchaseItem::class,

                            'reference_id' =>
                                $purchaseItem->id,

                            'reason' =>
                                "Inventory received from purchase {$purchase->purchase_number}",

                            'notes' =>
                                $notes,

                            'occurred_at' =>
                                now(),
                        ]);
                }

                $this->refreshPurchaseStatus(
                    $purchase,
                    $receivedBy,
                );

                return $purchase->fresh([
                    'items',
                    'receiver',
                ]);
            },
            3,
        );
    }

    private function ensureReceivable(
        InventoryPurchase $purchase,
    ): void {
        if (
            !in_array(
                $purchase->status,
                [
                    InventoryPurchase::
                        STATUS_ORDERED,

                    InventoryPurchase::
                        STATUS_PARTIALLY_RECEIVED,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'Only ordered or partially received purchases can receive inventory.',
            ]);
        }
    }

    private function refreshPurchaseStatus(
        InventoryPurchase $purchase,
        int $receivedBy,
    ): void {
        $purchaseItems =
            InventoryPurchaseItem::query()
                ->where(
                    'business_id',
                    $purchase->business_id,
                )
                ->where(
                    'inventory_purchase_id',
                    $purchase->id,
                )
                ->lockForUpdate()
                ->get([
                    'quantity',
                    'received_quantity',
                ]);

        if ($purchaseItems->isEmpty()) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase does not contain any items.',
            ]);
        }

        $hasReceivedQuantity = false;
        $allItemsReceived = true;

        foreach (
            $purchaseItems as $purchaseItem
        ) {
            $orderedQuantity =
                $this->quantityToUnits(
                    $purchaseItem->quantity,
                    'purchase',
                );

            $receivedQuantity =
                $this->quantityToUnits(
                    $purchaseItem
                        ->received_quantity,
                    'purchase',
                );

            if ($receivedQuantity > 0) {
                $hasReceivedQuantity = true;
            }

            if (
                $receivedQuantity <
                $orderedQuantity
            ) {
                $allItemsReceived = false;
            }
        }

        if ($allItemsReceived) {
            $purchase->update([
                'status' =>
                    InventoryPurchase::
                        STATUS_RECEIVED,

                'received_by' =>
                    $receivedBy,

                'received_at' =>
                    now(),
            ]);

            return;
        }

        if ($hasReceivedQuantity) {
            $purchase->update([
                'status' =>
                    InventoryPurchase::
                        STATUS_PARTIALLY_RECEIVED,

                'received_by' =>
                    $receivedBy,

                'received_at' =>
                    null,
            ]);
        }
    }

    private function quantityToUnits(
        string|int|float $value,
        string $field,
    ): int {
        return $this->decimalToInteger(
            $value,
            3,
            $field,
        );
    }

    private function moneyToCents(
        string|int|float $value,
        string $field,
    ): int {
        return $this->decimalToInteger(
            $value,
            2,
            $field,
        );
    }

    private function formatQuantity(
        int $value,
    ): string {
        return $this->integerToDecimal(
            $value,
            3,
        );
    }

    private function formatMoney(
        int $value,
    ): string {
        return $this->integerToDecimal(
            $value,
            2,
        );
    }

    private function decimalToInteger(
        string|int|float $value,
        int $scale,
        string $field,
    ): int {
        $normalized = trim(
            (string) $value,
        );

        if (
            !preg_match(
                '/^-?\d+(?:\.\d+)?$/',
                $normalized,
            )
        ) {
            throw ValidationException::withMessages([
                $field =>
                    'An invalid numeric value was provided.',
            ]);
        }

        $negative = str_starts_with(
            $normalized,
            '-',
        );

        $normalized = ltrim(
            $normalized,
            '-',
        );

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

        if (
            strlen($fraction) >
            $scale
        ) {
            throw ValidationException::withMessages([
                $field =>
                    "The value may contain up to {$scale} decimal places.",
            ]);
        }

        $fraction = str_pad(
            $fraction,
            $scale,
            '0',
        );

        $multiplier = 10 ** $scale;

        $integer =
            ((int) $whole * $multiplier) +
            (int) $fraction;

        return $negative
            ? -$integer
            : $integer;
    }

    private function integerToDecimal(
        int $value,
        int $scale,
    ): string {
        $negative = $value < 0;
        $absoluteValue = abs($value);
        $multiplier = 10 ** $scale;

        $whole = intdiv(
            $absoluteValue,
            $multiplier,
        );

        $fraction =
            $absoluteValue %
            $multiplier;

        return sprintf(
            '%s%d.%0' . $scale . 'd',
            $negative ? '-' : '',
            $whole,
            $fraction,
        );
    }
}