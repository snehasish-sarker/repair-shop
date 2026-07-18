<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Device;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class DeviceController extends Controller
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
            'devices.view',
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

            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    ),
            ],

            'device_type' => [
                'nullable',
                'string',
                'max:100',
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

        $customerId = isset(
            $validated['customer_id'],
        )
            ? (int) $validated['customer_id']
            : null;

        $deviceType = trim(
            (string) (
                $validated['device_type'] ?? ''
            ),
        );

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $devices = Device::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->with([
                'customer:id,name,phone,email',
            ])
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use (
                            $search,
                        ): void {
                            $query
                                ->where(
                                    'device_type',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'brand',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'model',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'serial_number',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'imei',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhereHas(
                                    'customer',
                                    function ($customerQuery) use (
                                        $search,
                                    ): void {
                                        $customerQuery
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
                                            );
                                    },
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
                $deviceType !== '',
                fn ($query) => $query->where(
                    'device_type',
                    $deviceType,
                ),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/Devices/Index',
            [
                'devices' => $this
                    ->responseService
                    ->pagination(
                        $devices,
                        fn (Device $device): array => [
                            'id' => $device->id,

                            'customer' => [
                                'id' => $device->customer->id,
                                'name' => $device->customer->name,
                                'phone' => $device->customer->phone,
                                'email' => $device->customer->email,
                            ],

                            'device_type' =>
                                $device->device_type,

                            'brand' => $device->brand,
                            'model' => $device->model,

                            'display_name' =>
                                $device->display_name,

                            'serial_number' =>
                                $device->serial_number,

                            'imei' => $device->imei,
                            'color' => $device->color,
                            'status' => $device->status,

                            'created_at' => $device
                                ->created_at
                                ?->format(
                                    'd M Y, h:i A',
                                ),
                        ],
                    ),

                'customers' => $this
                    ->customersForBusiness($user),

                'deviceTypes' => $this
                    ->deviceTypesForBusiness($user),

                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'customer_id' => $customerId,
                    'device_type' => $deviceType,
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
            'devices.create',
        );

        return $this->responseService->render(
            'Business/Devices/Create',
            [
                'customers' => $this
                    ->customersForBusiness($user),
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'devices.create',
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
                    Device::query()->create([
                        'business_id' =>
                            $user->business_id,

                        'customer_id' =>
                            $validated['customer_id'],

                        'device_type' =>
                            $validated['device_type'],

                        'brand' =>
                            $validated['brand'] ?? null,

                        'model' =>
                            $validated['model'] ?? null,

                        'serial_number' =>
                            $validated['serial_number']
                            ?? null,

                        'imei' =>
                            $validated['imei'] ?? null,

                        'color' =>
                            $validated['color'] ?? null,

                        'condition_notes' =>
                            $validated['condition_notes']
                            ?? null,

                        'accessories' =>
                            $validated['accessories']
                            ?? null,

                        'notes' =>
                            $validated['notes'] ?? null,

                        'status' =>
                            $validated['status'],
                    ]);
                },
            );

            return $this->responseService->success(
                'Device created successfully.',
                'business.devices.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the device.',
            );
        }
    }

    public function edit(
        Request $request,
        int $device,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'devices.update',
        );

        $deviceRecord = $this->tenantDevice(
            $user,
            $device,
        );

        return $this->responseService->render(
            'Business/Devices/Edit',
            [
                'device' => [
                    'id' => $deviceRecord->id,

                    'customer_id' =>
                        $deviceRecord->customer_id,

                    'device_type' =>
                        $deviceRecord->device_type,

                    'brand' => $deviceRecord->brand,
                    'model' => $deviceRecord->model,

                    'serial_number' =>
                        $deviceRecord->serial_number,

                    'imei' => $deviceRecord->imei,
                    'color' => $deviceRecord->color,

                    'condition_notes' =>
                        $deviceRecord->condition_notes,

                    'accessories' =>
                        $deviceRecord->accessories,

                    'notes' => $deviceRecord->notes,
                    'status' => $deviceRecord->status,
                ],

                'customers' => $this
                    ->customersForBusiness($user),
            ],
        );
    }

    public function update(
        Request $request,
        int $device,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'devices.update',
        );

        $deviceRecord = $this->tenantDevice(
            $user,
            $device,
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules(
                $user,
                $deviceRecord,
            ),
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $deviceRecord,
                ): void {
                    $deviceRecord->update([
                        'customer_id' =>
                            $validated['customer_id'],

                        'device_type' =>
                            $validated['device_type'],

                        'brand' =>
                            $validated['brand'] ?? null,

                        'model' =>
                            $validated['model'] ?? null,

                        'serial_number' =>
                            $validated['serial_number']
                            ?? null,

                        'imei' =>
                            $validated['imei'] ?? null,

                        'color' =>
                            $validated['color'] ?? null,

                        'condition_notes' =>
                            $validated['condition_notes']
                            ?? null,

                        'accessories' =>
                            $validated['accessories']
                            ?? null,

                        'notes' =>
                            $validated['notes'] ?? null,

                        'status' =>
                            $validated['status'],
                    ]);
                },
            );

            return $this->responseService->success(
                'Device updated successfully.',
                'business.devices.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the device.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $device,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'devices.delete',
        );

        $deviceRecord = $this->tenantDevice(
            $user,
            $device,
        );

        try {
            DB::transaction(
                function () use (
                    $deviceRecord,
                ): void {
                    $deviceRecord->delete();
                },
            );

            return $this->responseService->success(
                'Device deleted successfully.',
                'business.devices.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the device.',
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

    private function tenantDevice(
        User $user,
        int $deviceId,
    ): Device {
        return Device::query()
            ->whereKey($deviceId)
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
        ?Device $device = null,
    ): array {
        return [
            'customer_id' => [
                'required',
                'integer',

                Rule::exists(
                    'customers',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        )
                        ->where(
                            'status',
                            'active',
                        ),
                ),
            ],

            'device_type' => [
                'required',
                'string',
                'max:100',
            ],

            'brand' => [
                'nullable',
                'string',
                'max:100',
            ],

            'model' => [
                'nullable',
                'string',
                'max:150',
            ],

            'serial_number' => [
                'nullable',
                'string',
                'max:150',

                Rule::unique(
                    'devices',
                    'serial_number',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($device?->id),
            ],

            'imei' => [
                'nullable',
                'string',
                'max:50',

                Rule::unique(
                    'devices',
                    'imei',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'business_id',
                            $user->business_id,
                        ),
                    )
                    ->ignore($device?->id),
            ],

            'color' => [
                'nullable',
                'string',
                'max:100',
            ],

            'condition_notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'accessories' => [
                'nullable',
                'string',
                'max:3000',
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
            'device_type' => trim(
                (string) $request->input(
                    'device_type',
                ),
            ),

            'brand' => $this->nullableTrimmed(
                $request->input('brand'),
            ),

            'model' => $this->nullableTrimmed(
                $request->input('model'),
            ),

            'serial_number' =>
                $this->nullableTrimmed(
                    $request->input(
                        'serial_number',
                    ),
                ),

            'imei' => $this->nullableTrimmed(
                $request->input('imei'),
            ),

            'color' => $this->nullableTrimmed(
                $request->input('color'),
            ),

            'condition_notes' =>
                $this->nullableTrimmed(
                    $request->input(
                        'condition_notes',
                    ),
                ),

            'accessories' =>
                $this->nullableTrimmed(
                    $request->input(
                        'accessories',
                    ),
                ),

            'notes' => $this->nullableTrimmed(
                $request->input('notes'),
            ),
        ]);
    }

    private function nullableTrimmed(
        mixed $value,
    ): ?string {
        if (! filled($value)) {
            return null;
        }

        return trim((string) $value);
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     phone: string|null,
     *     email: string|null
     * }>
     */
    private function customersForBusiness(
        User $user,
    ): array {
        return Customer::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'status',
                'active',
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
                'email',
            ])
            ->map(
                fn (Customer $customer): array => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function deviceTypesForBusiness(
        User $user,
    ): array {
        return Device::query()
            ->where(
                'business_id',
                $user->business_id,
            )
            ->whereNotNull('device_type')
            ->where(
                'device_type',
                '!=',
                '',
            )
            ->distinct()
            ->orderBy('device_type')
            ->pluck('device_type')
            ->values()
            ->all();
    }
}