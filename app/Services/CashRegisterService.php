<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CashRegisterSession;
use App\Models\CashRegisterTransaction;
use App\Models\Expense;
use App\Models\InvoicePayment;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CashRegisterService
{
    /**
     * @param array{
     *     opening_balance: string|int|float,
     *     opened_at?: string|null,
     *     opening_notes?: string|null
     * } $data
     */
    public function openSession(
        int $businessId,
        int $openedBy,
        array $data,
    ): CashRegisterSession {
        return DB::transaction(
            function () use (
                $businessId,
                $openedBy,
                $data,
            ): CashRegisterSession {
                $business = Business::query()
                    ->whereKey($businessId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingSession = CashRegisterSession::query()
                    ->forBusiness($businessId)
                    ->open()
                    ->lockForUpdate()
                    ->first();

                if ($existingSession !== null) {
                    throw ValidationException::withMessages([
                        'register' =>
                            'A cash register session is already open.',
                    ]);
                }

                $openingBalance = $this->moneyToCents(
                    $data['opening_balance'] ?? 0,
                    'opening_balance',
                );

                if ($openingBalance < 0) {
                    throw ValidationException::withMessages([
                        'opening_balance' =>
                            'The opening balance cannot be negative.',
                    ]);
                }

                $openedAt = $this->dateTime(
                    $data['opened_at'] ?? null,
                    'opened_at',
                );

                if ($openedAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'opened_at' =>
                            'The opening time cannot be in the future.',
                    ]);
                }

                $session = CashRegisterSession::query()->create([
                    'business_id' => $businessId,
                    'opened_by' => $openedBy,
                    'closed_by' => null,

                    'session_number' =>
                        $this->generateSessionNumber(
                            $businessId,
                        ),

                    'status' =>
                        CashRegisterSession::STATUS_OPEN,

                    'open_session_key' =>
                        CashRegisterSession::STATUS_OPEN,

                    'currency' =>
                        $this->businessCurrency($business),

                    'opening_balance' =>
                        $this->formatMoney(
                            $openingBalance,
                        ),

                    'cash_in_total' => '0.00',
                    'cash_out_total' => '0.00',

                    'expected_closing_balance' =>
                        $this->formatMoney(
                            $openingBalance,
                        ),

                    'actual_closing_balance' => null,
                    'closing_variance' => null,
                    'opened_at' => $openedAt,
                    'closed_at' => null,

                    'opening_notes' =>
                        $this->nullableTrimmed(
                            $data['opening_notes'] ?? null,
                        ),

                    'closing_notes' => null,
                ]);

                return $session->fresh([
                    'opener',
                ]);
            },
            3,
        );
    }

    /**
     * @param array{
     *     actual_closing_balance: string|int|float,
     *     closed_at?: string|null,
     *     closing_notes?: string|null
     * } $data
     */
    public function closeSession(
        int $businessId,
        int $sessionId,
        int $closedBy,
        array $data,
    ): CashRegisterSession {
        return DB::transaction(
            function () use (
                $businessId,
                $sessionId,
                $closedBy,
                $data,
            ): CashRegisterSession {
                $session = $this->lockedSession(
                    $businessId,
                    $sessionId,
                );

                $this->ensureOpen($session);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                $actualClosingBalance = $this->moneyToCents(
                    $data['actual_closing_balance'] ?? 0,
                    'actual_closing_balance',
                );

                if ($actualClosingBalance < 0) {
                    throw ValidationException::withMessages([
                        'actual_closing_balance' =>
                            'The actual closing balance cannot be negative.',
                    ]);
                }

                $closedAt = $this->dateTime(
                    $data['closed_at'] ?? null,
                    'closed_at',
                );

                if ($closedAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'closed_at' =>
                            'The closing time cannot be in the future.',
                    ]);
                }

                if (
                    $session->opened_at !== null &&
                    $closedAt->lt($session->opened_at)
                ) {
                    throw ValidationException::withMessages([
                        'closed_at' =>
                            'The closing time cannot be earlier than the opening time.',
                    ]);
                }

                $expectedClosingBalance = $this->moneyToCents(
                    $session->expected_closing_balance,
                    'actual_closing_balance',
                );

                $closingVariance =
                    $actualClosingBalance -
                    $expectedClosingBalance;

                $session->update([
                    'closed_by' => $closedBy,
                    'status' =>
                        CashRegisterSession::STATUS_CLOSED,

                    'open_session_key' => null,

                    'actual_closing_balance' =>
                        $this->formatMoney(
                            $actualClosingBalance,
                        ),

                    'closing_variance' =>
                        $this->formatMoney(
                            $closingVariance,
                        ),

                    'closed_at' => $closedAt,

                    'closing_notes' =>
                        $this->nullableTrimmed(
                            $data['closing_notes'] ?? null,
                        ),
                ]);

                return $session->fresh([
                    'opener',
                    'closer',
                ]);
            },
            3,
        );
    }

    /**
     * @param array{
     *     direction: string,
     *     amount: string|int|float,
     *     occurred_at?: string|null,
     *     description: string,
     *     reference?: string|null,
     *     notes?: string|null
     * } $data
     */
    public function createManualTransaction(
        int $businessId,
        int $sessionId,
        int $createdBy,
        array $data,
    ): CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $businessId,
                $sessionId,
                $createdBy,
                $data,
            ): CashRegisterTransaction {
                $session = $this->lockedSession(
                    $businessId,
                    $sessionId,
                );

                $this->ensureOpen($session);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                $direction = $this->direction(
                    $data['direction'] ?? '',
                );

                $amount = $this->moneyToCents(
                    $data['amount'] ?? 0,
                    'amount',
                );

                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' =>
                            'The transaction amount must be greater than zero.',
                    ]);
                }

                if (
                    $direction ===
                    CashRegisterTransaction::DIRECTION_CASH_OUT
                ) {
                    $availableBalance = $this->moneyToCents(
                        $session->expected_closing_balance,
                        'amount',
                    );

                    if ($amount > $availableBalance) {
                        throw ValidationException::withMessages([
                            'amount' =>
                                'The cash-out amount cannot exceed the current expected cash balance.',
                        ]);
                    }
                }

                $occurredAt = $this->dateTime(
                    $data['occurred_at'] ?? null,
                    'occurred_at',
                );

                if ($occurredAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'occurred_at' =>
                            'The transaction time cannot be in the future.',
                    ]);
                }

                if (
                    $session->opened_at !== null &&
                    $occurredAt->lt($session->opened_at)
                ) {
                    throw ValidationException::withMessages([
                        'occurred_at' =>
                            'The transaction time cannot be earlier than the register opening time.',
                    ]);
                }

                $description = trim(
                    (string) ($data['description'] ?? ''),
                );

                if ($description === '') {
                    throw ValidationException::withMessages([
                        'description' =>
                            'Enter the transaction description.',
                    ]);
                }

                $transaction =
                    CashRegisterTransaction::query()->create([
                        'business_id' => $businessId,

                        'cash_register_session_id' =>
                            $session->id,

                        'invoice_payment_id' => null,
                        'expense_id' => null,
                        'created_by' => $createdBy,
                        'voided_by' => null,

                        'transaction_number' =>
                            $this->generateTransactionNumber(
                                $businessId,
                            ),

                        'status' =>
                            CashRegisterTransaction::STATUS_RECORDED,

                        'direction' => $direction,

                        'source' =>
                            CashRegisterTransaction::SOURCE_MANUAL,

                        'currency' => $session->currency,

                        'amount' =>
                            $this->formatMoney($amount),

                        'occurred_at' => $occurredAt,
                        'description' => $description,

                        'reference' =>
                            $this->nullableTrimmed(
                                $data['reference'] ?? null,
                            ),

                        'notes' =>
                            $this->nullableTrimmed(
                                $data['notes'] ?? null,
                            ),

                        'voided_at' => null,
                        'void_reason' => null,
                    ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                ]);
            },
            3,
        );
    }

    public function voidManualTransaction(
        int $businessId,
        int $sessionId,
        int $transactionId,
        int $voidedBy,
        string $reason,
    ): CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $businessId,
                $sessionId,
                $transactionId,
                $voidedBy,
                $reason,
            ): CashRegisterTransaction {
                $session = $this->lockedSession(
                    $businessId,
                    $sessionId,
                );

                $this->ensureOpen($session);

                $transaction = CashRegisterTransaction::query()
                    ->forBusiness($businessId)
                    ->forSession($session->id)
                    ->whereKey($transactionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $transaction->status !==
                    CashRegisterTransaction::STATUS_RECORDED
                ) {
                    throw ValidationException::withMessages([
                        'transaction' =>
                            'Only recorded transactions can be voided.',
                    ]);
                }

                if (
                    $transaction->source !==
                    CashRegisterTransaction::SOURCE_MANUAL
                ) {
                    throw ValidationException::withMessages([
                        'transaction' =>
                            'Linked transactions must be reversed through their original module.',
                    ]);
                }

                $voidReason = trim($reason);

                if ($voidReason === '') {
                    throw ValidationException::withMessages([
                        'void_reason' =>
                            'Enter a reason for voiding the transaction.',
                    ]);
                }

                $transaction->update([
                    'status' =>
                        CashRegisterTransaction::STATUS_VOIDED,

                    'voided_by' => $voidedBy,
                    'voided_at' => now(),
                    'void_reason' => $voidReason,
                ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                    'voider',
                ]);
            },
            3,
        );
    }

    public function refreshSession(
        int $businessId,
        int $sessionId,
    ): CashRegisterSession {
        return DB::transaction(
            function () use (
                $businessId,
                $sessionId,
            ): CashRegisterSession {
                $session = $this->lockedSession(
                    $businessId,
                    $sessionId,
                );

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $session->fresh([
                    'opener',
                    'closer',
                ]);
            },
            3,
        );
    }

    public function recordInvoicePayment(
        InvoicePayment $invoicePayment,
        User $user,
    ): CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $invoicePayment,
                $user,
            ): CashRegisterTransaction {
                $payment = InvoicePayment::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey($invoicePayment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($payment->payment_method !== 'cash') {
                    throw ValidationException::withMessages([
                        'payment_method' => [
                            'Only cash payments can be recorded in the cash register.',
                        ],
                    ]);
                }

                $existingTransaction =
                    CashRegisterTransaction::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'invoice_payment_id',
                            $payment->id,
                        )
                        ->lockForUpdate()
                        ->first();

                if ($existingTransaction) {
                    return $existingTransaction;
                }

                $session = CashRegisterSession::query()
                    ->forBusiness(
                        (int) $user->business_id,
                    )
                    ->open()
                    ->lockForUpdate()
                    ->first();

                if (!$session) {
                    throw ValidationException::withMessages([
                        'payment_method' => [
                            'Open a cash register session before recording a cash payment.',
                        ],
                    ]);
                }

                $amount = $this->moneyToCents(
                    $payment->amount,
                    'amount',
                );

                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' =>
                            'The payment amount must be greater than zero.',
                    ]);
                }

                $occurredAt = $this->dateTime(
                    $payment->paid_at,
                    'paid_at',
                );

                if ($occurredAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'paid_at' =>
                            'The payment time cannot be in the future.',
                    ]);
                }

                if (
                    $session->opened_at !== null &&
                    $occurredAt->lt($session->opened_at)
                ) {
                    throw ValidationException::withMessages([
                        'paid_at' =>
                            'The cash payment time cannot be earlier than the register opening time.',
                    ]);
                }

                $payment->loadMissing([
                    'invoice:id,business_id,invoice_number',
                ]);

                $invoiceNumber =
                    $payment->invoice?->invoice_number
                    ?? (string) $payment->invoice_id;

                $transaction =
                    CashRegisterTransaction::query()
                        ->create([
                            'business_id' =>
                                $user->business_id,

                            'cash_register_session_id' =>
                                $session->id,

                            'invoice_payment_id' =>
                                $payment->id,

                            'expense_id' => null,

                            'transaction_number' =>
                                $this->generateTransactionNumber(
                                    $user->business_id,
                                ),

                            'status' =>
                                CashRegisterTransaction::STATUS_RECORDED,

                            'direction' =>
                                CashRegisterTransaction::DIRECTION_CASH_IN,

                            'source' =>
                                CashRegisterTransaction::SOURCE_INVOICE_PAYMENT,

                            'currency' =>
                                $session->currency,

                            'amount' =>
                                $this->formatMoney(
                                    $amount,
                                ),

                            'occurred_at' =>
                                $occurredAt,

                            'description' =>
                                "Cash payment received for invoice {$invoiceNumber}.",

                            'reference' =>
                                $payment->payment_number,

                            'notes' =>
                                $payment->notes,

                            'created_by' =>
                                $user->id,

                            'voided_by' => null,
                            'voided_at' => null,
                            'void_reason' => null,
                        ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                    'invoicePayment',
                ]);
            },
            3,
        );
    }

    public function reverseInvoicePayment(
        InvoicePayment $invoicePayment,
        User $user,
        string $reason,
    ): ?CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $invoicePayment,
                $user,
                $reason,
            ): ?CashRegisterTransaction {
                $payment = InvoicePayment::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey($invoicePayment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $voidReason = trim($reason);

                if ($voidReason === '') {
                    throw ValidationException::withMessages([
                        'void_reason' =>
                            'Enter a reason for reversing the invoice payment.',
                    ]);
                }

                $transaction =
                    CashRegisterTransaction::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'invoice_payment_id',
                            $payment->id,
                        )
                        ->where(
                            'source',
                            CashRegisterTransaction::SOURCE_INVOICE_PAYMENT,
                        )
                        ->lockForUpdate()
                        ->first();

                if (
                    !$transaction ||
                    $transaction->status ===
                        CashRegisterTransaction::STATUS_VOIDED
                ) {
                    return $transaction;
                }

                $session = CashRegisterSession::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey(
                        $transaction
                            ->cash_register_session_id,
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $transaction->update([
                    'status' =>
                        CashRegisterTransaction::STATUS_VOIDED,

                    'voided_by' =>
                        $user->id,

                    'voided_at' =>
                        now(),

                    'void_reason' =>
                        $voidReason,
                ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                    'voider',
                    'invoicePayment',
                ]);
            },
            3,
        );
    }

    public function recordExpensePayment(
        Expense $expense,
        User $user,
    ): CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $expense,
                $user,
            ): CashRegisterTransaction {
                $expenseRecord = Expense::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey($expense->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($expenseRecord->payment_method !== Expense::PAYMENT_METHOD_CASH) {
                    throw ValidationException::withMessages([
                        'payment_method' => [
                            'Only cash expenses can be recorded in the cash register.',
                        ],
                    ]);
                }

                $existingTransaction =
                    CashRegisterTransaction::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'expense_id',
                            $expenseRecord->id,
                        )
                        ->lockForUpdate()
                        ->first();

                if ($existingTransaction) {
                    return $existingTransaction;
                }

                $session = CashRegisterSession::query()
                    ->forBusiness(
                        (int) $user->business_id,
                    )
                    ->open()
                    ->lockForUpdate()
                    ->first();

                if (!$session) {
                    throw ValidationException::withMessages([
                        'payment_method' => [
                            'Open a cash register session before recording a cash expense.',
                        ],
                    ]);
                }

                $amount = $this->moneyToCents(
                    $expenseRecord->amount,
                    'amount',
                );

                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' =>
                            'The expense amount must be greater than zero.',
                    ]);
                }

                $occurredAt = now();

                $transaction =
                    CashRegisterTransaction::query()
                        ->create([
                            'business_id' =>
                                $user->business_id,

                            'cash_register_session_id' =>
                                $session->id,

                            'invoice_payment_id' => null,

                            'expense_id' =>
                                $expenseRecord->id,

                            'transaction_number' =>
                                $this->generateTransactionNumber(
                                    $user->business_id,
                                ),

                            'status' =>
                                CashRegisterTransaction::STATUS_RECORDED,

                            'direction' =>
                                CashRegisterTransaction::DIRECTION_CASH_OUT,

                            'source' =>
                                CashRegisterTransaction::SOURCE_EXPENSE,

                            'currency' =>
                                $session->currency,

                            'amount' =>
                                $this->formatMoney(
                                    $amount,
                                ),

                            'occurred_at' =>
                                $occurredAt,

                            'description' =>
                                "Cash paid for expense {$expenseRecord->expense_number}.",

                            'reference' =>
                                $expenseRecord->expense_number,

                            'notes' =>
                                $expenseRecord->notes,

                            'created_by' =>
                                $user->id,

                            'voided_by' => null,
                            'voided_at' => null,
                            'void_reason' => null,
                        ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                    'expense',
                ]);
            },
            3,
        );
    }

    public function reverseExpensePayment(
        Expense $expense,
        User $user,
        string $reason,
    ): ?CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $expense,
                $user,
                $reason,
            ): ?CashRegisterTransaction {
                $expenseRecord = Expense::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey($expense->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $voidReason = trim($reason);

                if ($voidReason === '') {
                    throw ValidationException::withMessages([
                        'void_reason' =>
                            'Enter a reason for reversing the expense cash transaction.',
                    ]);
                }

                $transaction =
                    CashRegisterTransaction::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'expense_id',
                            $expenseRecord->id,
                        )
                        ->where(
                            'source',
                            CashRegisterTransaction::SOURCE_EXPENSE,
                        )
                        ->lockForUpdate()
                        ->first();

                if (
                    !$transaction ||
                    $transaction->status ===
                        CashRegisterTransaction::STATUS_VOIDED
                ) {
                    return $transaction;
                }

                $session = CashRegisterSession::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey(
                        $transaction
                            ->cash_register_session_id,
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $transaction->update([
                    'status' =>
                        CashRegisterTransaction::STATUS_VOIDED,

                    'voided_by' =>
                        $user->id,

                    'voided_at' =>
                        now(),

                    'void_reason' =>
                        $voidReason,
                ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                    'voider',
                    'expense',
                ]);
            },
            3,
        );
    }

    /**
     * Reconciles the cash-register transaction linked to an editable
     * expense after its payment method or amount has changed. Expenses
     * (unlike invoice payments) are mutable, so the linked transaction
     * must be created, updated in place, or voided to match the
     * expense's current state rather than always creating a new row —
     * a unique (business_id, expense_id) constraint allows at most one
     * transaction per expense. Transactions belonging to an already
     * closed session are left untouched so finalized session totals
     * stay historically accurate.
     */
    public function syncExpensePayment(
        Expense $expense,
        User $user,
    ): ?CashRegisterTransaction {
        return DB::transaction(
            function () use (
                $expense,
                $user,
            ): ?CashRegisterTransaction {
                $expenseRecord = Expense::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey($expense->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $transaction =
                    CashRegisterTransaction::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'expense_id',
                            $expenseRecord->id,
                        )
                        ->lockForUpdate()
                        ->first();

                if ($transaction === null) {
                    if (
                        $expenseRecord->payment_method
                        === Expense::PAYMENT_METHOD_CASH
                    ) {
                        return $this->recordExpensePayment(
                            $expenseRecord,
                            $user,
                        );
                    }

                    return null;
                }

                $session = CashRegisterSession::query()
                    ->where(
                        'business_id',
                        $user->business_id,
                    )
                    ->whereKey(
                        $transaction
                            ->cash_register_session_id,
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$session->is_open) {
                    return $transaction;
                }

                if (
                    $expenseRecord->payment_method
                    !== Expense::PAYMENT_METHOD_CASH
                ) {
                    if (
                        $transaction->status ===
                        CashRegisterTransaction::STATUS_RECORDED
                    ) {
                        $transaction->update([
                            'status' =>
                                CashRegisterTransaction::STATUS_VOIDED,

                            'voided_by' =>
                                $user->id,

                            'voided_at' =>
                                now(),

                            'void_reason' =>
                                'The expense payment method was changed away from cash.',
                        ]);

                        $this->refreshSessionTotalsLocked(
                            $session,
                        );
                    }

                    return $transaction->fresh([
                        'session',
                        'creator',
                        'voider',
                        'expense',
                    ]);
                }

                $amount = $this->moneyToCents(
                    $expenseRecord->amount,
                    'amount',
                );

                $transaction->update([
                    'status' =>
                        CashRegisterTransaction::STATUS_RECORDED,

                    'voided_by' => null,
                    'voided_at' => null,
                    'void_reason' => null,

                    'amount' =>
                        $this->formatMoney(
                            $amount,
                        ),

                    'description' =>
                        "Cash paid for expense {$expenseRecord->expense_number}.",
                ]);

                $this->refreshSessionTotalsLocked(
                    $session,
                );

                return $transaction->fresh([
                    'session',
                    'creator',
                    'expense',
                ]);
            },
            3,
        );
    }

    private function refreshSessionTotalsLocked(
        CashRegisterSession $session,
    ): void {
        $transactions = CashRegisterTransaction::query()
            ->forBusiness(
                (int) $session->business_id,
            )
            ->forSession($session->id)
            ->recorded()
            ->lockForUpdate()
            ->get([
                'direction',
                'amount',
            ]);

        $cashInTotal = 0;
        $cashOutTotal = 0;

        foreach ($transactions as $transaction) {
            $amount = $this->moneyToCents(
                $transaction->amount,
                'amount',
            );

            if (
                $transaction->direction ===
                CashRegisterTransaction::DIRECTION_CASH_IN
            ) {
                $cashInTotal += $amount;

                continue;
            }

            if (
                $transaction->direction ===
                CashRegisterTransaction::DIRECTION_CASH_OUT
            ) {
                $cashOutTotal += $amount;
            }
        }

        $openingBalance = $this->moneyToCents(
            $session->opening_balance,
            'opening_balance',
        );

        $expectedClosingBalance =
            $openingBalance +
            $cashInTotal -
            $cashOutTotal;

        $updateData = [
            'cash_in_total' =>
                $this->formatMoney(
                    $cashInTotal,
                ),

            'cash_out_total' =>
                $this->formatMoney(
                    $cashOutTotal,
                ),

            'expected_closing_balance' =>
                $this->formatMoney(
                    $expectedClosingBalance,
                ),
        ];

        if (
            $session->actual_closing_balance !== null
        ) {
            $actualClosingBalance = $this->moneyToCents(
                $session->actual_closing_balance,
                'actual_closing_balance',
            );

            $updateData['closing_variance'] =
                $this->formatMoney(
                    $actualClosingBalance -
                    $expectedClosingBalance,
                );
        }

        $session->update($updateData);
        $session->refresh();
    }

    private function lockedSession(
        int $businessId,
        int $sessionId,
    ): CashRegisterSession {
        return CashRegisterSession::query()
            ->forBusiness($businessId)
            ->whereKey($sessionId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function ensureOpen(
        CashRegisterSession $session,
    ): void {
        if (
            $session->status !==
            CashRegisterSession::STATUS_OPEN
        ) {
            throw ValidationException::withMessages([
                'register' =>
                    'Only an open cash register session can be modified.',
            ]);
        }
    }

    private function direction(
        mixed $direction,
    ): string {
        $direction = trim(
            (string) $direction,
        );

        if (
            !in_array(
                $direction,
                CashRegisterTransaction::DIRECTIONS,
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'direction' =>
                    'The selected transaction direction is invalid.',
            ]);
        }

        return $direction;
    }

    private function dateTime(
        mixed $value,
        string $field,
    ): Carbon {
        if (!filled($value)) {
            return now();
        }

        try {
            return Carbon::parse(
                (string) $value,
            );
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field =>
                    'The provided date and time is invalid.',
            ]);
        }
    }

    private function businessCurrency(
        Business $business,
    ): string {
        $currency = $business->currency;

        if ($currency instanceof BackedEnum) {
            return (string) $currency->value;
        }

        return (string) $currency;
    }

    private function generateSessionNumber(
        int $businessId,
    ): string {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $sessionNumber = sprintf(
                'REG-%s-%s',
                now()->format('Ymd'),
                Str::upper(
                    Str::random(8),
                ),
            );

            $exists = CashRegisterSession::query()
                ->forBusiness($businessId)
                ->where(
                    'session_number',
                    $sessionNumber,
                )
                ->exists();

            if (!$exists) {
                return $sessionNumber;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique register session number.',
        );
    }

    private function generateTransactionNumber(
        int $businessId,
    ): string {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $transactionNumber = sprintf(
                'CASH-%s-%s',
                now()->format('Ymd'),
                Str::upper(
                    Str::random(8),
                ),
            );

            $exists = CashRegisterTransaction::query()
                ->forBusiness($businessId)
                ->where(
                    'transaction_number',
                    $transactionNumber,
                )
                ->exists();

            if (!$exists) {
                return $transactionNumber;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique cash transaction number.',
        );
    }

    private function moneyToCents(
        string|int|float $value,
        string $field,
    ): int {
        $normalized = trim(
            (string) $value,
        );

        if (
            !preg_match(
                '/^-?\d+(?:\.\d{1,2})?$/',
                $normalized,
            )
        ) {
            throw ValidationException::withMessages([
                $field =>
                    'The amount may contain up to two decimal places.',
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

        $cents =
            ((int) $whole * 100) +
            (int) $fraction;

        return $negative
            ? -$cents
            : $cents;
    }

    private function formatMoney(int $cents): string
    {
        $negative = $cents < 0;
        $absolute = abs($cents);

        return sprintf(
            '%s%d.%02d',
            $negative ? '-' : '',
            intdiv($absolute, 100),
            $absolute % 100,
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