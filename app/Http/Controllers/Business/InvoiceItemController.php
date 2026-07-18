<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\RepairJobPart;
use App\Models\RepairJobService;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InvoiceItemController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly InvoiceService $invoiceService,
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

        $invoiceRecord = $this->tenantInvoice(
            $user,
            $invoice,
        );

        $this->normalizeStoreInput(
            $request,
        );

        $validated = $request->validate(
            $this->storeRules(
                $user,
                $invoiceRecord,
            ),
            $this->validationMessages(),
        );

        try {
            $itemData = $this->buildNewItemData(
                $user,
                $invoiceRecord,
                $validated,
            );

            $this->invoiceService->addItem(
                businessId: (int) $user->business_id,
                invoiceId: $invoiceRecord->id,
                data: $itemData,
            );

            return $this->responseService->success(
                'Invoice item added successfully.',
                'business.invoices.edit',
                [
                    'invoice' =>
                        $invoiceRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to add the invoice item.',
            );
        }
    }

    public function update(
        Request $request,
        int $invoice,
        int $invoiceItem,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'invoices.update',
        );

        $invoiceRecord = $this->tenantInvoice(
            $user,
            $invoice,
        );

        $item = $this->tenantInvoiceItem(
            $user,
            $invoiceRecord,
            $invoiceItem,
        );

        $this->normalizeUpdateInput(
            $request,
        );

        $validated = $request->validate(
            $this->updateRules(),
            $this->validationMessages(),
        );

        try {
            $this->invoiceService->updateItem(
                businessId: (int) $user->business_id,
                invoiceId: $invoiceRecord->id,
                invoiceItemId: $item->id,
                data: [
                    'type' =>
                        $item->type,

                    'name' =>
                        $validated['name'],

                    'description' =>
                        $validated['description']
                        ?? null,

                    'sku' =>
                        $validated['sku']
                        ?? null,

                    'unit' =>
                        $validated['unit']
                        ?? null,

                    'quantity' =>
                        $validated['quantity'],

                    'unit_price' =>
                        $validated['unit_price'],

                    'discount' =>
                        $validated['discount'],

                    'tax' =>
                        $validated['tax'],

                    'notes' =>
                        $validated['notes']
                        ?? null,
                ],
            );

            return $this->responseService->success(
                'Invoice item updated successfully.',
                'business.invoices.edit',
                [
                    'invoice' =>
                        $invoiceRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the invoice item.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $invoice,
        int $invoiceItem,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'invoices.update',
        );

        $invoiceRecord = $this->tenantInvoice(
            $user,
            $invoice,
        );

        $item = $this->tenantInvoiceItem(
            $user,
            $invoiceRecord,
            $invoiceItem,
        );

        try {
            $this->invoiceService->removeItem(
                businessId: (int) $user->business_id,
                invoiceId: $invoiceRecord->id,
                invoiceItemId: $item->id,
            );

            return $this->responseService->success(
                'Invoice item removed successfully.',
                'business.invoices.edit',
                [
                    'invoice' =>
                        $invoiceRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to remove the invoice item.',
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

    private function tenantInvoice(
        User $user,
        int $invoiceId,
    ): Invoice {
        return Invoice::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->whereKey(
                $invoiceId,
            )
            ->firstOrFail();
    }

    private function tenantInvoiceItem(
        User $user,
        Invoice $invoice,
        int $invoiceItemId,
    ): InvoiceItem {
        return InvoiceItem::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'invoice_id',
                $invoice->id,
            )
            ->whereKey(
                $invoiceItemId,
            )
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function storeRules(
        User $user,
        Invoice $invoice,
    ): array {
        return [
            'type' => [
                'required',
                Rule::in(
                    InvoiceItem::TYPES,
                ),
            ],

            'repair_job_service_id' => [
                'nullable',
                'integer',
                'required_if:type,service',

                Rule::exists(
                    'repair_job_services',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->when(
                            $invoice->repair_job_id !==
                                null,
                            fn ($query) =>
                                $query->where(
                                    'repair_job_id',
                                    $invoice
                                        ->repair_job_id,
                                ),
                            fn ($query) =>
                                $query->whereRaw(
                                    '1 = 0',
                                ),
                        ),
                ),
            ],

            'repair_job_part_id' => [
                'nullable',
                'integer',
                'required_if:type,part',

                Rule::exists(
                    'repair_job_parts',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->when(
                            $invoice->repair_job_id !==
                                null,
                            fn ($query) =>
                                $query->where(
                                    'repair_job_id',
                                    $invoice
                                        ->repair_job_id,
                                ),
                            fn ($query) =>
                                $query->whereRaw(
                                    '1 = 0',
                                ),
                        ),
                ),
            ],

            'name' => [
                'nullable',
                'required_if:type,custom',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:255',
            ],

            'unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'gt:0',
                'max:999999999.999',
            ],

            'unit_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999999.99',
            ],

            'discount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999999.99',
            ],

            'tax' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function updateRules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'sku' => [
                'nullable',
                'string',
                'max:255',
            ],

            'unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'gt:0',
                'max:999999999.999',
            ],

            'unit_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999999.99',
            ],

            'discount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999999.99',
            ],

            'tax' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $validated
     *
     * @return array<string, mixed>
     */
    private function buildNewItemData(
        User $user,
        Invoice $invoice,
        array $validated,
    ): array {
        return match ($validated['type']) {
            InvoiceItem::TYPE_SERVICE =>
                $this->serviceItemData(
                    $user,
                    $invoice,
                    $validated,
                ),

            InvoiceItem::TYPE_PART =>
                $this->partItemData(
                    $user,
                    $invoice,
                    $validated,
                ),

            InvoiceItem::TYPE_CUSTOM => [
                'repair_job_service_id' =>
                    null,

                'repair_job_part_id' =>
                    null,

                'type' =>
                    InvoiceItem::TYPE_CUSTOM,

                'name' =>
                    $validated['name'],

                'description' =>
                    $validated['description']
                    ?? null,

                'sku' =>
                    $validated['sku']
                    ?? null,

                'unit' =>
                    $validated['unit']
                    ?? null,

                'quantity' =>
                    $validated['quantity'],

                'unit_price' =>
                    $validated['unit_price'],

                'discount' =>
                    $validated['discount'],

                'tax' =>
                    $validated['tax'],

                'notes' =>
                    $validated['notes']
                    ?? null,
            ],

            default =>
                throw ValidationException::withMessages([
                    'type' =>
                        'The selected invoice item type is invalid.',
                ]),
        };
    }

    /**
     * @param array<string, mixed> $validated
     *
     * @return array<string, mixed>
     */
    private function serviceItemData(
        User $user,
        Invoice $invoice,
        array $validated,
    ): array {
        if ($invoice->repair_job_id === null) {
            throw ValidationException::withMessages([
                'repair_job_service_id' =>
                    'Select a repair job before adding a repair service.',
            ]);
        }

        $service = RepairJobService::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'repair_job_id',
                $invoice->repair_job_id,
            )
            ->whereKey(
                (int) $validated[
                    'repair_job_service_id'
                ],
            )
            ->firstOrFail();

        $alreadyAdded = InvoiceItem::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'invoice_id',
                $invoice->id,
            )
            ->where(
                'repair_job_service_id',
                $service->id,
            )
            ->exists();

        if ($alreadyAdded) {
            throw ValidationException::withMessages([
                'repair_job_service_id' =>
                    'This repair service has already been added to the invoice.',
            ]);
        }

        return [
            'repair_job_service_id' =>
                $service->id,

            'repair_job_part_id' =>
                null,

            'type' =>
                InvoiceItem::TYPE_SERVICE,

            'name' =>
                $service->service_name,

            'description' =>
                $service->description,

            'sku' =>
                $service->service_code,

            'unit' =>
                $validated['unit']
                ?? 'service',

            'quantity' =>
                $validated['quantity'],

            'unit_price' =>
                $validated['unit_price'],

            'discount' =>
                $validated['discount'],

            'tax' =>
                $validated['tax'],

            'notes' =>
                $validated['notes']
                ?? $service->notes,
        ];
    }

    /**
     * @param array<string, mixed> $validated
     *
     * @return array<string, mixed>
     */
    private function partItemData(
        User $user,
        Invoice $invoice,
        array $validated,
    ): array {
        if ($invoice->repair_job_id === null) {
            throw ValidationException::withMessages([
                'repair_job_part_id' =>
                    'Select a repair job before adding a repair part.',
            ]);
        }

        $part = RepairJobPart::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'repair_job_id',
                $invoice->repair_job_id,
            )
            ->whereKey(
                (int) $validated[
                    'repair_job_part_id'
                ],
            )
            ->firstOrFail();

        $alreadyAdded = InvoiceItem::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'invoice_id',
                $invoice->id,
            )
            ->where(
                'repair_job_part_id',
                $part->id,
            )
            ->exists();

        if ($alreadyAdded) {
            throw ValidationException::withMessages([
                'repair_job_part_id' =>
                    'This repair part has already been added to the invoice.',
            ]);
        }

        return [
            'repair_job_service_id' =>
                null,

            'repair_job_part_id' =>
                $part->id,

            'type' =>
                InvoiceItem::TYPE_PART,

            'name' =>
                $part->part_name,

            'description' =>
                $part->part_description,

            'sku' =>
                $part->part_sku,

            'unit' =>
                $part->part_unit,

            'quantity' =>
                $validated['quantity'],

            'unit_price' =>
                $validated['unit_price'],

            'discount' =>
                $validated['discount'],

            'tax' =>
                $validated['tax'],

            'notes' =>
                $validated['notes']
                ?? $part->notes,
        ];
    }

    private function normalizeStoreInput(
        Request $request,
    ): void {
        $request->merge([
            'repair_job_service_id' =>
                filled(
                    $request->input(
                        'repair_job_service_id',
                    ),
                )
                    ? $request->input(
                        'repair_job_service_id',
                    )
                    : null,

            'repair_job_part_id' =>
                filled(
                    $request->input(
                        'repair_job_part_id',
                    ),
                )
                    ? $request->input(
                        'repair_job_part_id',
                    )
                    : null,

            'name' =>
                $this->nullableTrimmed(
                    $request->input(
                        'name',
                    ),
                ),

            'description' =>
                $this->nullableTrimmed(
                    $request->input(
                        'description',
                    ),
                ),

            'sku' =>
                $this->nullableTrimmed(
                    $request->input(
                        'sku',
                    ),
                ),

            'unit' =>
                $this->nullableTrimmed(
                    $request->input(
                        'unit',
                    ),
                ),

            'discount' =>
                filled(
                    $request->input(
                        'discount',
                    ),
                )
                    ? $request->input(
                        'discount',
                    )
                    : '0.00',

            'tax' =>
                filled(
                    $request->input(
                        'tax',
                    ),
                )
                    ? $request->input(
                        'tax',
                    )
                    : '0.00',

            'notes' =>
                $this->nullableTrimmed(
                    $request->input(
                        'notes',
                    ),
                ),
        ]);
    }

    private function normalizeUpdateInput(
        Request $request,
    ): void {
        $request->merge([
            'name' =>
                $this->nullableTrimmed(
                    $request->input(
                        'name',
                    ),
                ),

            'description' =>
                $this->nullableTrimmed(
                    $request->input(
                        'description',
                    ),
                ),

            'sku' =>
                $this->nullableTrimmed(
                    $request->input(
                        'sku',
                    ),
                ),

            'unit' =>
                $this->nullableTrimmed(
                    $request->input(
                        'unit',
                    ),
                ),

            'discount' =>
                filled(
                    $request->input(
                        'discount',
                    ),
                )
                    ? $request->input(
                        'discount',
                    )
                    : '0.00',

            'tax' =>
                filled(
                    $request->input(
                        'tax',
                    ),
                )
                    ? $request->input(
                        'tax',
                    )
                    : '0.00',

            'notes' =>
                $this->nullableTrimmed(
                    $request->input(
                        'notes',
                    ),
                ),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'type.required' =>
                'Select an invoice item type.',

            'repair_job_service_id.required_if' =>
                'Select a repair service.',

            'repair_job_service_id.exists' =>
                'The selected repair service is unavailable.',

            'repair_job_part_id.required_if' =>
                'Select a repair part.',

            'repair_job_part_id.exists' =>
                'The selected repair part is unavailable.',

            'name.required' =>
                'Enter the invoice item name.',

            'name.required_if' =>
                'Enter the custom invoice item name.',

            'quantity.required' =>
                'Enter the item quantity.',

            'quantity.gt' =>
                'The item quantity must be greater than zero.',

            'quantity.decimal' =>
                'The quantity may contain up to three decimal places.',

            'unit_price.required' =>
                'Enter the unit price.',

            'unit_price.min' =>
                'The unit price cannot be negative.',

            'discount.min' =>
                'The discount cannot be negative.',

            'tax.min' =>
                'The tax cannot be negative.',
        ];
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