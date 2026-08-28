<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\InvoicePayment;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\InvoicePaymentService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InvoicePaymentController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly InvoicePaymentService $invoicePaymentService,
        private readonly CashRegisterService $cashRegisterService,
    ) {
    }

    public function store(Request $request, int $invoice): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'payments.create');
        $this->normalizePaymentInput($request);

        $validated = $request->validate([
            'payment_method' => [
                'required',
                Rule::in(InvoicePayment::PAYMENT_METHODS),
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999.99',
            ],
            'transaction_reference' => [
                'nullable',
                'string',
                'max:255',
            ],
            'paid_at' => [
                'required',
                'date',
                'before_or_equal:now',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            DB::transaction(function () use ($invoice, $user, $validated): void {
                $payment = $this->invoicePaymentService->recordPayment(
                    (int) $user->business_id,
                    $invoice,
                    $user->id,
                    $validated,
                );

                if ($payment->payment_method === InvoicePayment::METHOD_CASH) {
                    $this->cashRegisterService->recordInvoicePayment(
                        $payment,
                        $user,
                    );
                }
            }, 3);

            return $this->responseService->success(
                'Invoice payment recorded successfully.',
                'business.invoices.edit',
                [$invoice],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to record the invoice payment.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $invoice,
        int $invoicePayment,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'payments.refund');
        $this->normalizeVoidInput($request);

        $validated = $request->validate([
            'void_reason' => [
                'required',
                'string',
                'max:5000',
            ],
        ]);

        try {
            DB::transaction(function () use (
                $invoice,
                $invoicePayment,
                $user,
                $validated,
            ): void {
                $payment = $this->invoicePaymentService->voidPayment(
                    (int) $user->business_id,
                    $invoice,
                    $invoicePayment,
                    $user->id,
                    $validated['void_reason'],
                );

                if ($payment->payment_method === InvoicePayment::METHOD_CASH) {
                    $this->cashRegisterService->reverseInvoicePayment(
                        $payment,
                        $user,
                        $validated['void_reason'],
                    );
                }
            }, 3);

            return $this->responseService->success(
                'Invoice payment voided successfully.',
                'business.invoices.edit',
                [$invoice],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to void the invoice payment.',
            );
        }
    }

    private function businessUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if($user === null || $user->business_id === null, 403);

        app(PermissionRegistrar::class)->setPermissionsTeamId(
            $user->business_id,
        );

        return $user;
    }

    private function ensureCan(User $user, string $permission): void
    {
        abort_unless(
            $user->isOwner() || $user->can($permission),
            403,
        );
    }

    private function normalizePaymentInput(Request $request): void
    {
        $request->merge([
            'payment_method' => trim(
                (string) $request->input('payment_method'),
            ),
            'amount' => filled($request->input('amount'))
                ? $request->input('amount')
                : null,
            'transaction_reference' => $this->nullableTrimmed(
                $request->input('transaction_reference'),
            ),
            'paid_at' => filled($request->input('paid_at'))
                ? $request->input('paid_at')
                : null,
            'notes' => $this->nullableTrimmed(
                $request->input('notes'),
            ),
        ]);
    }

    private function normalizeVoidInput(Request $request): void
    {
        $request->merge([
            'void_reason' => $this->nullableTrimmed(
                $request->input('void_reason'),
            ),
        ]);
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        return filled($value)
            ? trim((string) $value)
            : null;
    }
}