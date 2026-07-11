<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Response;
use RuntimeException;
use Throwable;

class BusinessOwnerController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService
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
            (string) ($validated['search'] ?? '')
        );

        $status = $validated['status'] ?? '';

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $businessOwners = User::query()
            ->with(
                'ownedBusiness:id,owner_id,name,status'
            )
            ->whereHas('ownedBusiness')
            ->when(
                $search,
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'email',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'phone',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'ownedBusiness',
                                    function ($query) use ($search): void {
                                        $query->where(
                                            'name',
                                            'like',
                                            "%{$search}%"
                                        );
                                    }
                                );
                        }
                    );
                }
            )
            ->when(
                $status,
                fn ($query) => $query->where(
                    'status',
                    $status
                )
            )
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Admin/BusinessOwners/Index',
            [
                'businessOwners' => $this
                    ->responseService
                    ->pagination(
                        $businessOwners,
                        fn (User $businessOwner): array => [
                            'id' => $businessOwner->id,
                            'name' => $businessOwner->name,
                            'email' => $businessOwner->email,
                            'phone' => $businessOwner->phone,
                            'status' => $businessOwner->status,
                            'created_at' => $businessOwner
                                ->created_at
                                ?->format(
                                    'd M Y, h:i A'
                                ),
                            'business' => $businessOwner
                                ->ownedBusiness
                                ? [
                                    'id' => $businessOwner
                                        ->ownedBusiness
                                        ->id,
                                    'name' => $businessOwner
                                        ->ownedBusiness
                                        ->name,
                                    'status' => $businessOwner
                                        ->ownedBusiness
                                        ->status,
                                ]
                                : null,
                        ]
                    ),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'per_page' => $perPage,
                ],
            ]
        );
    }

    public function create(): Response
    {
        $businesses = Business::query()
            ->whereNull('owner_id')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'status',
            ])
            ->map(fn (Business $business): array => [
                'id' => $business->id,
                'name' => $business->name,
                'status' => $business->status,
            ])
            ->values();

        return $this->responseService->render(
            'Admin/BusinessOwners/Create',
            [
                'businesses' => $businesses,
                'statuses' => [
                    'active',
                    'inactive',
                    'suspended',
                ],
            ]
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists('businesses', 'id')->whereNull('owner_id'),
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
                'unique:users,email',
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
            DB::transaction(function () use ($validated): void {
                $businessOwner = User::query()->create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'status' => $validated['status'],
                ]);

                $updated = Business::query()
                    ->whereKey($validated['business_id'])
                    ->whereNull('owner_id')
                    ->update([
                        'owner_id' => $businessOwner->id,
                    ]);

                if ($updated !== 1) {
                    throw new RuntimeException(
                        'The selected business already has an owner.'
                    );
                }
            });

            return $this->responseService->success(
                'Business owner created successfully.',
                'admin.business-owners.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the business owner.'
            );
        }
    }

    public function edit(int $businessOwner): Response
    {
        $businessOwner = User::query()
            ->with('ownedBusiness:id,owner_id,name,status')
            ->whereHas('ownedBusiness')
            ->findOrFail($businessOwner);

        $businesses = Business::query()
            ->where(function ($query) use ($businessOwner) {
                $query
                    ->whereNull('owner_id')
                    ->orWhere('owner_id', $businessOwner->id);
            })
            ->orderBy('name')
            ->get([
                'id',
                'owner_id',
                'name',
                'status',
            ])
            ->map(fn (Business $business): array => [
                'id' => $business->id,
                'name' => $business->name,
                'status' => $business->status,
            ])
            ->values();

        return $this->responseService->render(
            'Admin/BusinessOwners/Edit',
            [
                'businessOwner' => [
                    'id' => $businessOwner->id,
                    'business_id' => $businessOwner->ownedBusiness?->id,
                    'name' => $businessOwner->name,
                    'email' => $businessOwner->email,
                    'phone' => $businessOwner->phone,
                    'status' => $businessOwner->status,
                ],
                'businesses' => $businesses,
                'statuses' => [
                    'active',
                    'inactive',
                    'suspended',
                ],
            ]
        );
    }

    public function update(
        Request $request,
        int $businessOwner
    ): RedirectResponse {
        $businessOwner = User::query()
            ->whereHas('ownedBusiness')
            ->findOrFail($businessOwner);

        $validated = $request->validate([
            'business_id' => [
                'required',
                'integer',
                Rule::exists('businesses', 'id')->where(
                    function ($query) use ($businessOwner) {
                        $query
                            ->whereNull('owner_id')
                            ->orWhere('owner_id', $businessOwner->id);
                    }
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
                Rule::unique('users', 'email')->ignore($businessOwner->id),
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
            DB::transaction(function () use (
                $validated,
                $businessOwner
            ): void {
                $ownerData = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'status' => $validated['status'],
                ];

                if (! empty($validated['password'])) {
                    $ownerData['password'] = Hash::make(
                        $validated['password']
                    );
                }

                $businessOwner->update($ownerData);

                Business::query()
                    ->where('owner_id', $businessOwner->id)
                    ->whereKeyNot($validated['business_id'])
                    ->update([
                        'owner_id' => null,
                    ]);

                $updated = Business::query()
                    ->whereKey($validated['business_id'])
                    ->where(function ($query) use ($businessOwner) {
                        $query
                            ->whereNull('owner_id')
                            ->orWhere('owner_id', $businessOwner->id);
                    })
                    ->update([
                        'owner_id' => $businessOwner->id,
                    ]);

                if ($updated !== 1) {
                    throw new RuntimeException(
                        'The selected business already has an owner.'
                    );
                }
            });

            return $this->responseService->success(
                'Business owner updated successfully.',
                'admin.business-owners.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the business owner.'
            );
        }
    }

    public function destroy(int $businessOwner): RedirectResponse
    {
        $businessOwner = User::query()
            ->whereHas('ownedBusiness')
            ->findOrFail($businessOwner);

        try {
            DB::transaction(function () use ($businessOwner): void {
                Business::query()
                    ->where('owner_id', $businessOwner->id)
                    ->update([
                        'owner_id' => null,
                    ]);

                $businessOwner->delete();
            });

            return $this->responseService->success(
                'Business owner deleted successfully.',
                'admin.business-owners.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the business owner.'
            );
        }
    }
}