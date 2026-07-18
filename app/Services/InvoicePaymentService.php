<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class InvoicePaymentService
{
    /**
     * @param array{
     *     payment_method: string,
     *     amount: string|int|float,
     *     transaction_reference?: string|null,
     *     paid_at?: string|null,
     *     notes?: string|null
     * } $data
     */
    public function recordPayment(
        int $businessId,
        int $invoiceId,
        int $receivedBy,
        array $data,
    ): InvoicePayment {
        return DB::transaction(
            function () use (
                $businessId,
                $invoiceId,
                $receivedBy,
                $data,
            ): InvoicePayment {
                $invoice = $this->lockedInvoice(
                    $businessId,
                    $invoiceId,
                );

                $this->ensurePayable(
                    $invoice,
                );

                $paymentMethod = (string) (
                    $data['payment_method'] ?? ''
                );

                if (
                    !in_array(
                        $paymentMethod,
                        InvoicePayment::PAYMENT_METHODS,
                        true,
                    )
                ) {
                    throw ValidationException::withMessages([
                        'payment_method' =>
                            'The selected payment method is invalid.',
                    ]);
                }

                $amount = $this->moneyToCents(
                    $data['amount'] ?? 0,
                    'amount',
                );

                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' =>
                            'The payment amount must be greater than zero.',
                    ]);
                }

                $balanceDue = $this->moneyToCents(
                    $invoice->balance_due,
                    'amount',
                );

                if ($balanceDue <= 0) {
                    throw ValidationException::withMessages([
                        'amount' =>
                            'This invoice does not have an outstanding balance.',
                    ]);
                }

                if ($amount > $balanceDue) {
                    throw ValidationException::withMessages([
                        'amount' =>
                            sprintf(
                                'The payment cannot exceed the outstanding balance of %s %s.',
                                $invoice->currency,
                                $this->formatMoney(
                                    $balanceDue,
                                ),
                            ),
                    ]);
                }

                $payment = InvoicePayment::query()
                    ->create([
                        'business_id' =>
                            $businessId,

                        'invoice_id' =>
                            $invoice->id,

                        'received_by' =>
                            $receivedBy,

                        'voided_by' =>
                            null,

                        'payment_number' =>
                            $this->generatePaymentNumber(
                                $businessId,
                            ),

                        'status' =>
                            InvoicePayment::STATUS_COMPLETED,

                        'payment_method' =>
                            $paymentMethod,

                        'currency' =>
                            $invoice->currency,

                        'amount' =>
                            $this->formatMoney(
                                $amount,
                            ),

                        'transaction_reference' =>
                            $this->nullableTrimmed(
                                $data[
                                    'transaction_reference'
                                ] ?? null,
                            ),

                        'paid_at' =>
                            $data['paid_at']
                            ?? now(),

                        'voided_at' =>
                            null,

                        'void_reason' =>
                            null,

                        'notes' =>
                            $this->nullableTrimmed(
                                $data['notes']
                                ?? null,
                            ),
                    ]);

                $this->refreshInvoicePaymentState(
                    $invoice,
                );

                return $payment->fresh([
                    'receiver',
                ]);
            },
            3,
        );
    }

    public function voidPayment(
        int $businessId,
        int $invoiceId,
        int $paymentId,
        int $voidedBy,
        string $reason,
    ): InvoicePayment {
        return DB::transaction(
            function () use (
                $businessId,
                $invoiceId,
                $paymentId,
                $voidedBy,
                $reason,
            ): InvoicePayment {
                $invoice = $this->lockedInvoice(
                    $businessId,
                    $invoiceId,
                );

                if (
                    !in_array(
                        $invoice->status,
                        [
                            Invoice::STATUS_ISSUED,
                            Invoice::STATUS_PARTIALLY_PAID,
                            Invoice::STATUS_PAID,
                        ],
                        true,
                    )
                ) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'Payments cannot be voided for this invoice.',
                    ]);
                }

                $payment = InvoicePayment::query()
                    ->where(
                        'business_id',
                        $businessId,
                    )
                    ->where(
                        'invoice_id',
                        $invoice->id,
                    )
                    ->whereKey(
                        $paymentId,
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $payment->status !==
                    InvoicePayment::STATUS_COMPLETED
                ) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'Only completed payments can be voided.',
                    ]);
                }

                $voidReason = trim($reason);

                if ($voidReason === '') {
                    throw ValidationException::withMessages([
                        'void_reason' =>
                            'Enter a reason for voiding the payment.',
                    ]);
                }

                $payment->update([
                    'status' =>
                        InvoicePayment::STATUS_VOIDED,

                    'voided_by' =>
                        $voidedBy,

                    'voided_at' =>
                        now(),

                    'void_reason' =>
                        $voidReason,
                ]);

                $this->refreshInvoicePaymentState(
                    $invoice,
                );

                return $payment->fresh([
                    'receiver',
                    'voider',
                ]);
            },
            3,
        );
    }

    public function refreshInvoice(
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

                $this->refreshInvoicePaymentState(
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

    private function ensurePayable(
        Invoice $invoice,
    ): void {
        if (
            !in_array(
                $invoice->status,
                [
                    Invoice::STATUS_ISSUED,
                    Invoice::STATUS_PARTIALLY_PAID,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'Only issued or partially paid invoices can receive payments.',
            ]);
        }

        if (
            $this->moneyToCents(
                $invoice->balance_due,
                'invoice',
            ) <= 0
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'This invoice does not have an outstanding balance.',
            ]);
        }
    }

    private function refreshInvoicePaymentState(
        Invoice $invoice,
    ): void {
        if (
            !in_array(
                $invoice->status,
                [
                    Invoice::STATUS_ISSUED,
                    Invoice::STATUS_PARTIALLY_PAID,
                    Invoice::STATUS_PAID,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The payment state cannot be recalculated for this invoice.',
            ]);
        }

        $payments = InvoicePayment::query()
            ->where(
                'business_id',
                $invoice->business_id,
            )
            ->where(
                'invoice_id',
                $invoice->id,
            )
            ->where(
                'status',
                InvoicePayment::STATUS_COMPLETED,
            )
            ->lockForUpdate()
            ->get([
                'amount',
                'paid_at',
            ]);

        $paidAmount = 0;
        $latestPaidAt = null;

        foreach ($payments as $payment) {
            $paidAmount +=
                $this->moneyToCents(
                    $payment->amount,
                    'payment',
                );

            if (
                $payment->paid_at !== null &&
                (
                    $latestPaidAt === null ||
                    $payment->paid_at->greaterThan(
                        $latestPaidAt,
                    )
                )
            ) {
                $latestPaidAt =
                    $payment->paid_at;
            }
        }

        $invoiceTotal =
            $this->moneyToCents(
                $invoice->total,
                'invoice',
            );

        if ($paidAmount > $invoiceTotal) {
            throw new RuntimeException(
                'Completed invoice payments exceed the invoice total.',
            );
        }

        $balanceDue =
            $invoiceTotal -
            $paidAmount;

        if ($paidAmount === 0) {
            $status =
                Invoice::STATUS_ISSUED;

            $invoicePaidAt = null;
        } elseif ($balanceDue === 0) {
            $status =
                Invoice::STATUS_PAID;

            $invoicePaidAt =
                $latestPaidAt ?? now();
        } else {
            $status =
                Invoice::STATUS_PARTIALLY_PAID;

            $invoicePaidAt = null;
        }

        $invoice->update([
            'status' =>
                $status,

            'paid_amount' =>
                $this->formatMoney(
                    $paidAmount,
                ),

            'balance_due' =>
                $this->formatMoney(
                    $balanceDue,
                ),

            'paid_at' =>
                $invoicePaidAt,
        ]);
    }

    private function generatePaymentNumber(
        int $businessId,
    ): string {
        for (
            $attempt = 0;
            $attempt < 20;
            $attempt++
        ) {
            $paymentNumber = sprintf(
                'PAY-%s-%s',
                now()->format('Ymd'),
                Str::upper(
                    Str::random(8),
                ),
            );

            $exists = InvoicePayment::query()
                ->where(
                    'business_id',
                    $businessId,
                )
                ->where(
                    'payment_number',
                    $paymentNumber,
                )
                ->exists();

            if (!$exists) {
                return $paymentNumber;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique payment number.',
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
                    'An invalid monetary value was provided.',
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