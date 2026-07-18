<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InvoiceVoidingController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function store(
        Request $request,
        int $invoice,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'invoices.update',
        );

        try {
            DB::transaction(
                function () use (
                    $user,
                    $invoice,
                ): void {
                    $invoiceRecord = Invoice::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->whereKey(
                            $invoice,
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        !in_array(
                            $invoiceRecord->status,
                            [
                                Invoice::STATUS_ISSUED,
                                Invoice::STATUS_PARTIALLY_PAID,
                            ],
                            true,
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'Only issued or partially paid invoices can be voided.',
                        ]);
                    }

                    $hasCompletedPayments =
                        InvoicePayment::query()
                            ->where(
                                'business_id',
                                $user->business_id,
                            )
                            ->where(
                                'invoice_id',
                                $invoiceRecord->id,
                            )
                            ->where(
                                'status',
                                InvoicePayment::STATUS_COMPLETED,
                            )
                            ->lockForUpdate()
                            ->exists();

                    if ($hasCompletedPayments) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'Void all completed payments before voiding this invoice.',
                        ]);
                    }

                    $invoiceRecord->update([
                        'status' =>
                            Invoice::STATUS_VOID,

                        'voided_at' =>
                            now(),

                        'paid_at' =>
                            null,

                        'paid_amount' =>
                            '0.00',

                        'balance_due' =>
                            '0.00',
                    ]);
                },
                3,
            );

            return $this->responseService->success(
                'Invoice voided successfully.',
                'business.invoices.edit',
                [
                    'invoice' =>
                        $invoice,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to void the invoice.',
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
}