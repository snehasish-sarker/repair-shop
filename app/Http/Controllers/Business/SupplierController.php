<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class SupplierController extends Controller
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
            'suppliers.view',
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
                    Supplier::STATUSES,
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

        $search = trim(
            (string) ($validated['search'] ?? ''),
        );

        $status = $validated['status'] ?? null;

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $suppliers = Supplier::query()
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
                                    'contact_person',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'email',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'phone',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'alternate_phone',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'tax_number',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'city',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'country',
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
            'Business/Suppliers/Index',
            [
                'suppliers' => $this
                    ->responseService
                    ->pagination(
                        $suppliers,
                        fn (Supplier $supplier): array => [
                            'id' => $supplier->id,
                            'name' => $supplier->name,

                            'contact_person' =>
                                $supplier->contact_person,

                            'email' =>
                                $supplier->email,

                            'phone' =>
                                $supplier->phone,

                            'alternate_phone' =>
                                $supplier->alternate_phone,

                            'full_address' =>
                                $supplier->full_address,

                            'tax_number' =>
                                $supplier->tax_number,

                            'status' =>
                                $supplier->status,

                            'created_at' =>
                                $supplier
                                    ->created_at
                                    ?->format(
                                        'd M Y, h:i A',
                                    ),
                        ],
                    ),

                'statuses' =>
                    $this->statusOptions(),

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
            'suppliers.create',
        );

        return $this->responseService->render(
            'Business/Suppliers/Create',
            [
                'statuses' =>
                    $this->statusOptions(),
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'suppliers.create',
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                ): void {
                    Supplier::query()->create([
                        'business_id' =>
                            $user->business_id,

                        ...$validated,
                    ]);
                },
                3,
            );

            return $this->responseService->success(
                'Supplier created successfully.',
                'business.suppliers.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the supplier.',
            );
        }
    }

    public function edit(
        Request $request,
        int $supplier,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'suppliers.update',
        );

        $supplierRecord =
            $this->tenantSupplier(
                $user,
                $supplier,
            );

        return $this->responseService->render(
            'Business/Suppliers/Edit',
            [
                'supplier' => [
                    'id' =>
                        $supplierRecord->id,

                    'name' =>
                        $supplierRecord->name,

                    'contact_person' =>
                        $supplierRecord
                            ->contact_person,

                    'email' =>
                        $supplierRecord->email,

                    'phone' =>
                        $supplierRecord->phone,

                    'alternate_phone' =>
                        $supplierRecord
                            ->alternate_phone,

                    'address_line_1' =>
                        $supplierRecord
                            ->address_line_1,

                    'address_line_2' =>
                        $supplierRecord
                            ->address_line_2,

                    'city' =>
                        $supplierRecord->city,

                    'state' =>
                        $supplierRecord->state,

                    'postal_code' =>
                        $supplierRecord
                            ->postal_code,

                    'country' =>
                        $supplierRecord->country,

                    'tax_number' =>
                        $supplierRecord
                            ->tax_number,

                    'notes' =>
                        $supplierRecord->notes,

                    'status' =>
                        $supplierRecord->status,
                ],

                'statuses' =>
                    $this->statusOptions(),
            ],
        );
    }

    public function update(
        Request $request,
        int $supplier,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'suppliers.update',
        );

        $supplierRecord =
            $this->tenantSupplier(
                $user,
                $supplier,
            );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $supplierRecord,
                ): void {
                    $supplierRecord->update(
                        $validated,
                    );
                },
                3,
            );

            return $this->responseService->success(
                'Supplier updated successfully.',
                'business.suppliers.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the supplier.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $supplier,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'suppliers.delete',
        );

        $supplierRecord =
            $this->tenantSupplier(
                $user,
                $supplier,
            );

        try {
            DB::transaction(
                function () use (
                    $supplierRecord,
                ): void {
                    $supplierRecord->delete();
                },
                3,
            );

            return $this->responseService->success(
                'Supplier deleted successfully.',
                'business.suppliers.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the supplier.',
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

    private function tenantSupplier(
        User $user,
        int $supplierId,
    ): Supplier {
        return Supplier::query()
            ->whereKey($supplierId)
            ->where(
                'business_id',
                $user->business_id,
            )
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'alternate_phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'address_line_1' => [
                'nullable',
                'string',
                'max:255',
            ],

            'address_line_2' => [
                'nullable',
                'string',
                'max:255',
            ],

            'city' => [
                'nullable',
                'string',
                'max:255',
            ],

            'state' => [
                'nullable',
                'string',
                'max:255',
            ],

            'postal_code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'country' => [
                'nullable',
                'string',
                'max:255',
            ],

            'tax_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'status' => [
                'required',
                Rule::in(
                    Supplier::STATUSES,
                ),
            ],
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'name' => trim(
                (string) $request->input(
                    'name',
                ),
            ),

            'contact_person' =>
                $this->nullableTrimmed(
                    $request->input(
                        'contact_person',
                    ),
                ),

            'email' =>
                $this->nullableTrimmed(
                    $request->input('email'),
                ),

            'phone' =>
                $this->nullableTrimmed(
                    $request->input('phone'),
                ),

            'alternate_phone' =>
                $this->nullableTrimmed(
                    $request->input(
                        'alternate_phone',
                    ),
                ),

            'address_line_1' =>
                $this->nullableTrimmed(
                    $request->input(
                        'address_line_1',
                    ),
                ),

            'address_line_2' =>
                $this->nullableTrimmed(
                    $request->input(
                        'address_line_2',
                    ),
                ),

            'city' =>
                $this->nullableTrimmed(
                    $request->input('city'),
                ),

            'state' =>
                $this->nullableTrimmed(
                    $request->input('state'),
                ),

            'postal_code' =>
                $this->nullableTrimmed(
                    $request->input(
                        'postal_code',
                    ),
                ),

            'country' =>
                $this->nullableTrimmed(
                    $request->input('country'),
                ),

            'tax_number' =>
                $this->nullableTrimmed(
                    $request->input(
                        'tax_number',
                    ),
                ),

            'notes' =>
                $this->nullableTrimmed(
                    $request->input('notes'),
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

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function statusOptions(): array
    {
        return collect(
            Supplier::STATUSES,
        )
            ->map(
                fn (string $status): array => [
                    'label' => str($status)
                        ->title()
                        ->toString(),

                    'value' => $status,
                ],
            )
            ->all();
    }
}