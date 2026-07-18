<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InvoiceIssuanceController extends Controller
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
                        $invoiceRecord->status !==
                        Invoice::STATUS_DRAFT
                    ) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'Only draft invoices can be issued.',
                        ]);
                    }

                    $invoiceItems = InvoiceItem::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'invoice_id',
                            $invoiceRecord->id,
                        )
                        ->lockForUpdate()
                        ->get([
                            'id',
                            'total',
                        ]);

                    if ($invoiceItems->isEmpty()) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'Add at least one invoice item before issuing the invoice.',
                        ]);
                    }

                    if (
                        (float) $invoiceRecord->total <= 0
                    ) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'The invoice total must be greater than zero before it can be issued.',
                        ]);
                    }

                    if (
                        (float) $invoiceRecord->paid_amount >
                        0
                    ) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'A draft invoice containing payments cannot be issued.',
                        ]);
                    }

                    $invoiceRecord->update([
                        'status' =>
                            Invoice::STATUS_ISSUED,

                        'issued_at' =>
                            now(),

                        'paid_at' =>
                            null,

                        'voided_at' =>
                            null,

                        'paid_amount' =>
                            '0.00',

                        'balance_due' =>
                            $invoiceRecord->total,
                    ]);
                },
                3,
            );

            return $this->responseService->success(
                'Invoice issued successfully.',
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
                'Unable to issue the invoice.',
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