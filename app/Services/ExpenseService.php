<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ExpenseService
{
    /**
     * @param array{
     *     expense_category_id: int,
     *     supplier_id?: int|null,
     *     amount: string|int|float,
     *     expense_date: string,
     *     payee_name?: string|null,
     *     payment_method: string,
     *     transaction_reference?: string|null,
     *     description: string,
     *     notes?: string|null
     * } $data
     */
    public function createExpense(
        int $businessId,
        int $createdBy,
        array $data,
        ?UploadedFile $receipt = null,
    ): Expense {
        $receiptPath = null;

        try {
            if ($receipt !== null) {
                $receiptPath = $this->storeReceipt(
                    $businessId,
                    $receipt,
                );
            }

            return DB::transaction(
                function () use (
                    $businessId,
                    $createdBy,
                    $data,
                    $receipt,
                    $receiptPath,
                ): Expense {
                    $business = $this->business(
                        $businessId,
                    );

                    $category = $this->expenseCategory(
                        businessId: $businessId,
                        categoryId: (int) $data['expense_category_id'],
                    );

                    $supplier = $this->tenantSupplier(
                        businessId: $businessId,
                        supplierId: isset($data['supplier_id'])
                            ? (int) $data['supplier_id']
                            : null,
                    );

                    $amount = $this->moneyToCents(
                        $data['amount'] ?? 0,
                    );

                    if ($amount <= 0) {
                        throw ValidationException::withMessages([
                            'amount' =>
                                'The expense amount must be greater than zero.',
                        ]);
                    }

                    $description = trim(
                        (string) ($data['description'] ?? ''),
                    );

                    if ($description === '') {
                        throw ValidationException::withMessages([
                            'description' =>
                                'Enter the expense description.',
                        ]);
                    }

                    $paymentMethod = $this->paymentMethod(
                        $data['payment_method'] ?? '',
                    );

                    $payeeName = $this->nullableTrimmed(
                        $data['payee_name'] ?? null,
                    );

                    if (
                        $payeeName === null &&
                        $supplier !== null
                    ) {
                        $payeeName = $supplier->name;
                    }

                    $expense = Expense::query()->create([
                        'business_id' => $businessId,
                        'expense_category_id' => $category->id,
                        'supplier_id' => $supplier?->id,
                        'created_by' => $createdBy,
                        'voided_by' => null,

                        'expense_number' =>
                            $this->generateExpenseNumber(
                                $businessId,
                            ),

                        'status' => Expense::STATUS_RECORDED,

                        'currency' => $this->businessCurrency(
                            $business,
                        ),

                        'amount' => $this->formatMoney(
                            $amount,
                        ),

                        'expense_date' => $data['expense_date'],

                        'category_name' => $category->name,
                        'supplier_name' => $supplier?->name,
                        'payee_name' => $payeeName,

                        'payment_method' => $paymentMethod,

                        'transaction_reference' =>
                            $this->nullableTrimmed(
                                $data['transaction_reference'] ?? null,
                            ),

                        'description' => $description,

                        'notes' => $this->nullableTrimmed(
                            $data['notes'] ?? null,
                        ),

                        'receipt_path' => $receiptPath,

                        'receipt_original_name' => $receipt !== null
                            ? $this->receiptOriginalName($receipt)
                            : null,

                        'voided_at' => null,
                        'void_reason' => null,
                    ]);

                    return $expense->fresh([
                        'category',
                        'supplier',
                        'creator',
                    ]);
                },
                3,
            );
        } catch (Throwable $exception) {
            if ($receiptPath !== null) {
                Storage::disk('public')->delete(
                    $receiptPath,
                );
            }

            throw $exception;
        }
    }

    /**
     * @param array{
     *     expense_category_id: int,
     *     supplier_id?: int|null,
     *     amount: string|int|float,
     *     expense_date: string,
     *     payee_name?: string|null,
     *     payment_method: string,
     *     transaction_reference?: string|null,
     *     description: string,
     *     notes?: string|null
     * } $data
     */
    public function updateExpense(
        int $businessId,
        int $expenseId,
        array $data,
        ?UploadedFile $receipt = null,
        bool $removeReceipt = false,
    ): Expense {
        $newReceiptPath = null;
        $oldReceiptPath = null;
        $shouldDeleteOldReceipt = false;

        try {
            if ($receipt !== null) {
                $newReceiptPath = $this->storeReceipt(
                    $businessId,
                    $receipt,
                );
            }

            $expense = DB::transaction(
                function () use (
                    $businessId,
                    $expenseId,
                    $data,
                    $receipt,
                    $newReceiptPath,
                    $removeReceipt,
                    &$oldReceiptPath,
                    &$shouldDeleteOldReceipt,
                ): Expense {
                    $expense = $this->lockedExpense(
                        $businessId,
                        $expenseId,
                    );

                    $this->ensureEditable(
                        $expense,
                    );

                    $category = $this->expenseCategory(
                        businessId: $businessId,
                        categoryId: (int) $data['expense_category_id'],
                        currentCategoryId:
                            $expense->expense_category_id,
                    );

                    $supplier = $this->tenantSupplier(
                        businessId: $businessId,
                        supplierId: isset($data['supplier_id'])
                            ? (int) $data['supplier_id']
                            : null,
                    );

                    $amount = $this->moneyToCents(
                        $data['amount'] ?? 0,
                    );

                    if ($amount <= 0) {
                        throw ValidationException::withMessages([
                            'amount' =>
                                'The expense amount must be greater than zero.',
                        ]);
                    }

                    $description = trim(
                        (string) ($data['description'] ?? ''),
                    );

                    if ($description === '') {
                        throw ValidationException::withMessages([
                            'description' =>
                                'Enter the expense description.',
                        ]);
                    }

                    $paymentMethod = $this->paymentMethod(
                        $data['payment_method'] ?? '',
                    );

                    $payeeName = $this->nullableTrimmed(
                        $data['payee_name'] ?? null,
                    );

                    if (
                        $payeeName === null &&
                        $supplier !== null
                    ) {
                        $payeeName = $supplier->name;
                    }

                    $receiptPath = $expense->receipt_path;

                    $receiptOriginalName =
                        $expense->receipt_original_name;

                    if ($receipt !== null) {
                        $oldReceiptPath = $expense->receipt_path;

                        $shouldDeleteOldReceipt = filled(
                            $oldReceiptPath,
                        );

                        $receiptPath = $newReceiptPath;

                        $receiptOriginalName =
                            $this->receiptOriginalName(
                                $receipt,
                            );
                    } elseif ($removeReceipt) {
                        $oldReceiptPath = $expense->receipt_path;

                        $shouldDeleteOldReceipt = filled(
                            $oldReceiptPath,
                        );

                        $receiptPath = null;
                        $receiptOriginalName = null;
                    }

                    $expense->update([
                        'expense_category_id' => $category->id,
                        'supplier_id' => $supplier?->id,

                        'amount' => $this->formatMoney(
                            $amount,
                        ),

                        'expense_date' => $data['expense_date'],

                        'category_name' => $category->name,
                        'supplier_name' => $supplier?->name,
                        'payee_name' => $payeeName,

                        'payment_method' => $paymentMethod,

                        'transaction_reference' =>
                            $this->nullableTrimmed(
                                $data['transaction_reference'] ?? null,
                            ),

                        'description' => $description,

                        'notes' => $this->nullableTrimmed(
                            $data['notes'] ?? null,
                        ),

                        'receipt_path' => $receiptPath,

                        'receipt_original_name' =>
                            $receiptOriginalName,
                    ]);

                    return $expense->fresh([
                        'category',
                        'supplier',
                        'creator',
                    ]);
                },
                3,
            );

            if (
                $shouldDeleteOldReceipt &&
                $oldReceiptPath !== null
            ) {
                Storage::disk('public')->delete(
                    $oldReceiptPath,
                );
            }

            return $expense;
        } catch (Throwable $exception) {
            if ($newReceiptPath !== null) {
                Storage::disk('public')->delete(
                    $newReceiptPath,
                );
            }

            throw $exception;
        }
    }

    public function voidExpense(
        int $businessId,
        int $expenseId,
        int $voidedBy,
        string $reason,
    ): Expense {
        return DB::transaction(
            function () use (
                $businessId,
                $expenseId,
                $voidedBy,
                $reason,
            ): Expense {
                $expense = $this->lockedExpense(
                    $businessId,
                    $expenseId,
                );

                $this->ensureEditable(
                    $expense,
                );

                $voidReason = trim(
                    $reason,
                );

                if ($voidReason === '') {
                    throw ValidationException::withMessages([
                        'void_reason' =>
                            'Enter a reason for voiding the expense.',
                    ]);
                }

                $expense->update([
                    'status' => Expense::STATUS_VOIDED,
                    'voided_by' => $voidedBy,
                    'voided_at' => now(),
                    'void_reason' => $voidReason,
                ]);

                return $expense->fresh([
                    'category',
                    'supplier',
                    'creator',
                    'voider',
                ]);
            },
            3,
        );
    }

    private function business(int $businessId): Business
    {
        return Business::query()
            ->whereKey($businessId)
            ->firstOrFail();
    }

    private function expenseCategory(
        int $businessId,
        int $categoryId,
        ?int $currentCategoryId = null,
    ): ExpenseCategory {
        return ExpenseCategory::query()
            ->forBusiness($businessId)
            ->whereKey($categoryId)
            ->where(
                function (Builder $query) use (
                    $currentCategoryId,
                ): void {
                    $query->where(
                        'status',
                        ExpenseCategory::STATUS_ACTIVE,
                    );

                    if ($currentCategoryId !== null) {
                        $query->orWhereKey(
                            $currentCategoryId,
                        );
                    }
                },
            )
            ->firstOrFail();
    }

    private function tenantSupplier(
        int $businessId,
        ?int $supplierId,
    ): ?Supplier {
        if ($supplierId === null) {
            return null;
        }

        return Supplier::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->whereKey($supplierId)
            ->firstOrFail();
    }

    private function lockedExpense(
        int $businessId,
        int $expenseId,
    ): Expense {
        return Expense::query()
            ->forBusiness($businessId)
            ->whereKey($expenseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureEditable(Expense $expense): void
    {
        if (
            $expense->status !==
            Expense::STATUS_RECORDED
        ) {
            throw ValidationException::withMessages([
                'expense' =>
                    'Only recorded expenses can be modified.',
            ]);
        }
    }

    private function paymentMethod(mixed $paymentMethod): string
    {
        $paymentMethod = trim(
            (string) $paymentMethod,
        );

        if (
            !in_array(
                $paymentMethod,
                Expense::PAYMENT_METHODS,
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'payment_method' =>
                    'The selected payment method is invalid.',
            ]);
        }

        return $paymentMethod;
    }

    private function businessCurrency(Business $business): string
    {
        $currency = $business->currency;

        if ($currency instanceof BackedEnum) {
            return (string) $currency->value;
        }

        return (string) $currency;
    }

    private function generateExpenseNumber(
        int $businessId,
    ): string {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $expenseNumber = sprintf(
                'EXP-%s-%s',
                now()->format('Ymd'),
                Str::upper(
                    Str::random(8),
                ),
            );

            $exists = Expense::query()
                ->forBusiness($businessId)
                ->where(
                    'expense_number',
                    $expenseNumber,
                )
                ->exists();

            if (!$exists) {
                return $expenseNumber;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique expense number.',
        );
    }

    private function storeReceipt(
        int $businessId,
        UploadedFile $receipt,
    ): string {
        $path = $receipt->store(
            sprintf(
                'businesses/%d/expenses/%s/%s',
                $businessId,
                now()->format('Y'),
                now()->format('m'),
            ),
            'public',
        );

        if ($path === false) {
            throw new RuntimeException(
                'Unable to store the expense receipt.',
            );
        }

        return $path;
    }

    private function receiptOriginalName(
        UploadedFile $receipt,
    ): string {
        return Str::limit(
            $receipt->getClientOriginalName(),
            255,
            '',
        );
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
                    'The expense amount may contain up to two decimal places.',
            ]);
        }

        [$whole, $fraction] = array_pad(
            explode(
                '.',
                $normalized,
                2,
            ),
            2,
            '',
        );

        $fraction = str_pad(
            $fraction,
            2,
            '0',
        );

        return (
            ((int) $whole * 100) +
            (int) $fraction
        );
    }

    private function formatMoney(int $cents): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($cents, 100),
            $cents % 100,
        );
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (!filled($value)) {
            return null;
        }

        return trim(
            (string) $value,
        );
    }
}