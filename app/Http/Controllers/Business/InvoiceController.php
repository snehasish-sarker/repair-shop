<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\RepairJob;
use App\Models\RepairJobPart;
use App\Models\RepairJobService;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\ResponseService;
use BackedEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly InvoiceService $invoiceService,
    ) {
    }

    public function index(
        Request $request,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'invoices.view',
        );

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in(
                    Invoice::STATUSES,
                ),
            ],

            'customer_id' => [
                'nullable',
                'integer',

                Rule::exists(
                    'customers',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $user->business_id,
                    ),
                ),
            ],

            'repair_job_id' => [
                'nullable',
                'integer',

                Rule::exists(
                    'repair_jobs',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $user->business_id,
                    ),
                ),
            ],

            'date_from' => [
                'nullable',
                'date',
            ],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],

            'per_page' => [
                'nullable',
                'integer',
                Rule::in([
                    10,
                    25,
                    50,
                    100,
                ]),
            ],
        ]);

        $search = trim(
            (string) (
                $validated['search'] ?? ''
            ),
        );

        $status =
            $validated['status'] ?? null;

        $customerId = isset(
            $validated['customer_id'],
        )
            ? (int) $validated['customer_id']
            : null;

        $repairJobId = isset(
            $validated['repair_job_id'],
        )
            ? (int) $validated['repair_job_id']
            : null;

        $dateFrom =
            $validated['date_from'] ?? null;

        $dateTo =
            $validated['date_to'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $invoices = Invoice::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->with([
                'repairJob:id,job_number,status',
                'creator:id,name,email',
            ])
            ->when(
                $search !== '',
                function ($query) use (
                    $search,
                ): void {
                    $query->where(
                        function ($query) use (
                            $search,
                        ): void {
                            $query
                                ->where(
                                    'invoice_number',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'customer_name',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'customer_phone',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'customer_email',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhereHas(
                                    'repairJob',
                                    fn ($repairJobQuery) =>
                                        $repairJobQuery
                                            ->where(
                                                'job_number',
                                                'like',
                                                "%{$search}%",
                                            ),
                                );
                        },
                    );
                },
            )
            ->when(
                $status !== null,
                fn ($query) => $query->where(
                    'status',
                    $status,
                ),
            )
            ->when(
                $customerId !== null,
                fn ($query) => $query->where(
                    'customer_id',
                    $customerId,
                ),
            )
            ->when(
                $repairJobId !== null,
                fn ($query) => $query->where(
                    'repair_job_id',
                    $repairJobId,
                ),
            )
            ->when(
                $dateFrom !== null,
                fn ($query) => $query->whereDate(
                    'invoice_date',
                    '>=',
                    $dateFrom,
                ),
            )
            ->when(
                $dateTo !== null,
                fn ($query) => $query->whereDate(
                    'invoice_date',
                    '<=',
                    $dateTo,
                ),
            )
            ->latest('invoice_date')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/Invoices/Index',
            [
                'invoices' =>
                    $this->responseService->pagination(
                        $invoices,
                        fn (Invoice $invoice): array => [
                            'id' =>
                                $invoice->id,

                            'invoice_number' =>
                                $invoice
                                    ->invoice_number,

                            'repair_job' =>
                                $invoice->repairJob
                                    ? [
                                        'id' =>
                                            $invoice
                                                ->repairJob
                                                ->id,

                                        'job_number' =>
                                            $invoice
                                                ->repairJob
                                                ->job_number,

                                        'status' =>
                                            $invoice
                                                ->repairJob
                                                ->status,
                                    ]
                                    : null,

                            'customer' => [
                                'id' =>
                                    $invoice
                                        ->customer_id,

                                'name' =>
                                    $invoice
                                        ->customer_name,

                                'phone' =>
                                    $invoice
                                        ->customer_phone,

                                'email' =>
                                    $invoice
                                        ->customer_email,
                            ],

                            'status' =>
                                $invoice->status,

                            'status_label' =>
                                $invoice
                                    ->status_label,

                            'currency' =>
                                $invoice->currency,

                            'invoice_date' =>
                                $invoice
                                    ->invoice_date
                                    ?->format(
                                        'd M Y',
                                    ),

                            'due_date' =>
                                $invoice
                                    ->due_date
                                    ?->format(
                                        'd M Y',
                                    ),

                            'subtotal' =>
                                $invoice->subtotal,

                            'discount' =>
                                $invoice->discount,

                            'tax' =>
                                $invoice->tax,

                            'total' =>
                                $invoice->total,

                            'paid_amount' =>
                                $invoice
                                    ->paid_amount,

                            'balance_due' =>
                                $invoice
                                    ->balance_due,

                            'is_overdue' =>
                                $this->isOverdue(
                                    $invoice,
                                ),

                            'is_editable' =>
                                $invoice
                                    ->is_editable,

                            'is_payable' =>
                                $invoice
                                    ->is_payable,

                            'created_by' =>
                                $invoice->creator
                                    ? [
                                        'id' =>
                                            $invoice
                                                ->creator
                                                ->id,

                                        'name' =>
                                            $invoice
                                                ->creator
                                                ->name,

                                        'email' =>
                                            $invoice
                                                ->creator
                                                ->email,
                                    ]
                                    : null,

                            'created_at' =>
                                $invoice
                                    ->created_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),
                        ],
                    ),

                'customers' =>
                    $this->customerOptions(
                        $user,
                    ),

                'repairJobs' =>
                    $this->repairJobOptions(
                        $user,
                    ),

                'statuses' =>
                    $this->statusOptions(),

                'filters' => [
                    'search' => $search,
                    'status' => $status,

                    'customer_id' =>
                        $customerId,

                    'repair_job_id' =>
                        $repairJobId,

                    'date_from' =>
                        $dateFrom,

                    'date_to' =>
                        $dateTo,

                    'per_page' =>
                        $perPage,
                ],
            ],
        );
    }

    public function create(
        Request $request,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'invoices.create',
        );

        $customerId = $request->integer(
            'customer_id',
        );

        $repairJobId = $request->integer(
            'repair_job_id',
        );

        return $this->responseService->render(
            'Business/Invoices/Create',
            [
                'customers' =>
                    $this->customerOptions(
                        $user,
                    ),

                'repairJobs' =>
                    $this->repairJobOptions(
                        $user,
                    ),

                'defaults' => [
                    'customer_id' =>
                        $customerId > 0
                            ? $customerId
                            : null,

                    'repair_job_id' =>
                        $repairJobId > 0
                            ? $repairJobId
                            : null,

                    'invoice_date' =>
                        now()->toDateString(),

                    'due_date' =>
                        null,

                    'discount' =>
                        '0.00',

                    'notes' =>
                        null,

                    'terms' =>
                        null,
                ],
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'invoices.create',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(
                $user,
                $request,
            ),
        );

        $customer = $this->tenantCustomer(
            $user,
            (int) $validated[
                'customer_id'
            ],
        );

        try {
            $invoice = DB::transaction(
                function () use (
                    $validated,
                    $customer,
                    $user,
                ): Invoice {
                    return Invoice::query()->create([
                        'business_id' =>
                            $user->business_id,

                        'repair_job_id' =>
                            $validated[
                                'repair_job_id'
                            ] ?? null,

                        'customer_id' =>
                            $customer->id,

                        'created_by' =>
                            $user->id,

                        'invoice_number' =>
                            $this
                                ->generateInvoiceNumber(
                                    (int) $user
                                        ->business_id,
                                ),

                        'status' =>
                            Invoice::STATUS_DRAFT,

                        'currency' =>
                            $this->businessCurrency(
                                $user,
                            ),

                        'customer_name' =>
                            $customer->name,

                        'customer_phone' =>
                            $customer->phone,

                        'customer_email' =>
                            $customer->email,

                        'customer_address' =>
                            $customer->address,

                        'invoice_date' =>
                            $validated[
                                'invoice_date'
                            ],

                        'due_date' =>
                            $validated['due_date']
                            ?? null,

                        'subtotal' =>
                            '0.00',

                        'discount' =>
                            $validated['discount'],

                        'tax' =>
                            '0.00',

                        'total' =>
                            '0.00',

                        'paid_amount' =>
                            '0.00',

                        'balance_due' =>
                            '0.00',

                        'notes' =>
                            $validated['notes']
                            ?? null,

                        'terms' =>
                            $validated['terms']
                            ?? null,
                    ]);
                },
                3,
            );

            return $this->responseService->success(
                'Invoice created successfully. Add the invoice items next.',
                'business.invoices.edit',
                [
                    'invoice' =>
                        $invoice->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the invoice.',
            );
        }
    }

    public function edit(
        Request $request,
        int $invoice,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'invoices.view',
        );

        $invoiceRecord = $this->tenantInvoice(
            $user,
            $invoice,
        );

        $invoiceRecord->load([
            'repairJob:id,job_number,status,customer_id,device_id',
            'creator:id,name,email',
        ]);

        $invoiceItems = InvoiceItem::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'invoice_id',
                $invoiceRecord->id,
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $payments = InvoicePayment::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'invoice_id',
                $invoiceRecord->id,
            )
            ->with([
                'receiver:id,name,email',
                'voider:id,name,email',
            ])
            ->latest('paid_at')
            ->latest('id')
            ->get();

        return $this->responseService->render(
            'Business/Invoices/Edit',
            [
                'invoice' =>
                    $this->invoiceDetails(
                        $invoiceRecord,
                    ),

                'customers' =>
                    $this->customerOptions(
                        $user,
                        $invoiceRecord,
                    ),

                'repairJobs' =>
                    $this->repairJobOptions(
                        $user,
                        $invoiceRecord,
                    ),

                'invoiceItems' =>
                    $invoiceItems
                        ->map(
                            fn (
                                InvoiceItem $item,
                            ): array => [
                                'id' =>
                                    $item->id,

                                'repair_job_service_id' =>
                                    $item
                                        ->repair_job_service_id,

                                'repair_job_part_id' =>
                                    $item
                                        ->repair_job_part_id,

                                'type' =>
                                    $item->type,

                                'type_label' =>
                                    $item
                                        ->type_label,

                                'name' =>
                                    $item->name,

                                'description' =>
                                    $item->description,

                                'sku' =>
                                    $item->sku,

                                'unit' =>
                                    $item->unit,

                                'quantity' =>
                                    $item->quantity,

                                'unit_price' =>
                                    $item->unit_price,

                                'subtotal' =>
                                    $item->subtotal,

                                'discount' =>
                                    $item->discount,

                                'tax' =>
                                    $item->tax,

                                'total' =>
                                    $item->total,

                                'sort_order' =>
                                    $item->sort_order,

                                'notes' =>
                                    $item->notes,
                            ],
                        )
                        ->values()
                        ->all(),

                'invoiceTotals' => [
                    'subtotal' =>
                        $invoiceRecord
                            ->subtotal,

                    'discount' =>
                        $invoiceRecord
                            ->discount,

                    'tax' =>
                        $invoiceRecord->tax,

                    'total' =>
                        $invoiceRecord->total,

                    'paid_amount' =>
                        $invoiceRecord
                            ->paid_amount,

                    'balance_due' =>
                        $invoiceRecord
                            ->balance_due,
                ],

                'payments' =>
                    $payments
                        ->map(
                            fn (
                                InvoicePayment $payment,
                            ): array => [
                                'id' =>
                                    $payment->id,

                                'payment_number' =>
                                    $payment
                                        ->payment_number,

                                'status' =>
                                    $payment->status,

                                'status_label' =>
                                    $payment
                                        ->status_label,

                                'payment_method' =>
                                    $payment
                                        ->payment_method,

                                'payment_method_label' =>
                                    $payment
                                        ->payment_method_label,

                                'currency' =>
                                    $payment->currency,

                                'amount' =>
                                    $payment->amount,

                                'transaction_reference' =>
                                    $payment
                                        ->transaction_reference,

                                'paid_at' =>
                                    $payment
                                        ->paid_at
                                        ?->format(
                                            'd M Y, h:i A',
                                        ),

                                'voided_at' =>
                                    $payment
                                        ->voided_at
                                        ?->format(
                                            'd M Y, h:i A',
                                        ),

                                'void_reason' =>
                                    $payment
                                        ->void_reason,

                                'notes' =>
                                    $payment->notes,

                                'is_voidable' =>
                                    $payment
                                        ->is_voidable,

                                'receiver' =>
                                    $payment->receiver
                                        ? [
                                            'id' =>
                                                $payment
                                                    ->receiver
                                                    ->id,

                                            'name' =>
                                                $payment
                                                    ->receiver
                                                    ->name,

                                            'email' =>
                                                $payment
                                                    ->receiver
                                                    ->email,
                                        ]
                                        : null,

                                'voider' =>
                                    $payment->voider
                                        ? [
                                            'id' =>
                                                $payment
                                                    ->voider
                                                    ->id,

                                            'name' =>
                                                $payment
                                                    ->voider
                                                    ->name,

                                            'email' =>
                                                $payment
                                                    ->voider
                                                    ->email,
                                        ]
                                        : null,
                            ],
                        )
                        ->values()
                        ->all(),

                'itemTypes' =>
                    $this->itemTypeOptions(),

                'paymentMethods' =>
                    $this
                        ->paymentMethodOptions(),

                'repairJobServices' =>
                    $this
                        ->repairJobServiceOptions(
                            $user,
                            $invoiceRecord,
                        ),

                'repairJobParts' =>
                    $this->repairJobPartOptions(
                        $user,
                        $invoiceRecord,
                    ),
            ],
        );
    }

    public function update(
        Request $request,
        int $invoice,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'invoices.update',
        );

        $invoiceRecord = $this->tenantInvoice(
            $user,
            $invoice,
        );

        abort_unless(
            $invoiceRecord->is_editable,
            422,
            'Only draft invoices can be edited.',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(
                $user,
                $request,
            ),
        );

        $customer = $this->tenantCustomer(
            $user,
            (int) $validated[
                'customer_id'
            ],
        );

        try {
            DB::transaction(
                function () use (
                    $invoiceRecord,
                    $validated,
                    $customer,
                    $user,
                ): void {
                    $lockedInvoice = Invoice::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->whereKey(
                            $invoiceRecord->id,
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (!$lockedInvoice->is_editable) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'Only draft invoices can be edited.',
                        ]);
                    }

                    $lockedInvoice->update([
                        'repair_job_id' =>
                            $validated[
                                'repair_job_id'
                            ] ?? null,

                        'customer_id' =>
                            $customer->id,

                        'customer_name' =>
                            $customer->name,

                        'customer_phone' =>
                            $customer->phone,

                        'customer_email' =>
                            $customer->email,

                        'customer_address' =>
                            $customer->address,

                        'invoice_date' =>
                            $validated[
                                'invoice_date'
                            ],

                        'due_date' =>
                            $validated['due_date']
                            ?? null,

                        'discount' =>
                            $validated['discount'],

                        'notes' =>
                            $validated['notes']
                            ?? null,

                        'terms' =>
                            $validated['terms']
                            ?? null,
                    ]);

                    $this->invoiceService
                        ->refreshTotals(
                            (int) $user
                                ->business_id,
                            $lockedInvoice->id,
                        );
                },
                3,
            );

            return $this->responseService->success(
                'Invoice updated successfully.',
                'business.invoices.edit',
                [
                    'invoice' =>
                        $invoiceRecord->id,
                ],
            );
        } catch (
            ValidationException $exception
        ) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the invoice.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $invoice,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'invoices.delete',
        );

        $invoiceRecord = $this->tenantInvoice(
            $user,
            $invoice,
        );

        try {
            DB::transaction(
                function () use (
                    $invoiceRecord,
                    $user,
                ): void {
                    $lockedInvoice = Invoice::query()
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->whereKey(
                            $invoiceRecord->id,
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (!$lockedInvoice->is_editable) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'Only draft invoices can be deleted.',
                        ]);
                    }

                    $hasPayments =
                        InvoicePayment::query()
                            ->where(
                                'business_id',
                                $user->business_id,
                            )
                            ->where(
                                'invoice_id',
                                $lockedInvoice->id,
                            )
                            ->exists();

                    if ($hasPayments) {
                        throw ValidationException::withMessages([
                            'invoice' =>
                                'An invoice containing payments cannot be deleted.',
                        ]);
                    }

                    $lockedInvoice->delete();
                },
                3,
            );

            return $this->responseService->success(
                'Invoice deleted successfully.',
                'business.invoices.index',
            );
        } catch (
            ValidationException $exception
        ) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the invoice.',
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

    private function tenantCustomer(
        User $user,
        int $customerId,
    ): Customer {
        return Customer::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->whereKey(
                $customerId,
            )
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(
        User $user,
        Request $request,
    ): array {
        $customerId = (int) $request->input(
            'customer_id',
        );

        return [
            'customer_id' => [
                'required',
                'integer',

                Rule::exists(
                    'customers',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $user->business_id,
                    ),
                ),
            ],

            'repair_job_id' => [
                'nullable',
                'integer',

                Rule::exists(
                    'repair_jobs',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'customer_id',
                            $customerId,
                        ),
                ),
            ],

            'invoice_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:invoice_date',
            ],

            'discount' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'terms' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'repair_job_id' => filled(
                $request->input(
                    'repair_job_id',
                ),
            )
                ? $request->input(
                    'repair_job_id',
                )
                : null,

            'due_date' => filled(
                $request->input(
                    'due_date',
                ),
            )
                ? $request->input(
                    'due_date',
                )
                : null,

            'discount' => filled(
                $request->input(
                    'discount',
                ),
            )
                ? $request->input(
                    'discount',
                )
                : '0.00',

            'notes' =>
                $this->nullableTrimmed(
                    $request->input(
                        'notes',
                    ),
                ),

            'terms' =>
                $this->nullableTrimmed(
                    $request->input(
                        'terms',
                    ),
                ),
        ]);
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

    private function businessCurrency(
        User $user,
    ): string {
        $business = Business::query()
            ->whereKey(
                $user->business_id,
            )
            ->first();

        if ($business === null) {
            throw new RuntimeException(
                'The business currency is unavailable.',
            );
        }

        $currency = $business->currency;

        if ($currency instanceof BackedEnum) {
            return (string) $currency->value;
        }

        return (string) $currency;
    }

    private function generateInvoiceNumber(
        int $businessId,
    ): string {
        for (
            $attempt = 0;
            $attempt < 20;
            $attempt++
        ) {
            $invoiceNumber = sprintf(
                'INV-%s-%s',
                now()->format('Ymd'),
                Str::upper(
                    Str::random(8),
                ),
            );

            $exists = Invoice::query()
                ->where(
                    'business_id',
                    $businessId,
                )
                ->where(
                    'invoice_number',
                    $invoiceNumber,
                )
                ->exists();

            if (!$exists) {
                return $invoiceNumber;
            }
        }

        throw new RuntimeException(
            'Unable to generate a unique invoice number.',
        );
    }

    private function isOverdue(
        Invoice $invoice,
    ): bool {
        return (
            $invoice->due_date !== null &&
            $invoice->due_date->isBefore(
                today(),
            ) &&
            (float) $invoice->balance_due > 0 &&
            !in_array(
                $invoice->status,
                [
                    Invoice::STATUS_PAID,
                    Invoice::STATUS_VOID,
                ],
                true,
            )
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceDetails(
        Invoice $invoice,
    ): array {
        return [
            'id' =>
                $invoice->id,

            'repair_job_id' =>
                $invoice->repair_job_id,

            'customer_id' =>
                $invoice->customer_id,

            'invoice_number' =>
                $invoice->invoice_number,

            'status' =>
                $invoice->status,

            'status_label' =>
                $invoice->status_label,

            'currency' =>
                $invoice->currency,

            'customer_name' =>
                $invoice->customer_name,

            'customer_phone' =>
                $invoice->customer_phone,

            'customer_email' =>
                $invoice->customer_email,

            'customer_address' =>
                $invoice->customer_address,

            'invoice_date' =>
                $invoice
                    ->invoice_date
                    ?->format('Y-m-d'),

            'due_date' =>
                $invoice
                    ->due_date
                    ?->format('Y-m-d'),

            'issued_at' =>
                $invoice
                    ->issued_at
                    ?->format(
                        'd M Y, h:i A',
                    ),

            'paid_at' =>
                $invoice
                    ->paid_at
                    ?->format(
                        'd M Y, h:i A',
                    ),

            'voided_at' =>
                $invoice
                    ->voided_at
                    ?->format(
                        'd M Y, h:i A',
                    ),

            'subtotal' =>
                $invoice->subtotal,

            'discount' =>
                $invoice->discount,

            'tax' =>
                $invoice->tax,

            'total' =>
                $invoice->total,

            'paid_amount' =>
                $invoice->paid_amount,

            'balance_due' =>
                $invoice->balance_due,

            'notes' =>
                $invoice->notes,

            'terms' =>
                $invoice->terms,

            'is_editable' =>
                $invoice->is_editable,

            'is_issuable' =>
                $invoice->is_issuable,

            'is_payable' =>
                $invoice->is_payable,

            'is_voidable' =>
                $invoice->is_voidable,

            'is_overdue' =>
                $this->isOverdue(
                    $invoice,
                ),

            'repair_job' =>
                $invoice->repairJob
                    ? [
                        'id' =>
                            $invoice
                                ->repairJob
                                ->id,

                        'job_number' =>
                            $invoice
                                ->repairJob
                                ->job_number,

                        'status' =>
                            $invoice
                                ->repairJob
                                ->status,
                    ]
                    : null,

            'creator' =>
                $invoice->creator
                    ? [
                        'id' =>
                            $invoice
                                ->creator
                                ->id,

                        'name' =>
                            $invoice
                                ->creator
                                ->name,

                        'email' =>
                            $invoice
                                ->creator
                                ->email,
                    ]
                    : null,

            'created_at' =>
                $invoice
                    ->created_at
                    ?->format(
                        'd M Y, h:i A',
                    ),
        ];
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     phone: string|null,
     *     email: string|null,
     *     address: string|null
     * }>
     */
    private function customerOptions(
        User $user,
        ?Invoice $invoice = null,
    ): array {
        return Customer::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                function ($query) use (
                    $invoice,
                ): void {
                    $query->where(
                        'status',
                        'active',
                    );

                    if (
                        $invoice?->customer_id
                        !== null
                    ) {
                        $query->orWhereKey(
                            $invoice->customer_id,
                        );
                    }
                },
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
                'email',
                'address',
            ])
            ->map(
                fn (
                    Customer $customer,
                ): array => [
                    'id' =>
                        $customer->id,

                    'name' =>
                        $customer->name,

                    'phone' =>
                        $customer->phone,

                    'email' =>
                        $customer->email,

                    'address' =>
                        $customer->address,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function repairJobOptions(
        User $user,
        ?Invoice $invoice = null,
    ): array {
        return RepairJob::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->with([
                'customer:id,name',
                'device:id,device_type,brand,model,serial_number,imei',
            ])
            ->when(
                $invoice?->repair_job_id
                !== null,
                function ($query) use (
                    $invoice,
                ): void {
                    $query->orderByRaw(
                        'id = ? desc',
                        [
                            $invoice
                                ->repair_job_id,
                        ],
                    );
                },
            )
            ->latest('id')
            ->get()
            ->map(
                fn (
                    RepairJob $repairJob,
                ): array => [
                    'id' =>
                        $repairJob->id,

                    'customer_id' =>
                        $repairJob
                            ->customer_id,

                    'job_number' =>
                        $repairJob
                            ->job_number,

                    'status' =>
                        $repairJob->status,

                    'status_label' =>
                        $repairJob
                            ->status_label,

                    'customer_name' =>
                        $repairJob
                            ->customer
                            ?->name,

                    'device' =>
                        $repairJob->device
                            ? [
                                'id' =>
                                    $repairJob
                                        ->device
                                        ->id,

                                'display_name' =>
                                    $repairJob
                                        ->device
                                        ->display_name,

                                'serial_number' =>
                                    $repairJob
                                        ->device
                                        ->serial_number,

                                'imei' =>
                                    $repairJob
                                        ->device
                                        ->imei,
                            ]
                            : null,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function repairJobServiceOptions(
        User $user,
        Invoice $invoice,
    ): array {
        if (
            $invoice->repair_job_id === null
        ) {
            return [];
        }

        return RepairJobService::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'repair_job_id',
                $invoice->repair_job_id,
            )
            ->orderBy('id')
            ->get()
            ->map(
                fn (
                    RepairJobService $service,
                ): array => [
                    'id' =>
                        $service->id,

                    'service_id' =>
                        $service->service_id,

                    'name' =>
                        $service
                            ->service_name,

                    'code' =>
                        $service
                            ->service_code,

                    'description' =>
                        $service
                            ->description,

                    'quantity' =>
                        $service->quantity,

                    'unit_price' =>
                        $service
                            ->unit_price,

                    'subtotal' =>
                        $service->subtotal,

                    'discount' =>
                        $service
                            ->discount_amount,

                    'total' =>
                        $service
                            ->total_amount,

                    'notes' =>
                        $service->notes,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function repairJobPartOptions(
        User $user,
        Invoice $invoice,
    ): array {
        if (
            $invoice->repair_job_id === null
        ) {
            return [];
        }

        return RepairJobPart::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'repair_job_id',
                $invoice->repair_job_id,
            )
            ->orderBy('id')
            ->get()
            ->map(
                fn (
                    RepairJobPart $part,
                ): array => [
                    'id' =>
                        $part->id,

                    'inventory_item_id' =>
                        $part
                            ->inventory_item_id,

                    'name' =>
                        $part->part_name,

                    'sku' =>
                        $part->part_sku,

                    'description' =>
                        $part
                            ->part_description,

                    'unit' =>
                        $part->part_unit,

                    'quantity' =>
                        $part->quantity,

                    'unit_price' =>
                        $part
                            ->selling_price,

                    'subtotal' =>
                        $part->subtotal,

                    'discount' =>
                        $part->discount,

                    'total' =>
                        $part->total,

                    'notes' =>
                        $part->notes,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function statusOptions(): array
    {
        return collect(
            Invoice::STATUSES,
        )
            ->map(
                fn (
                    string $status,
                ): array => [
                    'label' =>
                        str($status)
                            ->replace(
                                '_',
                                ' ',
                            )
                            ->title()
                            ->toString(),

                    'value' =>
                        $status,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function itemTypeOptions(): array
    {
        return collect(
            InvoiceItem::TYPES,
        )
            ->map(
                fn (
                    string $type,
                ): array => [
                    'label' =>
                        str($type)
                            ->title()
                            ->toString(),

                    'value' =>
                        $type,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function paymentMethodOptions(): array
    {
        return collect(
            InvoicePayment::
                PAYMENT_METHODS,
        )
            ->map(
                fn (
                    string $method,
                ): array => [
                    'label' =>
                        str($method)
                            ->replace(
                                '_',
                                ' ',
                            )
                            ->title()
                            ->toString(),

                    'value' =>
                        $method,
                ],
            )
            ->all();
    }
}