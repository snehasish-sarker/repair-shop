<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use RuntimeException;
use Throwable;

class BusinessOwnerController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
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
                    'suspended',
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

        $status = $validated['status'] ?? '';

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $businessOwners = User::query()
            ->where('user_type', 'owner')
            ->with([
                'ownedBusiness:id,owner_id,name,status',
            ])
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where(
                                    'name',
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
                                ->orWhereHas(
                                    'ownedBusiness',
                                    fn ($businessQuery) =>
                                        $businessQuery->where(
                                            'name',
                                            'like',
                                            "%{$search}%",
                                        ),
                                );
                        },
                    );
                },
            )
            ->when(
                $status !== '',
                fn ($query) => $query->where(
                    'status',
                    $status,
                ),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Admin/BusinessOwners/Index',
            [
                'businessOwners' =>
                    $this->responseService->pagination(
                        $businessOwners,
                        fn (User $businessOwner): array => [
                            'id' => $businessOwner->id,
                            'business_id' =>
                                $businessOwner->business_id,
                            'name' => $businessOwner->name,
                            'email' => $businessOwner->email,
                            'phone' => $businessOwner->phone,
                            'status' => $businessOwner->status,
                            'created_at' => $businessOwner
                                ->created_at
                                ?->format('d M Y, h:i A'),
                            'business' =>
                                $businessOwner->ownedBusiness
                                    ? [
                                        'id' =>
                                            $businessOwner
                                                ->ownedBusiness
                                                ->id,
                                        'name' =>
                                            $businessOwner
                                                ->ownedBusiness
                                                ->name,
                                        'status' =>
                                            $businessOwner
                                                ->ownedBusiness
                                                ->status,
                                    ]
                                    : null,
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

    public function create(): Response
    {
        return $this->responseService->render(
            'Admin/BusinessOwners/Create',
            [
                'businesses' => $this->availableBusinesses(),
                'statuses' => $this->statuses(),
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists(
                    'businesses',
                    'id',
                )->whereNull('owner_id'),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'status' => [
                'required',
                Rule::in([
                    'active',
                    'inactive',
                    'suspended',
                ]),
            ],
        ]);

        try {
            DB::transaction(
                function () use ($validated): void {
                    $business = Business::query()
                        ->whereKey($validated['business_id'])
                        ->lockForUpdate()
                        ->first();

                    if (
                        $business === null ||
                        $business->owner_id !== null
                    ) {
                        throw new RuntimeException(
                            'The selected business already has an owner.',
                        );
                    }

                    $businessOwner = User::query()->create([
                        'business_id' => $business->id,
                        'user_type' => 'owner',
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'phone' =>
                            $validated['phone'] ?? null,
                        'password' => $validated['password'],
                        'status' => $validated['status'],
                    ]);

                    $business->update([
                        'owner_id' => $businessOwner->id,
                    ]);
                },
            );

            return $this->responseService->success(
                'Business owner created successfully.',
                'admin.business-owners.index',
            );
        } catch (RuntimeException $exception) {
            return $this->responseService->validationFail([
                'business_id' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the business owner.',
            );
        }
    }

    public function edit(
        int $businessOwner,
    ): Response {
        $businessOwner = User::query()
            ->where('user_type', 'owner')
            ->with([
                'ownedBusiness:id,owner_id,name,status',
            ])
            ->findOrFail($businessOwner);

        return $this->responseService->render(
            'Admin/BusinessOwners/Edit',
            [
                'businessOwner' => [
                    'id' => $businessOwner->id,
                    'business_id' =>
                        $businessOwner->business_id,
                    'name' => $businessOwner->name,
                    'email' => $businessOwner->email,
                    'phone' => $businessOwner->phone,
                    'status' => $businessOwner->status,
                ],

                'businesses' => $this->availableBusinesses(
                    $businessOwner->id,
                ),

                'statuses' => $this->statuses(),
            ],
        );
    }

    public function update(
        Request $request,
        int $businessOwner,
    ): RedirectResponse {
        $businessOwner = User::query()
            ->where('user_type', 'owner')
            ->findOrFail($businessOwner);

        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists(
                    'businesses',
                    'id',
                )->where(
                    function ($query) use (
                        $businessOwner,
                    ): void {
                        $query
                            ->whereNull('owner_id')
                            ->orWhere(
                                'owner_id',
                                $businessOwner->id,
                            );
                    },
                ),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique(
                    'users',
                    'email',
                )->ignore($businessOwner->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'status' => [
                'required',
                Rule::in([
                    'active',
                    'inactive',
                    'suspended',
                ]),
            ],
        ]);

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $businessOwner,
                ): void {
                    $selectedBusiness = Business::query()
                        ->whereKey($validated['business_id'])
                        ->lockForUpdate()
                        ->first();

                    if (
                        $selectedBusiness === null ||
                        (
                            $selectedBusiness->owner_id !== null &&
                            $selectedBusiness->owner_id !==
                                $businessOwner->id
                        )
                    ) {
                        throw new RuntimeException(
                            'The selected business already has an owner.',
                        );
                    }

                    $ownerData = [
                        'business_id' => $selectedBusiness->id,
                        'user_type' => 'owner',
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'phone' =>
                            $validated['phone'] ?? null,
                        'status' => $validated['status'],
                    ];

                    if (
                        isset($validated['password']) &&
                        $validated['password'] !== ''
                    ) {
                        $ownerData['password'] =
                            $validated['password'];
                    }

                    $businessOwner->update($ownerData);

                    Business::query()
                        ->where(
                            'owner_id',
                            $businessOwner->id,
                        )
                        ->whereKeyNot(
                            $selectedBusiness->id,
                        )
                        ->update([
                            'owner_id' => null,
                        ]);

                    $selectedBusiness->update([
                        'owner_id' => $businessOwner->id,
                    ]);
                },
            );

            return $this->responseService->success(
                'Business owner updated successfully.',
                'admin.business-owners.index',
            );
        } catch (RuntimeException $exception) {
            return $this->responseService->validationFail([
                'business_id' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the business owner.',
            );
        }
    }

    public function destroy(
        int $businessOwner,
    ): RedirectResponse {
        $businessOwner = User::query()
            ->where('user_type', 'owner')
            ->findOrFail($businessOwner);

        try {
            DB::transaction(
                function () use ($businessOwner): void {
                    Business::query()
                        ->where(
                            'owner_id',
                            $businessOwner->id,
                        )
                        ->update([
                            'owner_id' => null,
                        ]);

                    $businessOwner->delete();
                },
            );

            return $this->responseService->success(
                'Business owner deleted successfully.',
                'admin.business-owners.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the business owner.',
            );
        }
    }

    private function availableBusinesses(
        ?int $ownerId = null,
    ): array {
        return Business::query()
            ->when(
                $ownerId === null,
                fn ($query) => $query->whereNull(
                    'owner_id',
                ),
                fn ($query) => $query->where(
                    function ($query) use ($ownerId): void {
                        $query
                            ->whereNull('owner_id')
                            ->orWhere(
                                'owner_id',
                                $ownerId,
                            );
                    },
                ),
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'status',
            ])
            ->map(
                fn (Business $business): array => [
                    'id' => $business->id,
                    'name' => $business->name,
                    'status' => $business->status,
                ],
            )
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function statuses(): array
    {
        return [
            'active',
            'inactive',
            'suspended',
        ];
    }
}