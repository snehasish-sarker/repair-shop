<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CashRegisterSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\ExpenseService;
use App\Services\ResponseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly ExpenseService $expenseService,
        private readonly CashRegisterService $cashRegisterService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'expenses.view',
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
                    Expense::STATUSES,
                ),
            ],
            'expense_category_id' => [
                'nullable',
                'integer',
                Rule::exists(
                    'expense_categories',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $user->business_id,
                    ),
                ),
            ],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists(
                    'suppliers',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $user->business_id,
                    ),
                ),
            ],
            'payment_method' => [
                'nullable',
                Rule::in(
                    Expense::PAYMENT_METHODS,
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

        $search = $this->nullableTrimmed(
            $validated['search'] ?? null,
        );

        $status = $validated['status'] ?? null;

        $categoryId = isset(
            $validated['expense_category_id'],
        )
            ? (int) $validated['expense_category_id']
            : null;

        $supplierId = isset(
            $validated['supplier_id'],
        )
            ? (int) $validated['supplier_id']
            : null;

        $paymentMethod =
            $validated['payment_method'] ?? null;

        $dateFrom =
            $validated['date_from'] ?? null;

        $dateTo =
            $validated['date_to'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $query = Expense::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->search($search)
            ->status($status)
            ->category($categoryId)
            ->supplier($supplierId)
            ->paymentMethod($paymentMethod)
            ->dateBetween(
                $dateFrom,
                $dateTo,
            );

        $summary = [
            'recorded_count' => (clone $query)
                ->recorded()
                ->count(),

            'recorded_total' => $this->formatMoney(
                (clone $query)
                    ->recorded()
                    ->sum('amount'),
            ),

            'voided_count' => (clone $query)
                ->voided()
                ->count(),

            'voided_total' => $this->formatMoney(
                (clone $query)
                    ->voided()
                    ->sum('amount'),
            ),
        ];

        $expenses = $query
            ->with([
                'category:id,name,status',
                'supplier:id,name',
                'creator:id,name,email',
                'voider:id,name,email',
            ])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(
                fn (Expense $expense): array => $this->expenseData(
                    $expense,
                ),
            );

        return $this->responseService->render(
            'Business/Expenses/Index',
            [
                'expenses' => $expenses,

                'summary' => $summary,

                'categories' => $this->categoryOptions(
                    (int) $user->business_id,
                ),

                'suppliers' => $this->supplierOptions(
                    (int) $user->business_id,
                ),

                'statuses' => $this->statusOptions(),

                'paymentMethods' =>
                    $this->paymentMethodOptions(),

                'filters' => [
                    'search' => $search ?? '',
                    'status' => $status,
                    'expense_category_id' => $categoryId,
                    'supplier_id' => $supplierId,
                    'payment_method' => $paymentMethod,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'per_page' => $perPage,
                ],
            ],
        );
    }

    public function create(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'expenses.create',
        );

        return $this->responseService->render(
            'Business/Expenses/Create',
            [
                'categories' => $this->categoryOptions(
                    (int) $user->business_id,
                ),

                'suppliers' => $this->supplierOptions(
                    (int) $user->business_id,
                ),

                'paymentMethods' =>
                    $this->paymentMethodOptions(),

                'defaults' => [
                    'expense_category_id' => null,
                    'supplier_id' => null,
                    'amount' => '0.00',
                    'expense_date' => now()->toDateString(),
                    'payee_name' => '',
                    'payment_method' =>
                        Expense::PAYMENT_METHOD_CASH,
                    'transaction_reference' => '',
                    'description' => '',
                    'notes' => '',
                ],
            ],
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'expenses.create',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->expenseRules(
                (int) $user->business_id,
            ),
            $this->validationMessages(),
        );

        $this->ensureOpenSessionForCashPayment(
            $user,
            $validated['payment_method'],
        );

        try {
            $expense = DB::transaction(function () use ($validated, $user, $request): Expense {
                $expense = $this->expenseService->createExpense(
                    businessId: (int) $user->business_id,
                    createdBy: $user->id,
                    data: $validated,
                    receipt: $request->file('receipt'),
                );

                if ($expense->payment_method === Expense::PAYMENT_METHOD_CASH) {
                    $this->cashRegisterService->recordExpensePayment(
                        $expense,
                        $user,
                    );
                }

                return $expense;
            }, 3);

            return $this->responseService->success(
                'Expense recorded successfully.',
                'business.expenses.edit',
                [
                    'expense' => $expense->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to record the expense.',
            );
        }
    }

    public function edit(
        Request $request,
        int $expense,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'expenses.view',
        );

        $expenseRecord = $this->tenantExpense(
            $user,
            $expense,
        );

        $expenseRecord->load([
            'category:id,name,status',
            'supplier:id,name',
            'creator:id,name,email',
            'voider:id,name,email',
        ]);

        return $this->responseService->render(
            'Business/Expenses/Edit',
            [
                'expense' => $this->expenseData(
                    $expenseRecord,
                ),

                'categories' => $this->categoryOptions(
                    (int) $user->business_id,
                    $expenseRecord->expense_category_id,
                ),

                'suppliers' => $this->supplierOptions(
                    (int) $user->business_id,
                ),

                'paymentMethods' =>
                    $this->paymentMethodOptions(),
            ],
        );
    }

    public function update(
        Request $request,
        int $expense,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'expenses.update',
        );

        $expenseRecord = $this->tenantExpense(
            $user,
            $expense,
        );

        abort_unless(
            $expenseRecord->is_editable,
            422,
            'Only recorded expenses can be edited.',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            [
                ...$this->expenseRules(
                    (int) $user->business_id,
                    $expenseRecord->expense_category_id,
                ),

                'remove_receipt' => [
                    'nullable',
                    'boolean',
                ],
            ],
            $this->validationMessages(),
        );

        try {
            DB::transaction(function () use ($validated, $user, $expenseRecord, $request): void {
                $expense = $this->expenseService->updateExpense(
                    businessId: (int) $user->business_id,
                    expenseId: $expenseRecord->id,
                    data: $validated,
                    receipt: $request->file('receipt'),
                    removeReceipt: (bool) (
                        $validated['remove_receipt'] ?? false
                    ),
                );

                $this->cashRegisterService->syncExpensePayment(
                    $expense,
                    $user,
                );
            }, 3);

            return $this->responseService->success(
                'Expense updated successfully.',
                'business.expenses.edit',
                [
                    'expense' => $expenseRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the expense.',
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

    private function ensureOpenSessionForCashPayment(
        User $user,
        string $paymentMethod,
    ): void {
        if ($paymentMethod !== Expense::PAYMENT_METHOD_CASH) {
            return;
        }

        $hasOpenSession = CashRegisterSession::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->open()
            ->exists();

        if (!$hasOpenSession) {
            throw ValidationException::withMessages([
                'payment_method' =>
                    'Open a cash register session before recording a cash expense.',
            ]);
        }
    }

    private function tenantExpense(
        User $user,
        int $expenseId,
    ): Expense {
        return Expense::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->whereKey($expenseId)
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function expenseRules(
        int $businessId,
        ?int $currentCategoryId = null,
    ): array {
        return [
            'expense_category_id' => [
                'required',
                'integer',

                Rule::exists(
                    'expense_categories',
                    'id',
                )->where(
                    function ($query) use (
                        $businessId,
                        $currentCategoryId,
                    ): void {
                        $query
                            ->where(
                                'business_id',
                                $businessId,
                            )
                            ->where(
                                function ($query) use (
                                    $currentCategoryId,
                                ): void {
                                    $query->where(
                                        'status',
                                        ExpenseCategory::STATUS_ACTIVE,
                                    );

                                    if ($currentCategoryId !== null) {
                                        $query->orWhere(
                                            'id',
                                            $currentCategoryId,
                                        );
                                    }
                                },
                            );
                    },
                ),
            ],

            'supplier_id' => [
                'nullable',
                'integer',

                Rule::exists(
                    'suppliers',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'business_id',
                        $businessId,
                    ),
                ),
            ],

            'amount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:9999999999999.99',
            ],

            'expense_date' => [
                'required',
                'date',
            ],

            'payee_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'payment_method' => [
                'required',
                Rule::in(
                    Expense::PAYMENT_METHODS,
                ),
            ],

            'transaction_reference' => [
                'nullable',
                'string',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'receipt' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'expense_category_id.required' =>
                'Select an expense category.',

            'expense_category_id.exists' =>
                'The selected expense category is invalid or inactive.',

            'supplier_id.exists' =>
                'The selected supplier is invalid.',

            'amount.required' =>
                'Enter the expense amount.',

            'amount.numeric' =>
                'The expense amount must be numeric.',

            'amount.decimal' =>
                'The expense amount may contain up to two decimal places.',

            'amount.gt' =>
                'The expense amount must be greater than zero.',

            'expense_date.required' =>
                'Enter the expense date.',

            'expense_date.date' =>
                'The expense date is invalid.',

            'payment_method.required' =>
                'Select a payment method.',

            'payment_method.in' =>
                'The selected payment method is invalid.',

            'description.required' =>
                'Enter the expense description.',

            'description.max' =>
                'The description may not exceed 255 characters.',

            'payee_name.max' =>
                'The payee name may not exceed 255 characters.',

            'transaction_reference.max' =>
                'The transaction reference may not exceed 255 characters.',

            'notes.max' =>
                'The notes may not exceed 5000 characters.',

            'receipt.file' =>
                'The receipt must be a valid file.',

            'receipt.mimes' =>
                'The receipt must be a JPG, PNG, WebP, or PDF file.',

            'receipt.max' =>
                'The receipt may not exceed 5 MB.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function expenseData(Expense $expense): array
    {
        return [
            'id' => $expense->id,
            'expense_category_id' =>
                $expense->expense_category_id,
            'supplier_id' => $expense->supplier_id,
            'expense_number' => $expense->expense_number,
            'status' => $expense->status,
            'status_label' => $expense->status_label,
            'currency' => $expense->currency,
            'amount' => $expense->amount,

            'expense_date' => $expense->expense_date?->format(
                'Y-m-d',
            ),

            'category_name' => $expense->category_name,
            'supplier_name' => $expense->supplier_name,
            'payee_name' => $expense->payee_name,
            'payment_method' => $expense->payment_method,
            'payment_method_label' =>
                $expense->payment_method_label,
            'transaction_reference' =>
                $expense->transaction_reference,
            'description' => $expense->description,
            'notes' => $expense->notes,
            'receipt_url' => $expense->receipt_url,
            'receipt_original_name' =>
                $expense->receipt_original_name,
            'has_receipt' => $expense->has_receipt,

            'voided_at' => $expense->voided_at?->format(
                'Y-m-d H:i',
            ),

            'void_reason' => $expense->void_reason,
            'is_editable' => $expense->is_editable,
            'is_voidable' => $expense->is_voidable,

            'creator' => $expense->creator
                ? [
                    'id' => $expense->creator->id,
                    'name' => $expense->creator->name,
                    'email' => $expense->creator->email,
                ]
                : null,

            'voider' => $expense->voider
                ? [
                    'id' => $expense->voider->id,
                    'name' => $expense->voider->name,
                    'email' => $expense->voider->email,
                ]
                : null,

            'created_at' => $expense->created_at?->format(
                'Y-m-d H:i',
            ),

            'updated_at' => $expense->updated_at?->format(
                'Y-m-d H:i',
            ),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categoryOptions(
        int $businessId,
        ?int $includeCategoryId = null,
    ): array {
        return ExpenseCategory::query()
            ->forBusiness($businessId)
            ->where(
                function (Builder $query) use (
                    $includeCategoryId,
                ): void {
                    $query->where(
                        'status',
                        ExpenseCategory::STATUS_ACTIVE,
                    );

                    if ($includeCategoryId !== null) {
                        $query->orWhereKey(
                            $includeCategoryId,
                        );
                    }
                },
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'status',
            ])
            ->map(
                fn (ExpenseCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'status' => $category->status,
                    'status_label' =>
                        $category->status_label,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function supplierOptions(
        int $businessId,
    ): array {
        return Supplier::query()
            ->where(
                'business_id',
                $businessId,
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ])
            ->map(
                fn (Supplier $supplier): array => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     value: string,
     *     label: string
     * }>
     */
    private function statusOptions(): array
    {
        return [
            [
                'value' => Expense::STATUS_RECORDED,
                'label' => 'Recorded',
            ],
            [
                'value' => Expense::STATUS_VOIDED,
                'label' => 'Voided',
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     value: string,
     *     label: string
     * }>
     */
    private function paymentMethodOptions(): array
    {
        return [
            [
                'value' =>
                    Expense::PAYMENT_METHOD_CASH,
                'label' => 'Cash',
            ],
            [
                'value' =>
                    Expense::PAYMENT_METHOD_CARD,
                'label' => 'Card',
            ],
            [
                'value' =>
                    Expense::PAYMENT_METHOD_BANK_TRANSFER,
                'label' => 'Bank Transfer',
            ],
            [
                'value' =>
                    Expense::PAYMENT_METHOD_MOBILE_BANKING,
                'label' => 'Mobile Banking',
            ],
            [
                'value' =>
                    Expense::PAYMENT_METHOD_CHEQUE,
                'label' => 'Cheque',
            ],
            [
                'value' =>
                    Expense::PAYMENT_METHOD_OTHER,
                'label' => 'Other',
            ],
        ];
    }

    private function normalizeInput(Request $request): void
    {
        $request->merge([
            'expense_category_id' => filled(
                $request->input(
                    'expense_category_id',
                ),
            )
                ? (int) $request->input(
                    'expense_category_id',
                )
                : null,

            'supplier_id' => filled(
                $request->input('supplier_id'),
            )
                ? (int) $request->input(
                    'supplier_id',
                )
                : null,

            'amount' => trim(
                (string) $request->input(
                    'amount',
                ),
            ),

            'payee_name' => $this->nullableTrimmed(
                $request->input(
                    'payee_name',
                ),
            ),

            'transaction_reference' =>
                $this->nullableTrimmed(
                    $request->input(
                        'transaction_reference',
                    ),
                ),

            'description' => trim(
                (string) $request->input(
                    'description',
                ),
            ),

            'notes' => $this->nullableTrimmed(
                $request->input('notes'),
            ),

            'remove_receipt' => $request->boolean(
                'remove_receipt',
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

    private function formatMoney(mixed $amount): string
    {
        return number_format(
            (float) $amount,
            2,
            '.',
            '',
        );
    }
}