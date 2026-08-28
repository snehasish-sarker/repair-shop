<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessCurrency;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Throwable;

class BusinessController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim(
            (string) $request->input('search', ''),
        );

        $status = $request->input('status');

        $perPage = min(
            max(
                (int) $request->input('per_page', 10),
                5,
            ),
            100,
        );

        $businesses = Business::query()
            ->select([
                'id',
                'name',
                'slug',
                'email',
                'phone',
                'currency',
                'status',
                'created_at',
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
                                    'slug',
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
                                );
                        },
                    );
                },
            )
            ->when(
                in_array(
                    $status,
                    ['active', 'inactive'],
                    true,
                ),
                fn ($query) => $query->where(
                    'status',
                    $status,
                ),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Admin/Businesses/Index',
            [
                'businesses' => $this->responseService->pagination(
                    $businesses,
                    fn (Business $business): array => [
                        'id' => $business->id,
                        'name' => $business->name,
                        'slug' => $business->slug,
                        'email' => $business->email,
                        'phone' => $business->phone,
                        'currency' => $business->currency->value,
                        'status' => $business->status,
                        'created_at' => $business
                            ->created_at
                            ?->format('d M Y, h:i A'),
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
            'Admin/Businesses/Create',
            [
                'statusOptions' => $this->statusOptions(),
                'currencyOptions' => BusinessCurrency::options(),
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $validated = $request->validate(
            $this->validationRules(),
        );

        try {
            if ($request->hasFile('logo')) {
                $validated['logo'] = $request
                    ->file('logo')
                    ->store(
                        'businesses/logos',
                        'public',
                    );
            }

            Business::query()->create($validated);

            return $this->responseService->success(
                'Business created successfully.',
                'admin.businesses.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            if (
                isset($validated['logo']) &&
                is_string($validated['logo'])
            ) {
                Storage::disk('public')->delete(
                    $validated['logo'],
                );
            }

            return $this->responseService->fail(
                'Unable to create the business.',
            );
        }
    }

    public function edit(
        Business $business,
    ): Response {
        return $this->responseService->render(
            'Admin/Businesses/Edit',
            [
                'business' => [
                    'id' => $business->id,
                    'name' => $business->name,
                    'slug' => $business->slug,
                    'email' => $business->email,
                    'phone' => $business->phone,
                    'address' => $business->address,
                    'currency' => $business->currency->value,
                    'status' => $business->status,
                    'logo' => $business->logo,
                    'logo_url' => $business->logo
                        ? Storage::disk('public')->url(
                            $business->logo,
                        )
                        : null,
                ],

                'statusOptions' => $this->statusOptions(),
                'currencyOptions' => BusinessCurrency::options(),
            ],
        );
    }

    public function update(
        Request $request,
        Business $business,
    ): RedirectResponse {
        $validated = $request->validate(
            $this->validationRules($business),
        );

        $oldLogo = $business->logo;
        $newLogo = null;

        try {
            if ($request->hasFile('logo')) {
                $newLogo = $request
                    ->file('logo')
                    ->store(
                        'businesses/logos',
                        'public',
                    );

                $validated['logo'] = $newLogo;
            } else {
                unset($validated['logo']);
            }

            $business->update($validated);

            if (
                $newLogo !== null &&
                $oldLogo !== null
            ) {
                Storage::disk('public')->delete(
                    $oldLogo,
                );
            }

            return $this->responseService->success(
                'Business updated successfully.',
                'admin.businesses.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            if ($newLogo !== null) {
                Storage::disk('public')->delete(
                    $newLogo,
                );
            }

            return $this->responseService->fail(
                'Unable to update the business.',
            );
        }
    }

    public function destroy(
        Business $business,
    ): RedirectResponse {
        if (
            $business->owner_id !== null ||
            $business->users()->exists() ||
            $business->subscriptions()->exists()
        ) {
            return $this->responseService->fail(
                'This business has an owner, staff, or subscription history and cannot be deleted. Set its status to inactive instead.',
            );
        }

        try {
            $logo = $business->logo;

            $business->delete();

            if ($logo !== null) {
                Storage::disk('public')->delete($logo);
            }

            return $this->responseService->success(
                'Business deleted successfully.',
                'admin.businesses.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the business.',
            );
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function validationRules(
        ?Business $business = null,
    ): array {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique(
                    'businesses',
                    'slug',
                )->ignore($business?->id),
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'currency' => [
                'required',
                Rule::enum(BusinessCurrency::class),
            ],

            'status' => [
                'required',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],

            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    /**
     * @return array<int, array{
     *     label: string,
     *     value: string
     * }>
     */
    private function statusOptions(): array
    {
        return [
            [
                'label' => 'Active',
                'value' => 'active',
            ],
            [
                'label' => 'Inactive',
                'value' => 'inactive',
            ],
        ];
    }
}