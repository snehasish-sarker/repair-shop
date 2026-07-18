<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterSession;
use App\Models\CashRegisterTransaction;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class CashRegisterTransactionController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly CashRegisterService $cashRegisterService,
    ) {
    }

    public function store(
        Request $request,
        int $cashRegisterSession,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'cash_register.create_transaction',
        );

        $session = $this->tenantSession(
            $user,
            $cashRegisterSession,
        );

        $this->normalizeTransactionInput($request);

        $validated = $request->validate(
            [
                'direction' => [
                    'required',
                    Rule::in(
                        CashRegisterTransaction::DIRECTIONS,
                    ),
                ],

                'amount' => [
                    'required',
                    'numeric',
                    'decimal:0,2',
                    'gt:0',
                    'max:9999999999999.99',
                ],

                'occurred_at' => [
                    'nullable',
                    'date',
                    'before_or_equal:now',
                ],

                'description' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'reference' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'notes' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ],
            [
                'direction.required' =>
                    'Select the transaction direction.',

                'direction.in' =>
                    'The selected transaction direction is invalid.',

                'amount.required' =>
                    'Enter the transaction amount.',

                'amount.numeric' =>
                    'The transaction amount must be numeric.',

                'amount.decimal' =>
                    'The transaction amount may contain up to two decimal places.',

                'amount.gt' =>
                    'The transaction amount must be greater than zero.',

                'occurred_at.date' =>
                    'The transaction date and time is invalid.',

                'occurred_at.before_or_equal' =>
                    'The transaction time cannot be in the future.',

                'description.required' =>
                    'Enter the transaction description.',

                'description.max' =>
                    'The description may not exceed 255 characters.',

                'reference.max' =>
                    'The reference may not exceed 255 characters.',

                'notes.max' =>
                    'The notes may not exceed 5000 characters.',
            ],
        );

        try {
            $this->cashRegisterService
                ->createManualTransaction(
                    businessId:
                        (int) $user->business_id,

                    sessionId:
                        $session->id,

                    createdBy:
                        $user->id,

                    data:
                        $validated,
                );

            return $this->responseService->success(
                'Cash transaction recorded successfully.',
                'business.cash-register.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to record the cash transaction.',
            );
        }
    }

    public function void(
        Request $request,
        int $cashRegisterSession,
        int $cashRegisterTransaction,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'cash_register.void_transaction',
        );

        $session = $this->tenantSession(
            $user,
            $cashRegisterSession,
        );

        $transaction = $this->tenantTransaction(
            $user,
            $session,
            $cashRegisterTransaction,
        );

        $request->merge([
            'void_reason' => $this->nullableTrimmed(
                $request->input('void_reason'),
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
                    'Enter a reason for voiding the transaction.',

                'void_reason.max' =>
                    'The void reason may not exceed 5000 characters.',
            ],
        );

        try {
            $this->cashRegisterService
                ->voidManualTransaction(
                    businessId:
                        (int) $user->business_id,

                    sessionId:
                        $session->id,

                    transactionId:
                        $transaction->id,

                    voidedBy:
                        $user->id,

                    reason:
                        $validated['void_reason'],
                );

            return $this->responseService->success(
                'Cash transaction voided successfully.',
                'business.cash-register.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to void the cash transaction.',
            );
        }
    }

    private function businessUser(Request $request): User
    {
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

    private function tenantSession(
        User $user,
        int $sessionId,
    ): CashRegisterSession {
        return CashRegisterSession::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->whereKey($sessionId)
            ->firstOrFail();
    }

    private function tenantTransaction(
        User $user,
        CashRegisterSession $session,
        int $transactionId,
    ): CashRegisterTransaction {
        return CashRegisterTransaction::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->forSession($session->id)
            ->whereKey($transactionId)
            ->firstOrFail();
    }

    private function normalizeTransactionInput(
        Request $request,
    ): void {
        $request->merge([
            'direction' => trim(
                (string) $request->input(
                    'direction',
                ),
            ),

            'amount' => trim(
                (string) $request->input(
                    'amount',
                ),
            ),

            'occurred_at' => $this->nullableTrimmed(
                $request->input(
                    'occurred_at',
                ),
            ),

            'description' => trim(
                (string) $request->input(
                    'description',
                ),
            ),

            'reference' => $this->nullableTrimmed(
                $request->input(
                    'reference',
                ),
            ),

            'notes' => $this->nullableTrimmed(
                $request->input(
                    'notes',
                ),
            ),
        ]);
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