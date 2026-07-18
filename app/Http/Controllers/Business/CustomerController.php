<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class CustomerController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(
        Request $request,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'customers.view',
        );

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'active',
                    'inactive',
                ]),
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
            (string) ($validated['search'] ?? ''),
        );

        $status = $validated['status'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $customers = Customer::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use (
                            $search,
                        ): void {
                            $query
                                ->where(
                                    'name',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'phone',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'email',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'address',
                                    'like',
                                    "%{$search}%",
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
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/Customers/Index',
            [
                'customers' => $this
                    ->responseService
                    ->pagination(
                        $customers,
                        fn (Customer $customer): array => [
                            'id' => $customer->id,
                            'name' => $customer->name,
                            'phone' => $customer->phone,
                            'email' => $customer->email,
                            'address' => $customer->address,
                            'status' => $customer->status,
                            'created_at' => $customer
                                ->created_at
                                ?->format(
                                    'd M Y, h:i A',
                                ),
                        ],
                    ),

                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'per_page' => $perPage,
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
            'customers.create',
        );

        return $this->responseService->render(
            'Business/Customers/Create',
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'customers.create',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules($user),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                ): void {
                    Customer::query()->create([
                        'business_id' =>
                            $user->business_id,
                        'name' => $validated['name'],
                        'phone' =>
                            $validated['phone'] ?? null,
                        'email' =>
                            $validated['email'] ?? null,
                        'address' =>
                            $validated['address'] ?? null,
                        'notes' =>
                            $validated['notes'] ?? null,
                        'status' => $validated['status'],
                    ]);
                },
            );

            return $this->responseService->success(
                'Customer created successfully.',
                'business.customers.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the customer.',
            );
        }
    }

    public function edit(
        Request $request,
        int $customer,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'customers.update',
        );

        $customerRecord = $this->tenantCustomer(
            $user,
            $customer,
        );

        return $this->responseService->render(
            'Business/Customers/Edit',
            [
                'customer' => [
                    'id' => $customerRecord->id,
                    'name' => $customerRecord->name,
                    'phone' => $customerRecord->phone,
                    'email' => $customerRecord->email,
                    'address' => $customerRecord->address,
                    'notes' => $customerRecord->notes,
                    'status' => $customerRecord->status,
                ],
            ],
        );
    }

    public function update(
        Request $request,
        int $customer,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'customers.update',
        );

        $customerRecord = $this->tenantCustomer(
            $user,
            $customer,
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(
                $user,
                $customerRecord,
            ),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $customerRecord,
                ): void {
                    $customerRecord->update([
                        'name' => $validated['name'],
                        'phone' =>
                            $validated['phone'] ?? null,
                        'email' =>
                            $validated['email'] ?? null,
                        'address' =>
                            $validated['address'] ?? null,
                        'notes' =>
                            $validated['notes'] ?? null,
                        'status' => $validated['status'],
                    ]);
                },
            );

            return $this->responseService->success(
                'Customer updated successfully.',
                'business.customers.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the customer.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $customer,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'customers.delete',
        );

        $customerRecord = $this->tenantCustomer(
            $user,
            $customer,
        );

        try {
            DB::transaction(
                function () use (
                    $customerRecord,
                ): void {
                    $customerRecord->delete();
                },
            );

            return $this->responseService->success(
                'Customer deleted successfully.',
                'business.customers.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the customer.',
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

    private function tenantCustomer(
        User $user,
        int $customerId,
    ): Customer {
        return Customer::query()
            ->whereKey($customerId)
            ->where(
                'business_id',
                $user->business_id,
            )
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(
        User $user,
        ?Customer $customer = null,
    ): array {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique(
                    'customers',
                    'phone',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($customer?->id),
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique(
                    'customers',
                    'email',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($customer?->id),
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'status' => [
                'required',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'name' => trim(
                (string) $request->input('name'),
            ),

            'phone' => filled(
                $request->input('phone'),
            )
                ? trim(
                    (string) $request->input(
                        'phone',
                    ),
                )
                : null,

            'email' => filled(
                $request->input('email'),
            )
                ? strtolower(
                    trim(
                        (string) $request->input(
                            'email',
                        ),
                    ),
                )
                : null,

            'address' => filled(
                $request->input('address'),
            )
                ? trim(
                    (string) $request->input(
                        'address',
                    ),
                )
                : null,

            'notes' => filled(
                $request->input('notes'),
            )
                ? trim(
                    (string) $request->input(
                        'notes',
                    ),
                )
                : null,
        ]);
    }
}