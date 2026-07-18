<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class ExpenseCategoryController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(
        Request $request,
    ): Response {
        $user = $this->businessUser(
            $request,
        );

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
                    ExpenseCategory::STATUSES,
                ),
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

        $status =
            $validated['status'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $categories = ExpenseCategory::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->search(
                $search,
            )
            ->when(
                filled($status),
                fn ($query) =>
                    $query->where(
                        'status',
                        $status,
                    ),
            )
            ->withCount([
                'expenses',
            ])
            ->latest('id')
            ->paginate(
                $perPage,
            )
            ->withQueryString()
            ->through(
                fn (ExpenseCategory $category): array => [
                    'id' =>
                        $category->id,

                    'name' =>
                        $category->name,

                    'status' =>
                        $category->status,

                    'status_label' =>
                        $category->status_label,

                    'description' =>
                        $category->description,

                    'expenses_count' =>
                        $category->expenses_count,

                    'created_at' =>
                        $category->created_at?->format(
                            'Y-m-d H:i',
                        ),

                    'updated_at' =>
                        $category->updated_at?->format(
                            'Y-m-d H:i',
                        ),
                ],
            );

        return $this->responseService->render(
            'Business/ExpenseCategories/Index',
            [
                'categories' =>
                    $categories,

                'statuses' =>
                    $this->statusOptions(),

                'filters' => [
                    'search' =>
                        $search ?? '',

                    'status' =>
                        $status,

                    'per_page' =>
                        $perPage,
                ],
            ],
        );
    }

    public function create(
        Request $request,
    ): Response {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'expenses.create',
        );

        return $this->responseService->render(
            'Business/ExpenseCategories/Create',
            [
                'statuses' =>
                    $this->statusOptions(),

                'defaults' => [
                    'name' =>
                        '',

                    'status' =>
                        ExpenseCategory::STATUS_ACTIVE,

                    'description' =>
                        '',
                ],
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'expenses.create',
        );

        $this->normalizeInput(
            $request,
        );

        $validated = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:255',

                    Rule::unique(
                        'expense_categories',
                        'name',
                    )->where(
                        fn ($query) =>
                            $query->where(
                                'business_id',
                                $user->business_id,
                            ),
                    ),
                ],

                'status' => [
                    'required',
                    Rule::in(
                        ExpenseCategory::STATUSES,
                    ),
                ],

                'description' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ],
            $this->validationMessages(),
        );

        try {
            $category =
                ExpenseCategory::query()
                    ->create([
                        'business_id' =>
                            $user->business_id,

                        'name' =>
                            $validated['name'],

                        'status' =>
                            $validated['status'],

                        'description' =>
                            $validated['description']
                            ?? null,
                    ]);

            return $this->responseService->success(
                'Expense category created successfully.',
                'business.expense-categories.edit',
                [
                    'expense_category' =>
                        $category->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the expense category.',
            );
        }
    }

    public function edit(
        Request $request,
        int $expenseCategory,
    ): Response {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'expenses.update',
        );

        $category = $this->tenantCategory(
            $user,
            $expenseCategory,
        );

        $category->loadCount([
            'expenses',
        ]);

        return $this->responseService->render(
            'Business/ExpenseCategories/Edit',
            [
                'category' => [
                    'id' =>
                        $category->id,

                    'name' =>
                        $category->name,

                    'status' =>
                        $category->status,

                    'status_label' =>
                        $category->status_label,

                    'description' =>
                        $category->description,

                    'expenses_count' =>
                        $category->expenses_count,

                    'created_at' =>
                        $category->created_at?->format(
                            'Y-m-d H:i',
                        ),

                    'updated_at' =>
                        $category->updated_at?->format(
                            'Y-m-d H:i',
                        ),
                ],

                'statuses' =>
                    $this->statusOptions(),
            ],
        );
    }

    public function update(
        Request $request,
        int $expenseCategory,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'expenses.update',
        );

        $category = $this->tenantCategory(
            $user,
            $expenseCategory,
        );

        $this->normalizeInput(
            $request,
        );

        $validated = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:255',

                    Rule::unique(
                        'expense_categories',
                        'name',
                    )
                        ->where(
                            fn ($query) =>
                                $query->where(
                                    'business_id',
                                    $user->business_id,
                                ),
                        )
                        ->ignore(
                            $category->id,
                        ),
                ],

                'status' => [
                    'required',
                    Rule::in(
                        ExpenseCategory::STATUSES,
                    ),
                ],

                'description' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ],
            $this->validationMessages(),
        );

        try {
            $category->update([
                'name' =>
                    $validated['name'],

                'status' =>
                    $validated['status'],

                'description' =>
                    $validated['description']
                    ?? null,
            ]);

            return $this->responseService->success(
                'Expense category updated successfully.',
                'business.expense-categories.edit',
                [
                    'expense_category' =>
                        $category->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the expense category.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $expenseCategory,
    ): RedirectResponse {
        $user = $this->businessUser(
            $request,
        );

        $this->ensureCan(
            $user,
            'expenses.delete',
        );

        $category = $this->tenantCategory(
            $user,
            $expenseCategory,
        );

        if (
            $category->expenses()
                ->exists()
        ) {
            return $this->responseService->fail(
                'This category cannot be deleted because it is used by one or more expenses.',
            );
        }

        try {
            $category->delete();

            return $this->responseService->success(
                'Expense category deleted successfully.',
                'business.expense-categories.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the expense category.',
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

    private function tenantCategory(
        User $user,
        int $categoryId,
    ): ExpenseCategory {
        return ExpenseCategory::query()
            ->forBusiness(
                (int) $user->business_id,
            )
            ->whereKey(
                $categoryId,
            )
            ->firstOrFail();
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
                'value' =>
                    ExpenseCategory::STATUS_ACTIVE,

                'label' =>
                    'Active',
            ],

            [
                'value' =>
                    ExpenseCategory::STATUS_INACTIVE,

                'label' =>
                    'Inactive',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.required' =>
                'Enter the expense category name.',

            'name.max' =>
                'The category name may not exceed 255 characters.',

            'name.unique' =>
                'An expense category with this name already exists.',

            'status.required' =>
                'Select the category status.',

            'status.in' =>
                'The selected category status is invalid.',

            'description.max' =>
                'The description may not exceed 5000 characters.',
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'name' =>
                trim(
                    (string) $request->input(
                        'name',
                    ),
                ),

            'description' =>
                $this->nullableTrimmed(
                    $request->input(
                        'description',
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
}