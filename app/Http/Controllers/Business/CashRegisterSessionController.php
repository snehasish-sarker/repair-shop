<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterSession;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class CashRegisterSessionController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly CashRegisterService $cashRegisterService,
    ) {
    }

    public function open(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'cash_register.open',
        );

        $this->normalizeOpenInput($request);

        $validated = $request->validate(
            [
                'opening_balance' => [
                    'required',
                    'numeric',
                    'decimal:0,2',
                    'min:0',
                    'max:9999999999999.99',
                ],
                'opened_at' => [
                    'nullable',
                    'date',
                    'before_or_equal:now',
                ],
                'opening_notes' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ],
            [
                'opening_balance.required' =>
                    'Enter the opening cash balance.',

                'opening_balance.numeric' =>
                    'The opening balance must be numeric.',

                'opening_balance.decimal' =>
                    'The opening balance may contain up to two decimal places.',

                'opening_balance.min' =>
                    'The opening balance cannot be negative.',

                'opened_at.date' =>
                    'The register opening time is invalid.',

                'opened_at.before_or_equal' =>
                    'The register opening time cannot be in the future.',

                'opening_notes.max' =>
                    'The opening notes may not exceed 5000 characters.',
            ],
        );

        try {
            $this->cashRegisterService->openSession(
                businessId: (int) $user->business_id,
                openedBy: $user->id,
                data: $validated,
            );

            return $this->responseService->success(
                'Cash register opened successfully.',
                'business.cash-register.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to open the cash register.',
            );
        }
    }

    public function close(
        Request $request,
        int $cashRegisterSession,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'cash_register.close',
        );

        $session = $this->tenantSession(
            $user,
            $cashRegisterSession,
        );

        $this->normalizeCloseInput($request);

        $validated = $request->validate(
            [
                'actual_closing_balance' => [
                    'required',
                    'numeric',
                    'decimal:0,2',
                    'min:0',
                    'max:9999999999999.99',
                ],
                'closed_at' => [
                    'nullable',
                    'date',
                    'before_or_equal:now',
                ],
                'closing_notes' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ],
            [
                'actual_closing_balance.required' =>
                    'Enter the actual closing cash balance.',

                'actual_closing_balance.numeric' =>
                    'The actual closing balance must be numeric.',

                'actual_closing_balance.decimal' =>
                    'The actual closing balance may contain up to two decimal places.',

                'actual_closing_balance.min' =>
                    'The actual closing balance cannot be negative.',

                'closed_at.date' =>
                    'The register closing time is invalid.',

                'closed_at.before_or_equal' =>
                    'The register closing time cannot be in the future.',

                'closing_notes.max' =>
                    'The closing notes may not exceed 5000 characters.',
            ],
        );

        try {
            $this->cashRegisterService->closeSession(
                businessId: (int) $user->business_id,
                sessionId: $session->id,
                closedBy: $user->id,
                data: $validated,
            );

            return $this->responseService->success(
                'Cash register closed successfully.',
                'business.cash-register.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to close the cash register.',
            );
        }
    }

    private function businessUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null || $user->business_id === null,
            403,
        );

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId($user->business_id);

        return $user;
    }

    private function ensureCan(
        User $user,
        string $permission,
    ): void {
        abort_unless(
            $user->isOwner() || $user->can($permission),
            403,
        );
    }

    private function tenantSession(
        User $user,
        int $sessionId,
    ): CashRegisterSession {
        return CashRegisterSession::query()
            ->forBusiness((int) $user->business_id)
            ->whereKey($sessionId)
            ->firstOrFail();
    }

    private function normalizeOpenInput(Request $request): void
    {
        $request->merge([
            'opening_balance' => trim(
                (string) $request->input('opening_balance'),
            ),
            'opened_at' => $this->nullableTrimmed(
                $request->input('opened_at'),
            ),
            'opening_notes' => $this->nullableTrimmed(
                $request->input('opening_notes'),
            ),
        ]);
    }

    private function normalizeCloseInput(Request $request): void
    {
        $request->merge([
            'actual_closing_balance' => trim(
                (string) $request->input(
                    'actual_closing_balance',
                ),
            ),
            'closed_at' => $this->nullableTrimmed(
                $request->input('closed_at'),
            ),
            'closing_notes' => $this->nullableTrimmed(
                $request->input('closing_notes'),
            ),
        ]);
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (!filled($value)) {
            return null;
        }

        return trim((string) $value);
    }
}