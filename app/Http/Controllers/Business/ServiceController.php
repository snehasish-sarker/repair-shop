<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class ServiceController extends Controller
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
            'services.view',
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

        $services = Service::query()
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
                                    'code',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'description',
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
            'Business/Services/Index',
            [
                'services' => $this
                    ->responseService
                    ->pagination(
                        $services,
                        fn (Service $service): array => [
                            'id' => $service->id,
                            'name' => $service->name,
                            'code' => $service->code,
                            'description' =>
                                $service->description,

                            'default_price' =>
                                $service->default_price,

                            'estimated_duration_minutes' =>
                                $service
                                    ->estimated_duration_minutes,

                            'formatted_duration' =>
                                $service
                                    ->formatted_duration,

                            'status' => $service->status,

                            'created_at' => $service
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
            'services.create',
        );

        return $this->responseService->render(
            'Business/Services/Create',
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'services.create',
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
                    Service::query()->create([
                        'business_id' =>
                            $user->business_id,

                        'name' => $validated['name'],

                        'code' =>
                            $validated['code'] ?? null,

                        'description' =>
                            $validated['description']
                            ?? null,

                        'default_price' =>
                            $validated['default_price'],

                        'estimated_duration_minutes' =>
                            $validated[
                                'estimated_duration_minutes'
                            ] ?? null,

                        'status' =>
                            $validated['status'],
                    ]);
                },
            );

            return $this->responseService->success(
                'Service created successfully.',
                'business.services.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the service.',
            );
        }
    }

    public function edit(
        Request $request,
        int $service,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'services.update',
        );

        $serviceRecord = $this->tenantService(
            $user,
            $service,
        );

        return $this->responseService->render(
            'Business/Services/Edit',
            [
                'service' => [
                    'id' => $serviceRecord->id,
                    'name' => $serviceRecord->name,
                    'code' => $serviceRecord->code,

                    'description' =>
                        $serviceRecord->description,

                    'default_price' =>
                        $serviceRecord->default_price,

                    'estimated_duration_minutes' =>
                        $serviceRecord
                            ->estimated_duration_minutes,

                    'status' =>
                        $serviceRecord->status,
                ],
            ],
        );
    }

    public function update(
        Request $request,
        int $service,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'services.update',
        );

        $serviceRecord = $this->tenantService(
            $user,
            $service,
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(
                $user,
                $serviceRecord,
            ),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $serviceRecord,
                ): void {
                    $serviceRecord->update([
                        'name' => $validated['name'],

                        'code' =>
                            $validated['code'] ?? null,

                        'description' =>
                            $validated['description']
                            ?? null,

                        'default_price' =>
                            $validated['default_price'],

                        'estimated_duration_minutes' =>
                            $validated[
                                'estimated_duration_minutes'
                            ] ?? null,

                        'status' =>
                            $validated['status'],
                    ]);
                },
            );

            return $this->responseService->success(
                'Service updated successfully.',
                'business.services.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the service.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $service,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'services.delete',
        );

        $serviceRecord = $this->tenantService(
            $user,
            $service,
        );

        try {
            DB::transaction(
                function () use (
                    $serviceRecord,
                ): void {
                    $serviceRecord->delete();
                },
            );

            return $this->responseService->success(
                'Service deleted successfully.',
                'business.services.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the service.',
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

    private function tenantService(
        User $user,
        int $serviceId,
    ): Service {
        return Service::query()
            ->whereKey($serviceId)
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
        ?Service $service = null,
    ): array {
        return [
            'name' => [
                'required',
                'string',
                'max:255',

                Rule::unique(
                    'services',
                    'name',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($service?->id),
            ],

            'code' => [
                'nullable',
                'string',
                'max:50',

                Rule::unique(
                    'services',
                    'code',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($service?->id),
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'default_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'estimated_duration_minutes' => [
                'nullable',
                'integer',
                'min:1',
                'max:525600',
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

            'code' => filled(
                $request->input('code'),
            )
                ? strtoupper(
                    trim(
                        (string) $request->input(
                            'code',
                        ),
                    ),
                )
                : null,

            'description' => filled(
                $request->input('description'),
            )
                ? trim(
                    (string) $request->input(
                        'description',
                    ),
                )
                : null,

            'estimated_duration_minutes' =>
                filled(
                    $request->input(
                        'estimated_duration_minutes',
                    ),
                )
                    ? (int) $request->input(
                        'estimated_duration_minutes',
                    )
                    : null,
        ]);
    }
}