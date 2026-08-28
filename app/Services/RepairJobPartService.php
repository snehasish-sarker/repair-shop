<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\RepairJob;
use App\Models\RepairJobPart;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RepairJobPartService
{
    public function addPart(
        int $businessId,
        int $repairJobId,
        int $createdBy,
        array $data
    ): RepairJobPart {
        return DB::transaction(function () use (
            $businessId,
            $repairJobId,
            $createdBy,
            $data
        ): RepairJobPart {
            $repairJob = RepairJob::query()
                ->where('business_id', $businessId)
                ->whereKey($repairJobId)
                ->lockForUpdate()
                ->firstOrFail();

            $inventoryItem = InventoryItem::query()
                ->where('business_id', $businessId)
                ->whereKey($data['inventory_item_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $requestedQuantity = $this->quantityToUnits($data['quantity']);
            $availableQuantity = $this->quantityToUnits($inventoryItem->quantity);

            if ($requestedQuantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'The part quantity must be greater than zero.',
                ]);
            }

            if ($requestedQuantity > $availableQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Only %s %s of this item is currently available.',
                        $this->formatQuantity($availableQuantity),
                        $inventoryItem->unit
                    ),
                ]);
            }

            $sellingPrice = $data['selling_price']
                ?? $inventoryItem->selling_price;

            [$subtotal, $total] = $this->calculateTotals(
                $this->formatQuantity($requestedQuantity),
                $sellingPrice,
                $data['discount'] ?? 0
            );

            $quantityBefore = $availableQuantity;
            $quantityAfter = $quantityBefore - $requestedQuantity;

            $repairJobPart = RepairJobPart::query()->create([
                'business_id' => $businessId,
                'repair_job_id' => $repairJob->id,
                'inventory_item_id' => $inventoryItem->id,
                'part_name' => $inventoryItem->name,
                'part_sku' => $inventoryItem->sku,
                'part_barcode' => $inventoryItem->barcode,
                'part_category' => $inventoryItem->category,
                'part_brand' => $inventoryItem->brand,
                'part_unit' => $inventoryItem->unit,
                'part_description' => $inventoryItem->description,
                'quantity' => $this->formatQuantity($requestedQuantity),
                'cost_price' => $inventoryItem->cost_price,
                'selling_price' => $sellingPrice,
                'discount' => $data['discount'] ?? 0,
                'subtotal' => $subtotal,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
            ]);

            $inventoryItem->quantity = $this->formatQuantity($quantityAfter);
            $inventoryItem->save();

            $this->createMovement(
                businessId: $businessId,
                inventoryItem: $inventoryItem,
                repairJobPart: $repairJobPart,
                createdBy: $createdBy,
                type: 'repair_usage',
                quantityChange: -$requestedQuantity,
                quantityBefore: $quantityBefore,
                quantityAfter: $quantityAfter,
                unitCost: $repairJobPart->cost_price,
                reason: "Part used for repair job {$repairJob->job_number}"
            );

            return $repairJobPart->fresh([
                'inventoryItem',
            ]);
        }, 3);
    }

    public function updatePart(
        int $businessId,
        int $repairJobId,
        int $repairJobPartId,
        int $createdBy,
        array $data
    ): RepairJobPart {
        return DB::transaction(function () use (
            $businessId,
            $repairJobId,
            $repairJobPartId,
            $createdBy,
            $data
        ): RepairJobPart {
            $repairJob = RepairJob::query()
                ->where('business_id', $businessId)
                ->whereKey($repairJobId)
                ->lockForUpdate()
                ->firstOrFail();

            $repairJobPart = RepairJobPart::query()
                ->where('business_id', $businessId)
                ->where('repair_job_id', $repairJob->id)
                ->whereKey($repairJobPartId)
                ->lockForUpdate()
                ->firstOrFail();

            $currentQuantity = $this->quantityToUnits(
                $repairJobPart->quantity
            );

            $newQuantity = array_key_exists('quantity', $data)
                ? $this->quantityToUnits($data['quantity'])
                : $currentQuantity;

            if ($newQuantity <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'The part quantity must be greater than zero.',
                ]);
            }

            $quantityDifference = $newQuantity - $currentQuantity;

            if (
                $quantityDifference !== 0 &&
                $repairJobPart->invoiceItems()->exists()
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'This part has already been added to an invoice, so its quantity can no longer be changed. Remove it from the invoice first.',
                ]);
            }

            if ($quantityDifference !== 0) {
                if ($repairJobPart->inventory_item_id === null) {
                    throw ValidationException::withMessages([
                        'quantity' => 'The original inventory item no longer exists, so its stock cannot be adjusted automatically.',
                    ]);
                }

                $inventoryItem = InventoryItem::query()
                    ->where('business_id', $businessId)
                    ->whereKey($repairJobPart->inventory_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantityBefore = $this->quantityToUnits(
                    $inventoryItem->quantity
                );

                if (
                    $quantityDifference > 0 &&
                    $quantityDifference > $quantityBefore
                ) {
                    throw ValidationException::withMessages([
                        'quantity' => sprintf(
                            'Only %s %s of this item is currently available.',
                            $this->formatQuantity($quantityBefore),
                            $inventoryItem->unit
                        ),
                    ]);
                }

                /*
                 * Increasing the repair-part quantity deducts inventory.
                 * Reducing it returns inventory.
                 */
                $inventoryChange = -$quantityDifference;
                $quantityAfter = $quantityBefore + $inventoryChange;

                $inventoryItem->quantity = $this->formatQuantity(
                    $quantityAfter
                );

                $inventoryItem->save();

                $this->createMovement(
                    businessId: $businessId,
                    inventoryItem: $inventoryItem,
                    repairJobPart: $repairJobPart,
                    createdBy: $createdBy,
                    type: $quantityDifference > 0
                        ? 'repair_usage'
                        : 'repair_return',
                    quantityChange: $inventoryChange,
                    quantityBefore: $quantityBefore,
                    quantityAfter: $quantityAfter,
                    unitCost: $repairJobPart->cost_price,
                    reason: $quantityDifference > 0
                        ? "Additional part quantity used for repair job {$repairJob->job_number}"
                        : "Part quantity returned from repair job {$repairJob->job_number}"
                );
            }

            $sellingPrice = $data['selling_price']
                ?? $repairJobPart->selling_price;

            $discount = $data['discount']
                ?? $repairJobPart->discount;

            [$subtotal, $total] = $this->calculateTotals(
                $this->formatQuantity($newQuantity),
                $sellingPrice,
                $discount
            );

            $repairJobPart->fill([
                'quantity' => $this->formatQuantity($newQuantity),
                'selling_price' => $sellingPrice,
                'discount' => $discount,
                'subtotal' => $subtotal,
                'total' => $total,
                'notes' => array_key_exists('notes', $data)
                    ? $data['notes']
                    : $repairJobPart->notes,
            ]);

            $repairJobPart->save();

            return $repairJobPart->fresh([
                'inventoryItem',
            ]);
        }, 3);
    }

    public function removePart(
        int $businessId,
        int $repairJobId,
        int $repairJobPartId,
        int $createdBy
    ): void {
        DB::transaction(function () use (
            $businessId,
            $repairJobId,
            $repairJobPartId,
            $createdBy
        ): void {
            $repairJob = RepairJob::query()
                ->where('business_id', $businessId)
                ->whereKey($repairJobId)
                ->lockForUpdate()
                ->firstOrFail();

            $repairJobPart = RepairJobPart::query()
                ->where('business_id', $businessId)
                ->where('repair_job_id', $repairJob->id)
                ->whereKey($repairJobPartId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($repairJobPart->invoiceItems()->exists()) {
                throw ValidationException::withMessages([
                    'part' => 'This part has already been added to an invoice and cannot be removed. Remove it from the invoice first.',
                ]);
            }

            if ($repairJobPart->inventory_item_id === null) {
                throw ValidationException::withMessages([
                    'part' => 'The original inventory item no longer exists, so this part cannot be returned to inventory automatically.',
                ]);
            }

            $inventoryItem = InventoryItem::query()
                ->where('business_id', $businessId)
                ->whereKey($repairJobPart->inventory_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $returnedQuantity = $this->quantityToUnits(
                $repairJobPart->quantity
            );

            $quantityBefore = $this->quantityToUnits(
                $inventoryItem->quantity
            );

            $quantityAfter = $quantityBefore + $returnedQuantity;

            $inventoryItem->quantity = $this->formatQuantity(
                $quantityAfter
            );

            $inventoryItem->save();

            $this->createMovement(
                businessId: $businessId,
                inventoryItem: $inventoryItem,
                repairJobPart: $repairJobPart,
                createdBy: $createdBy,
                type: 'repair_return',
                quantityChange: $returnedQuantity,
                quantityBefore: $quantityBefore,
                quantityAfter: $quantityAfter,
                unitCost: $repairJobPart->cost_price,
                reason: "Part removed from repair job {$repairJob->job_number}"
            );

            $repairJobPart->delete();
        }, 3);
    }

    private function createMovement(
        int $businessId,
        InventoryItem $inventoryItem,
        RepairJobPart $repairJobPart,
        int $createdBy,
        string $type,
        int $quantityChange,
        int $quantityBefore,
        int $quantityAfter,
        string|int|float $unitCost,
        string $reason,
    ): void {
        $absoluteQuantity = abs($quantityChange);
        $unitCostInCents = $this->moneyToCents($unitCost);

        $totalCostInCents = intdiv(
            ($absoluteQuantity * $unitCostInCents) + 500,
            1000,
        );

        InventoryMovement::query()->create([
            'business_id' => $businessId,
            'inventory_item_id' => $inventoryItem->id,
            'created_by' => $createdBy,
            'movement_type' => $type,
            'quantity_change' => $this->formatQuantity($quantityChange),
            'quantity_before' => $this->formatQuantity($quantityBefore),
            'quantity_after' => $this->formatQuantity($quantityAfter),
            'unit_cost' => $this->formatMoney($unitCostInCents),
            'total_cost' => $this->formatMoney($totalCostInCents),
            'reference_type' => RepairJobPart::class,
            'reference_id' => $repairJobPart->id,
            'reason' => $reason,
            'notes' => null,
            'occurred_at' => now(),
        ]);
    }

    private function calculateTotals(
        string|int|float $quantity,
        string|int|float $sellingPrice,
        string|int|float $discount
    ): array {
        $quantityInUnits = $this->quantityToUnits($quantity);
        $sellingPriceInCents = $this->moneyToCents($sellingPrice);
        $discountInCents = $this->moneyToCents($discount);

        if ($sellingPriceInCents < 0) {
            throw ValidationException::withMessages([
                'selling_price' => 'The selling price cannot be negative.',
            ]);
        }

        if ($discountInCents < 0) {
            throw ValidationException::withMessages([
                'discount' => 'The discount cannot be negative.',
            ]);
        }

        $subtotalInCents = intdiv(
            ($quantityInUnits * $sellingPriceInCents) + 500,
            1000
        );

        if ($discountInCents > $subtotalInCents) {
            throw ValidationException::withMessages([
                'discount' => 'The discount cannot be greater than the subtotal.',
            ]);
        }

        $totalInCents = $subtotalInCents - $discountInCents;

        return [
            $this->formatMoney($subtotalInCents),
            $this->formatMoney($totalInCents),
        ];
    }

    private function quantityToUnits(string|int|float $value): int
    {
        return $this->decimalToInteger($value, 3);
    }

    private function moneyToCents(string|int|float $value): int
    {
        return $this->decimalToInteger($value, 2);
    }

    private function formatQuantity(int $value): string
    {
        return $this->integerToDecimal($value, 3);
    }

    private function formatMoney(int $value): string
    {
        return $this->integerToDecimal($value, 2);
    }

    private function decimalToInteger(
        string|int|float $value,
        int $scale
    ): int {
        $normalized = trim((string) $value);

        if (!preg_match('/^-?\d+(?:\.\d+)?$/', $normalized)) {
            throw ValidationException::withMessages([
                'amount' => 'An invalid numeric value was provided.',
            ]);
        }

        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '-');

        [$whole, $fraction] = array_pad(
            explode('.', $normalized, 2),
            2,
            ''
        );

        $fraction = substr(
            str_pad($fraction, $scale, '0'),
            0,
            $scale
        );

        $multiplier = 10 ** $scale;

        $integer = ((int) $whole * $multiplier) + (int) $fraction;

        return $negative ? -$integer : $integer;
    }

    private function integerToDecimal(int $value, int $scale): string
    {
        $negative = $value < 0;
        $absoluteValue = abs($value);
        $multiplier = 10 ** $scale;

        $whole = intdiv($absoluteValue, $multiplier);
        $fraction = $absoluteValue % $multiplier;

        return sprintf(
            '%s%d.%0' . $scale . 'd',
            $negative ? '-' : '',
            $whole,
            $fraction
        );
    }
}