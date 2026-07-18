<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryPurchaseService
{
    public function addItem(
        int $businessId,
        int $purchaseId,
        array $data,
    ): InventoryPurchaseItem {
        return DB::transaction(
            function () use (
                $businessId,
                $purchaseId,
                $data,
            ): InventoryPurchaseItem {
                $purchase = $this->tenantPurchase(
                    $businessId,
                    $purchaseId,
                );

                $this->ensureEditable(
                    $purchase,
                );

                $inventoryItem =
                    InventoryItem::query()
                        ->where(
                            'business_id',
                            $businessId,
                        )
                        ->whereKey(
                            $data[
                                'inventory_item_id'
                            ],
                        )
                        ->where(
                            'status',
                            'active',
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $quantity =
                    $this->quantityToUnits(
                        $data['quantity'],
                    );

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'quantity' =>
                            'The purchase quantity must be greater than zero.',
                    ]);
                }

                $unitCost =
                    $this->moneyToCents(
                        $data['unit_cost'],
                    );

                $discount =
                    $this->moneyToCents(
                        $data['discount'] ?? 0,
                    );

                [
                    $subtotal,
                    $total,
                ] = $this->calculateItemTotals(
                    $quantity,
                    $unitCost,
                    $discount,
                );

                $purchaseItem =
                    InventoryPurchaseItem::query()
                        ->create([
                            'business_id' =>
                                $businessId,

                            'inventory_purchase_id' =>
                                $purchase->id,

                            'inventory_item_id' =>
                                $inventoryItem->id,

                            'item_name' =>
                                $inventoryItem->name,

                            'item_sku' =>
                                $inventoryItem->sku,

                            'item_barcode' =>
                                $inventoryItem->barcode,

                            'item_category' =>
                                $inventoryItem->category,

                            'item_brand' =>
                                $inventoryItem->brand,

                            'item_unit' =>
                                $inventoryItem->unit,

                            'item_description' =>
                                $inventoryItem
                                    ->description,

                            'quantity' =>
                                $this->formatQuantity(
                                    $quantity,
                                ),

                            'received_quantity' =>
                                '0.000',

                            'unit_cost' =>
                                $this->formatMoney(
                                    $unitCost,
                                ),

                            'discount' =>
                                $this->formatMoney(
                                    $discount,
                                ),

                            'subtotal' =>
                                $this->formatMoney(
                                    $subtotal,
                                ),

                            'total' =>
                                $this->formatMoney(
                                    $total,
                                ),

                            'notes' =>
                                $data['notes'] ?? null,
                        ]);

                $this->recalculateLockedPurchase(
                    $purchase,
                );

                return $purchaseItem->fresh([
                    'inventoryItem',
                ]);
            },
            3,
        );
    }

    public function updateItem(
        int $businessId,
        int $purchaseId,
        int $purchaseItemId,
        array $data,
    ): InventoryPurchaseItem {
        return DB::transaction(
            function () use (
                $businessId,
                $purchaseId,
                $purchaseItemId,
                $data,
            ): InventoryPurchaseItem {
                $purchase = $this->tenantPurchase(
                    $businessId,
                    $purchaseId,
                );

                $this->ensureEditable(
                    $purchase,
                );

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

                $quantity =
                    $this->quantityToUnits(
                        $data['quantity'],
                    );

                $receivedQuantity =
                    $this->quantityToUnits(
                        $purchaseItem
                            ->received_quantity,
                    );

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'quantity' =>
                            'The purchase quantity must be greater than zero.',
                    ]);
                }

                if (
                    $quantity <
                    $receivedQuantity
                ) {
                    throw ValidationException::withMessages([
                        'quantity' =>
                            'The quantity cannot be less than the quantity already received.',
                    ]);
                }

                $unitCost =
                    $this->moneyToCents(
                        $data['unit_cost'],
                    );

                $discount =
                    $this->moneyToCents(
                        $data['discount'] ?? 0,
                    );

                [
                    $subtotal,
                    $total,
                ] = $this->calculateItemTotals(
                    $quantity,
                    $unitCost,
                    $discount,
                );

                $purchaseItem->update([
                    'quantity' =>
                        $this->formatQuantity(
                            $quantity,
                        ),

                    'unit_cost' =>
                        $this->formatMoney(
                            $unitCost,
                        ),

                    'discount' =>
                        $this->formatMoney(
                            $discount,
                        ),

                    'subtotal' =>
                        $this->formatMoney(
                            $subtotal,
                        ),

                    'total' =>
                        $this->formatMoney(
                            $total,
                        ),

                    'notes' =>
                        $data['notes'] ?? null,
                ]);

                $this->recalculateLockedPurchase(
                    $purchase,
                );

                return $purchaseItem->fresh([
                    'inventoryItem',
                ]);
            },
            3,
        );
    }

    public function removeItem(
        int $businessId,
        int $purchaseId,
        int $purchaseItemId,
    ): void {
        DB::transaction(
            function () use (
                $businessId,
                $purchaseId,
                $purchaseItemId,
            ): void {
                $purchase = $this->tenantPurchase(
                    $businessId,
                    $purchaseId,
                );

                $this->ensureEditable(
                    $purchase,
                );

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

                if (
                    $this->quantityToUnits(
                        $purchaseItem
                            ->received_quantity,
                    ) > 0
                ) {
                    throw ValidationException::withMessages([
                        'purchase_item' =>
                            'An item that has already been received cannot be removed.',
                    ]);
                }

                $purchaseItem->delete();

                $this->recalculateLockedPurchase(
                    $purchase,
                );
            },
            3,
        );
    }

    public function refreshTotals(
        int $businessId,
        int $purchaseId,
    ): InventoryPurchase {
        return DB::transaction(
            function () use (
                $businessId,
                $purchaseId,
            ): InventoryPurchase {
                $purchase = $this->tenantPurchase(
                    $businessId,
                    $purchaseId,
                );

                $this->recalculateLockedPurchase(
                    $purchase,
                );

                return $purchase->fresh();
            },
            3,
        );
    }

    private function tenantPurchase(
        int $businessId,
        int $purchaseId,
    ): InventoryPurchase {
        return InventoryPurchase::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->whereKey(
                $purchaseId,
            )
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureEditable(
        InventoryPurchase $purchase,
    ): void {
        if (
            !in_array(
                $purchase->status,
                [
                    InventoryPurchase::STATUS_DRAFT,
                    InventoryPurchase::STATUS_ORDERED,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'Items cannot be changed after the purchase has been received, partially received, or cancelled.',
            ]);
        }
    }

    private function recalculateLockedPurchase(
        InventoryPurchase $purchase,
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
                    'subtotal',
                    'discount',
                ]);

        $itemsSubtotal = 0;
        $itemsDiscount = 0;

        foreach (
            $purchaseItems as $purchaseItem
        ) {
            $itemsSubtotal +=
                $this->moneyToCents(
                    $purchaseItem->subtotal,
                );

            $itemsDiscount +=
                $this->moneyToCents(
                    $purchaseItem->discount,
                );
        }

        $purchaseDiscount =
            $this->moneyToCents(
                $purchase->discount,
            );

        $tax =
            $this->moneyToCents(
                $purchase->tax,
            );

        $shippingCost =
            $this->moneyToCents(
                $purchase->shipping_cost,
            );

        $netItemsTotal =
            $itemsSubtotal -
            $itemsDiscount;

        if (
            $purchaseDiscount >
            $netItemsTotal
        ) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The purchase discount cannot be greater than the item total.',
            ]);
        }

        $total =
            $netItemsTotal -
            $purchaseDiscount +
            $tax +
            $shippingCost;

        if ($total < 0) {
            throw ValidationException::withMessages([
                'total' =>
                    'The purchase total cannot be negative.',
            ]);
        }

        $purchase->update([
            'subtotal' =>
                $this->formatMoney(
                    $itemsSubtotal,
                ),

            'total' =>
                $this->formatMoney(
                    $total,
                ),
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function calculateItemTotals(
        int $quantity,
        int $unitCost,
        int $discount,
    ): array {
        if ($unitCost < 0) {
            throw ValidationException::withMessages([
                'unit_cost' =>
                    'The unit cost cannot be negative.',
            ]);
        }

        if ($discount < 0) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The discount cannot be negative.',
            ]);
        }

        $subtotal = intdiv(
            ($quantity * $unitCost) + 500,
            1000,
        );

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The discount cannot be greater than the item subtotal.',
            ]);
        }

        return [
            $subtotal,
            $subtotal - $discount,
        ];
    }

    private function quantityToUnits(
        string|int|float $value,
    ): int {
        return $this->decimalToInteger(
            $value,
            3,
        );
    }

    private function moneyToCents(
        string|int|float $value,
    ): int {
        return $this->decimalToInteger(
            $value,
            2,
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
                'amount' =>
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
                'amount' =>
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