<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\ExpenseService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class ExpenseVoidingController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly ExpenseService $expenseService,
        private readonly CashRegisterService $cashRegisterService,
    ) {
    }

    public function store(
        Request $request,
        int $expense,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'expenses.update',
        );

        $expenseRecord = $this->tenantExpense(
            $user,
            $expense,
        );

        $request->merge([
            'void_reason' =>
                $this->nullableTrimmed(
                    $request->input(
                        'void_reason',
                    ),
                ),
        ]);

        $validated = $request->validate(
            [
                'void_reason' => [
                    'required',
                    'string',
                    'max:5000',
                ],
            ],
            [
                'void_reason.required' =>
                    'Enter a reason for voiding the expense.',

                'void_reason.max' =>
                    'The void reason may not exceed 5000 characters.',
            ],
        );

        try {
            DB::transaction(function () use ($user, $expenseRecord, $validated): void {
                $expense = $this->expenseService->voidExpense(
                    businessId:
                        (int) $user->business_id,

                    expenseId:
                        $expenseRecord->id,

                    voidedBy:
                        $user->id,

                    reason:
                        $validated['void_reason'],
                );

                if ($expense->payment_method === Expense::PAYMENT_METHOD_CASH) {
                    $this->cashRegisterService->reverseExpensePayment(
                        $expense,
                        $user,
                        $validated['void_reason'],
                    );
                }
            }, 3);

            return $this->responseService->success(
                'Expense voided successfully.',
                'business.expenses.edit',
                [
                    'expense' =>
                        $expenseRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to void the expense.',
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

    private function tenantExpense(
        User $user,
        int $expenseId,
    ): Expense {
        return Expense::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->whereKey(
                $expenseId,
            )
            ->firstOrFail();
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