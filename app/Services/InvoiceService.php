<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /**
     * @param array{
     *     repair_job_service_id?: int|null,
     *     repair_job_part_id?: int|null,
     *     type: string,
     *     name: string,
     *     description?: string|null,
     *     sku?: string|null,
     *     unit?: string|null,
     *     quantity: string|int|float,
     *     unit_price: string|int|float,
     *     discount?: string|int|float,
     *     tax?: string|int|float,
     *     notes?: string|null
     * } $data
     */
    public function addItem(
        int $businessId,
        int $invoiceId,
        array $data,
    ): InvoiceItem {
        return DB::transaction(
            function () use (
                $businessId,
                $invoiceId,
                $data,
            ): InvoiceItem {
                $invoice = $this->lockedInvoice(
                    $businessId,
                    $invoiceId,
                );

                $this->ensureEditable(
                    $invoice,
                );

                $calculated =
                    $this->calculateItem(
                        $data,
                    );

                $sortOrder =
                    (int) InvoiceItem::query()
                        ->where(
                            'business_id',
                            $businessId,
                        )
                        ->where(
                            'invoice_id',
                            $invoice->id,
                        )
                        ->max('sort_order') + 1;

                $item = InvoiceItem::query()
                    ->create([
                        'business_id' =>
                            $businessId,

                        'invoice_id' =>
                            $invoice->id,

                        'repair_job_service_id' =>
                            $data[
                                'repair_job_service_id'
                            ] ?? null,

                        'repair_job_part_id' =>
                            $data[
                                'repair_job_part_id'
                            ] ?? null,

                        'type' =>
                            $data['type'],

                        'name' =>
                            trim(
                                $data['name'],
                            ),

                        'description' =>
                            $this->nullableTrimmed(
                                $data['description']
                                ?? null,
                            ),

                        'sku' =>
                            $this->nullableTrimmed(
                                $data['sku']
                                ?? null,
                            ),

                        'unit' =>
                            $this->nullableTrimmed(
                                $data['unit']
                                ?? null,
                            ),

                        'quantity' =>
                            $calculated['quantity'],

                        'unit_price' =>
                            $calculated['unit_price'],

                        'subtotal' =>
                            $calculated['subtotal'],

                        'discount' =>
                            $calculated['discount'],

                        'tax' =>
                            $calculated['tax'],

                        'total' =>
                            $calculated['total'],

                        'sort_order' =>
                            $sortOrder,

                        'notes' =>
                            $this->nullableTrimmed(
                                $data['notes']
                                ?? null,
                            ),
                    ]);

                $this->recalculateLockedInvoice(
                    $invoice,
                );

                return $item->fresh();
            },
            3,
        );
    }

    /**
     * @param array{
     *     type: string,
     *     name: string,
     *     description?: string|null,
     *     sku?: string|null,
     *     unit?: string|null,
     *     quantity: string|int|float,
     *     unit_price: string|int|float,
     *     discount?: string|int|float,
     *     tax?: string|int|float,
     *     notes?: string|null
     * } $data
     */
    public function updateItem(
        int $businessId,
        int $invoiceId,
        int $invoiceItemId,
        array $data,
    ): InvoiceItem {
        return DB::transaction(
            function () use (
                $businessId,
                $invoiceId,
                $invoiceItemId,
                $data,
            ): InvoiceItem {
                $invoice = $this->lockedInvoice(
                    $businessId,
                    $invoiceId,
                );

                $this->ensureEditable(
                    $invoice,
                );

                $item = $this->lockedItem(
                    $businessId,
                    $invoice->id,
                    $invoiceItemId,
                );

                $calculated =
                    $this->calculateItem(
                        $data,
                    );

                $item->update([
                    'type' =>
                        $data['type'],

                    'name' =>
                        trim(
                            $data['name'],
                        ),

                    'description' =>
                        $this->nullableTrimmed(
                            $data['description']
                            ?? null,
                        ),

                    'sku' =>
                        $this->nullableTrimmed(
                            $data['sku']
                            ?? null,
                        ),

                    'unit' =>
                        $this->nullableTrimmed(
                            $data['unit']
                            ?? null,
                        ),

                    'quantity' =>
                        $calculated['quantity'],

                    'unit_price' =>
                        $calculated['unit_price'],

                    'subtotal' =>
                        $calculated['subtotal'],

                    'discount' =>
                        $calculated['discount'],

                    'tax' =>
                        $calculated['tax'],

                    'total' =>
                        $calculated['total'],

                    'notes' =>
                        $this->nullableTrimmed(
                            $data['notes']
                            ?? null,
                        ),
                ]);

                $this->recalculateLockedInvoice(
                    $invoice,
                );

                return $item->fresh();
            },
            3,
        );
    }

    public function removeItem(
        int $businessId,
        int $invoiceId,
        int $invoiceItemId,
    ): void {
        DB::transaction(
            function () use (
                $businessId,
                $invoiceId,
                $invoiceItemId,
            ): void {
                $invoice = $this->lockedInvoice(
                    $businessId,
                    $invoiceId,
                );

                $this->ensureEditable(
                    $invoice,
                );

                $item = $this->lockedItem(
                    $businessId,
                    $invoice->id,
                    $invoiceItemId,
                );

                $item->delete();

                $this->resequenceItems(
                    $businessId,
                    $invoice->id,
                );

                $this->recalculateLockedInvoice(
                    $invoice,
                );
            },
            3,
        );
    }

    public function refreshTotals(
        int $businessId,
        int $invoiceId,
    ): Invoice {
        return DB::transaction(
            function () use (
                $businessId,
                $invoiceId,
            ): Invoice {
                $invoice = $this->lockedInvoice(
                    $businessId,
                    $invoiceId,
                );

                $this->ensureEditable(
                    $invoice,
                );

                $this->recalculateLockedInvoice(
                    $invoice,
                );

                return $invoice->fresh();
            },
            3,
        );
    }

    private function lockedInvoice(
        int $businessId,
        int $invoiceId,
    ): Invoice {
        return Invoice::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->whereKey(
                $invoiceId,
            )
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockedItem(
        int $businessId,
        int $invoiceId,
        int $invoiceItemId,
    ): InvoiceItem {
        return InvoiceItem::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'invoice_id',
                $invoiceId,
            )
            ->whereKey(
                $invoiceItemId,
            )
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureEditable(
        Invoice $invoice,
    ): void {
        if (!$invoice->is_editable) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'Only draft invoices can be edited.',
            ]);
        }
    }

    /**
     * @param array{
     *     quantity: string|int|float,
     *     unit_price: string|int|float,
     *     discount?: string|int|float,
     *     tax?: string|int|float
     * } $data
     *
     * @return array{
     *     quantity: string,
     *     unit_price: string,
     *     subtotal: string,
     *     discount: string,
     *     tax: string,
     *     total: string
     * }
     */
    private function calculateItem(
        array $data,
    ): array {
        $quantity =
            $this->quantityToUnits(
                $data['quantity'],
                'quantity',
            );

        $unitPrice =
            $this->moneyToCents(
                $data['unit_price'],
                'unit_price',
            );

        $discount =
            $this->moneyToCents(
                $data['discount'] ?? 0,
                'discount',
            );

        $tax =
            $this->moneyToCents(
                $data['tax'] ?? 0,
                'tax',
            );

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' =>
                    'The quantity must be greater than zero.',
            ]);
        }

        if ($unitPrice < 0) {
            throw ValidationException::withMessages([
                'unit_price' =>
                    'The unit price cannot be negative.',
            ]);
        }

        if ($discount < 0) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The discount cannot be negative.',
            ]);
        }

        if ($tax < 0) {
            throw ValidationException::withMessages([
                'tax' =>
                    'The tax cannot be negative.',
            ]);
        }

        $subtotal = intdiv(
            ($quantity * $unitPrice) + 500,
            1000,
        );

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The discount cannot exceed the item subtotal.',
            ]);
        }

        $total =
            $subtotal -
            $discount +
            $tax;

        return [
            'quantity' =>
                $this->formatQuantity(
                    $quantity,
                ),

            'unit_price' =>
                $this->formatMoney(
                    $unitPrice,
                ),

            'subtotal' =>
                $this->formatMoney(
                    $subtotal,
                ),

            'discount' =>
                $this->formatMoney(
                    $discount,
                ),

            'tax' =>
                $this->formatMoney(
                    $tax,
                ),

            'total' =>
                $this->formatMoney(
                    $total,
                ),
        ];
    }

    private function recalculateLockedInvoice(
        Invoice $invoice,
    ): void {
        $items = InvoiceItem::query()
            ->where(
                'business_id',
                $invoice->business_id,
            )
            ->where(
                'invoice_id',
                $invoice->id,
            )
            ->lockForUpdate()
            ->get([
                'subtotal',
                'discount',
                'tax',
                'total',
            ]);

        $subtotal = 0;
        $itemDiscount = 0;
        $tax = 0;

        foreach ($items as $item) {
            $subtotal +=
                $this->moneyToCents(
                    $item->subtotal,
                    'subtotal',
                );

            $itemDiscount +=
                $this->moneyToCents(
                    $item->discount,
                    'discount',
                );

            $tax +=
                $this->moneyToCents(
                    $item->tax,
                    'tax',
                );
        }

        $invoiceDiscount =
            $this->moneyToCents(
                $invoice->discount,
                'discount',
            );

        $netBeforeInvoiceDiscount =
            $subtotal -
            $itemDiscount +
            $tax;

        if (
            $invoiceDiscount >
            $netBeforeInvoiceDiscount
        ) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The invoice discount cannot exceed the invoice amount.',
            ]);
        }

        $total =
            $netBeforeInvoiceDiscount -
            $invoiceDiscount;

        $paidAmount =
            $this->moneyToCents(
                $invoice->paid_amount,
                'paid_amount',
            );

        $balanceDue = max(
            0,
            $total - $paidAmount,
        );

        $invoice->update([
            'subtotal' =>
                $this->formatMoney(
                    $subtotal,
                ),

            'tax' =>
                $this->formatMoney(
                    $tax,
                ),

            'total' =>
                $this->formatMoney(
                    $total,
                ),

            'balance_due' =>
                $this->formatMoney(
                    $balanceDue,
                ),
        ]);
    }

    private function resequenceItems(
        int $businessId,
        int $invoiceId,
    ): void {
        $items = InvoiceItem::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->where(
                'invoice_id',
                $invoiceId,
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach (
            $items as $index => $item
        ) {
            $sortOrder = $index + 1;

            if (
                $item->sort_order ===
                $sortOrder
            ) {
                continue;
            }

            $item->update([
                'sort_order' =>
                    $sortOrder,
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