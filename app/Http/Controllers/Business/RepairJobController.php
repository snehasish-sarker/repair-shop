<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\RepairJob;
use App\Models\RepairJobPart;
use App\Models\RepairJobService;
use App\Models\Service;
use App\Models\User;
use App\Services\BusinessSubscriptionService;
use App\Services\ResponseService;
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

class RepairJobController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly BusinessSubscriptionService $businessSubscriptionService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'repair_jobs.view');

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'status' => [
                'nullable',
                Rule::in(RepairJob::STATUSES),
            ],
            'priority' => [
                'nullable',
                Rule::in(RepairJob::PRIORITIES),
            ],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where(fn ($query) => $query->where('business_id', $user->business_id)),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists(
                    'users',
                    'id',
                )->where(
                    fn ($query) => $query->where('business_id', $user->business_id)
                        ->where('user_type', 'staff'),
                ),
            ],
            'per_page' => [
                'nullable',
                'integer',
                Rule::in([10, 25, 50, 100]),
            ],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $status = $validated['status'] ?? null;
        $priority = $validated['priority'] ?? null;

        $customerId = isset($validated['customer_id'])
            ? (int) $validated['customer_id']
            : null;

        $assignedTo = isset($validated['assigned_to'])
            ? (int) $validated['assigned_to']
            : null;

        $perPage = (int) ($validated['per_page'] ?? 10);

        $repairJobs = RepairJob::query()
            ->where('business_id', $user->business_id)
            ->with([
                'customer:id,name,phone,email',
                'device:id,customer_id,device_type,brand,model,serial_number,imei',
                'assignedStaff:id,name,email',
            ])
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $query->where(
                        function ($query) use (
                            $search,
                        ): void {
                            $query->where(
                                    'job_number',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'reported_issue',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhere(
                                    'diagnosis',
                                    'like',
                                    "%{$search}%",
                                )
                                ->orWhereHas(
                                    'customer',
                                    function ($customerQuery) use (
                                        $search,
                                    ): void {
                                        $customerQuery->where(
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
                                )
                                ->orWhereHas(
                                    'device',
                                    function ($deviceQuery) use (
                                        $search,
                                    ): void {
                                        $deviceQuery->where(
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
                                            );
                                    },
                                );
                        },
                    );
                },
            )
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($priority !== null, fn ($query) => $query->where('priority', $priority))
            ->when($customerId !== null, fn ($query) => $query->where('customer_id', $customerId))
            ->when($assignedTo !== null, fn ($query) => $query->where('assigned_to', $assignedTo))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/RepairJobs/Index',
            [
                'repairJobs' => $this->responseService
                    ->pagination(
                        $repairJobs,
                        fn (RepairJob $repairJob): array => [
                            'id' => $repairJob->id,
                            'job_number' => $repairJob->job_number,
                            'customer' => [
                                'id' => $repairJob->customer->id,
                                'name' => $repairJob->customer->name,
                                'phone' => $repairJob->customer->phone,
                                'email' => $repairJob->customer->email,
                            ],
                            'device' => [
                                'id' => $repairJob->device->id,
                                'device_type' => $repairJob->device->device_type,
                                'display_name' => $repairJob->device->display_name,
                                'serial_number' => $repairJob->device->serial_number,
                                'imei' => $repairJob->device->imei,
                            ],
                            'assigned_staff' =>
                                $repairJob->assignedStaff
                                    ? [
                                        'id' => $repairJob->assignedStaff->id,
                                        'name' => $repairJob->assignedStaff->name,
                                        'email' => $repairJob->assignedStaff->email,
                                    ]
                                    : null,
                            'status' => $repairJob->status,
                            'status_label' => $repairJob->status_label,
                            'priority' => $repairJob->priority,
                            'priority_label' => $repairJob->priority_label,
                            'reported_issue' => $repairJob->reported_issue,
                            'estimated_cost' => $repairJob->estimated_cost,
                            'final_cost' => $repairJob->final_cost,
                            'expected_completion_at' => $repairJob->expected_completion_at?->format('d M Y, h:i A'),
                            'created_at' => $repairJob->created_at?->format('d M Y, h:i A'),
                        ],
                    ),
                'customers' => $this->customerOptions($user),
                'staff' => $this->staffOptions($user),
                'statuses' => $this->statusOptions(),
                'priorities' => $this->priorityOptions(),
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'priority' => $priority,
                    'customer_id' => $customerId,
                    'assigned_to' => $assignedTo,
                    'per_page' => $perPage,
                ],
            ],
        );
    }

    public function create(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'repair_jobs.create');

        return $this->responseService->render(
            'Business/RepairJobs/Create',
            [
                'customers' => $this->customerOptions($user),
                'devices' => $this->deviceOptions($user),
                'staff' => $this->staffOptions($user),
                'statuses' => $this->statusOptions(),
                'priorities' => $this->priorityOptions(),
            ],
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'repair_jobs.create');

        $this->normalizeInput($request);

        $validated = $request->validate($this->rules($user, $request));

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                ): void {
                    $this->businessSubscriptionService->ensureMonthlyRepairCapacity((int) $user->business_id);

                    $lifecycleDates = $this->lifecycleDates($validated['status']);

                    RepairJob::query()->create([
                        'business_id' => $user->business_id,
                        'customer_id' => $validated['customer_id'],
                        'device_id' => $validated['device_id'],
                        'assigned_to' => $validated['assigned_to'] ?? null,
                        'job_number' => $this->generateJobNumber($user->business_id),
                        'status' => $validated['status'],
                        'priority' => $validated['priority'],
                        'reported_issue' => $validated['reported_issue'],
                        'diagnosis' => $validated['diagnosis'] ?? null,
                        'work_notes' => $validated['work_notes'] ?? null,
                        'completion_notes' => $validated['completion_notes'] ?? null,
                        'estimated_cost' => $validated['estimated_cost'] ?? null,
                        'final_cost' => $validated['final_cost'] ?? null,
                        'expected_completion_at' => $validated['expected_completion_at'] ?? null,

                        ...$lifecycleDates,
                    ]);
                },
                3,
            );

            return $this->responseService->success('Repair job created successfully.', 'business.repair-jobs.index');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail('Unable to create the repair job.');
        }
    }

    public function edit(Request $request, int $repairJob): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'repair_jobs.update');

        $repairJobRecord = $this->tenantRepairJob($user, $repairJob);

        $repairJobServices =
            RepairJobService::query()
                ->where('business_id', $user->business_id)
                ->where('repair_job_id', $repairJobRecord->id)
                ->orderBy('id')
                ->get();

        $repairJobParts =
            RepairJobPart::query()
                ->where('business_id', $user->business_id)
                ->where('repair_job_id', $repairJobRecord->id)
                ->with([
                    'inventoryItem' =>
                        fn ($query) => $query->where('business_id', $user->business_id)
                            ->select(['id', 'business_id', 'name', 'sku', 'quantity', 'unit', 'status']),
                ])
                ->orderBy('id')
                ->get();

        $servicesSubtotal =
            $repairJobServices->sum(
                fn (
                    RepairJobService $repairJobService,
                ): float => (
                    (int) $repairJobService->quantity
                    * (float) $repairJobService->unit_price
                ),
            );

        $servicesDiscount =
            $repairJobServices->sum(
                fn (RepairJobService $repairJobService): float => (float) ($repairJobService->discount_amount),
            );

        $servicesTotal =
            $repairJobServices->sum(
                fn (RepairJobService $repairJobService): float => (float) ($repairJobService->total_amount),
            );

        $partsSubtotal =
            $repairJobParts->sum(fn (RepairJobPart $repairJobPart): float => (float) ($repairJobPart->subtotal));

        $partsDiscount =
            $repairJobParts->sum(fn (RepairJobPart $repairJobPart): float => (float) ($repairJobPart->discount));

        $partsTotal = $repairJobParts->sum(fn (RepairJobPart $repairJobPart): float => (float) ($repairJobPart->total));

        return $this->responseService->render(
            'Business/RepairJobs/Edit',
            [
                'repairJob' => [
                    'id' => $repairJobRecord->id,
                    'job_number' => $repairJobRecord->job_number,
                    'customer_id' => $repairJobRecord->customer_id,
                    'device_id' => $repairJobRecord->device_id,
                    'assigned_to' => $repairJobRecord->assigned_to,
                    'status' => $repairJobRecord->status,
                    'priority' => $repairJobRecord->priority,
                    'reported_issue' => $repairJobRecord->reported_issue,
                    'diagnosis' => $repairJobRecord->diagnosis,
                    'work_notes' => $repairJobRecord->work_notes,
                    'completion_notes' => $repairJobRecord->completion_notes,
                    'estimated_cost' => $repairJobRecord->estimated_cost,
                    'final_cost' => $repairJobRecord->final_cost,
                    'expected_completion_at' => $repairJobRecord->expected_completion_at?->format('Y-m-d\TH:i'),
                ],
                'customers' => $this->customerOptions($user, $repairJobRecord),
                'devices' => $this->deviceOptions($user, $repairJobRecord),
                'staff' => $this->staffOptions($user, $repairJobRecord),
                'statuses' => $this->statusOptions(),
                'priorities' => $this->priorityOptions(),
                'services' => $this->serviceOptions($user, $repairJobRecord),
                'repairJobServices' =>
                    $repairJobServices->map(
                            fn (RepairJobService $item): array => [
                                'id' => $item->id,
                                'service_id' => $item->service_id,
                                'service_name' => $item->service_name,
                                'service_code' => $item->service_code,
                                'description' => $item->description,
                                'quantity' => $item->quantity,
                                'unit_price' => $item->unit_price,
                                'subtotal' => $item->subtotal,
                                'discount_amount' => $item->discount_amount,
                                'total_amount' => $item->total_amount,
                                'notes' => $item->notes,
                            ],
                        )
                        ->values()
                        ->all(),
                'serviceTotals' => [
                    'subtotal' => number_format($servicesSubtotal, 2, '.', ''),
                    'discount' => number_format($servicesDiscount, 2, '.', ''),
                    'total' => number_format($servicesTotal, 2, '.', ''),
                ],
                'inventoryItems' => $this->inventoryItemOptions($user),
                'repairJobParts' =>
                    $repairJobParts->map(
                            fn (RepairJobPart $item): array => [
                                'id' => $item->id,
                                'inventory_item_id' => $item->inventory_item_id,
                                'part_name' => $item->part_name,
                                'part_sku' => $item->part_sku,
                                'part_barcode' => $item->part_barcode,
                                'part_category' => $item->part_category,
                                'part_brand' => $item->part_brand,
                                'part_unit' => $item->part_unit,
                                'part_description' => $item->part_description,
                                'quantity' => $item->quantity,
                                'cost_price' => $item->cost_price,
                                'selling_price' => $item->selling_price,
                                'discount' => $item->discount,
                                'subtotal' => $item->subtotal,
                                'total' => $item->total,
                                'notes' => $item->notes,
                                'inventory_item_exists' => $item->inventoryItem !== null,
                                'available_quantity' => $item->inventoryItem?->quantity,
                                'inventory_status' => $item->inventoryItem?->status,
                            ],
                        )
                        ->values()
                        ->all(),
                'repairTotals' => [
                    'services_total' => number_format($servicesTotal, 2, '.', ''),
                    'parts_subtotal' => number_format($partsSubtotal, 2, '.', ''),
                    'parts_discount' => number_format($partsDiscount, 2, '.', ''),
                    'parts_total' => number_format($partsTotal, 2, '.', ''),
                    'complete_total' => number_format($servicesTotal + $partsTotal, 2, '.', ''),
                ],
            ],
        );
    }

    public function update(Request $request, int $repairJob): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'repair_jobs.update');

        $repairJobRecord = $this->tenantRepairJob($user, $repairJob);

        $this->normalizeInput($request);

        $validated = $request->validate($this->rules($user, $request));

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $repairJobRecord,
                ): void {
                    $lifecycleDates = $this->lifecycleDates($validated['status'], $repairJobRecord);

                    $repairJobRecord->update([
                        'customer_id' => $validated['customer_id'],
                        'device_id' => $validated['device_id'],
                        'assigned_to' => $validated['assigned_to'] ?? null,
                        'status' => $validated['status'],
                        'priority' => $validated['priority'],
                        'reported_issue' => $validated['reported_issue'],
                        'diagnosis' => $validated['diagnosis'] ?? null,
                        'work_notes' => $validated['work_notes'] ?? null,
                        'completion_notes' => $validated['completion_notes'] ?? null,
                        'estimated_cost' => $validated['estimated_cost'] ?? null,
                        'final_cost' => $validated['final_cost'] ?? null,
                        'expected_completion_at' => $validated['expected_completion_at'] ?? null,

                        ...$lifecycleDates,
                    ]);
                },
            );

            return $this->responseService->success('Repair job updated successfully.', 'business.repair-jobs.index');
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail('Unable to update the repair job.');
        }
    }

    public function destroy(Request $request, int $repairJob): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'repair_jobs.delete');

        $repairJobRecord = $this->tenantRepairJob($user, $repairJob);

        try {
            DB::transaction(
                function () use (
                    $repairJobRecord,
                ): void {
                    $repairJobRecord->delete();
                },
            );

            return $this->responseService->success('Repair job deleted successfully.', 'business.repair-jobs.index');
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail('Unable to delete the repair job.');
        }
    }

    private function businessUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if($user === null || $user->business_id === null, 403);

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId($user->business_id);

        return $user;
    }

    private function ensureCan(User $user, string $permission): void
    {
        abort_unless($user->isOwner() || $user->can($permission), 403);
    }

    private function tenantRepairJob(User $user, int $repairJobId): RepairJob
    {
        return RepairJob::query()
            ->whereKey($repairJobId)
            ->where('business_id', $user->business_id)
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(User $user, Request $request): array
    {
        $customerId = (int) $request->input('customer_id');

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where(fn ($query) => $query->where('business_id', $user->business_id)),
            ],
            'device_id' => [
                'required',
                'integer',
                Rule::exists(
                    'devices',
                    'id',
                )->where(
                    fn ($query) => $query->where('business_id', $user->business_id)
                        ->where('customer_id', $customerId),
                ),
            ],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists(
                    'users',
                    'id',
                )->where(
                    fn ($query) => $query->where('business_id', $user->business_id)
                        ->where('user_type', 'staff')
                        ->where('status', 'active'),
                ),
            ],
            'status' => [
                'required',
                Rule::in(RepairJob::STATUSES),
            ],
            'priority' => [
                'required',
                Rule::in(RepairJob::PRIORITIES),
            ],
            'reported_issue' => [
                'required',
                'string',
                'max:10000',
            ],
            'diagnosis' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'work_notes' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'completion_notes' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'estimated_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],
            'final_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],
            'expected_completion_at' => [
                'nullable',
                'date',
            ],
        ];
    }

    private function normalizeInput(Request $request): void
    {
        $request->merge([
            'reported_issue' => trim((string) $request->input('reported_issue')),
            'diagnosis' => $this->nullableTrimmed($request->input('diagnosis')),
            'work_notes' => $this->nullableTrimmed($request->input('work_notes')),
            'completion_notes' => $this->nullableTrimmed($request->input('completion_notes')),
            'estimated_cost' => filled($request->input('estimated_cost'))
                ? $request->input('estimated_cost')
                : null,
            'final_cost' => filled($request->input('final_cost'))
                ? $request->input('final_cost')
                : null,
            'expected_completion_at' => filled($request->input('expected_completion_at'))
                ? $request->input('expected_completion_at')
                : null,
        ]);
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (!filled($value)) {
            return null;
        }

        return trim((string) $value);
    }

    private function generateJobNumber(int $businessId): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $jobNumber = sprintf('RJ-%s-%s', now()->format('Ymd'), Str::upper(Str::random(8)));

            $exists = RepairJob::query()
                ->where('business_id', $businessId)
                ->where('job_number', $jobNumber)
                ->exists();

            if (! $exists) {
                return $jobNumber;
            }
        }

        throw new RuntimeException('Unable to generate a unique repair job number.');
    }

    /**
     * @return array{
     *     started_at: mixed,
     *     completed_at: mixed,
     *     delivered_at: mixed
     * }
     */
    private function lifecycleDates(string $status, ?RepairJob $repairJob = null): array
    {
        $now = now();

        $startedAt = $repairJob?->started_at;

        $completedAt = $repairJob?->completed_at;

        $deliveredAt = $repairJob?->delivered_at;

        if (
            in_array($status, ['in_progress', 'waiting_for_parts', 'completed', 'delivered'], true)
        ) {
            $startedAt ??= $now;
        }

        if (
            in_array($status, ['completed', 'delivered'], true)
        ) {
            $completedAt ??= $now;
        }

        if ($status === 'delivered') {
            $deliveredAt ??= $now;
        }

        return [
            'started_at' => $startedAt,
            'completed_at' => $completedAt,
            'delivered_at' => $deliveredAt,
        ];
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     phone: string|null,
     *     email: string|null
     * }>
     */
    private function customerOptions(User $user, ?RepairJob $repairJob = null): array
    {
        return Customer::query()
            ->where('business_id', $user->business_id)
            ->where(
                function ($query) use (
                    $repairJob,
                ): void {
                    $query->where('status', 'active');

                    if ($repairJob !== null) {
                        $query->orWhereKey($repairJob->customer_id);
                    }
                },
            )
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email'])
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
     * @return array<int, array{
     *     id: int,
     *     customer_id: int,
     *     device_type: string,
     *     display_name: string,
     *     serial_number: string|null,
     *     imei: string|null
     * }>
     */
    private function deviceOptions(User $user, ?RepairJob $repairJob = null): array
    {
        return Device::query()
            ->where('business_id', $user->business_id)
            ->where(
                function ($query) use (
                    $repairJob,
                ): void {
                    $query->where('status', 'active');

                    if ($repairJob !== null) {
                        $query->orWhereKey($repairJob->device_id);
                    }
                },
            )
            ->orderBy('device_type')
            ->orderBy('brand')
            ->orderBy('model')
            ->get(['id', 'customer_id', 'device_type', 'brand', 'model', 'serial_number', 'imei'])
            ->map(
                fn (Device $device): array => [
                    'id' => $device->id,
                    'customer_id' => $device->customer_id,
                    'device_type' => $device->device_type,
                    'display_name' => $device->display_name,
                    'serial_number' => $device->serial_number,
                    'imei' => $device->imei,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     email: string
     * }>
     */
    private function staffOptions(User $user, ?RepairJob $repairJob = null): array
    {
        return User::query()
            ->where('business_id', $user->business_id)
            ->where('user_type', 'staff')
            ->where(
                function ($query) use (
                    $repairJob,
                ): void {
                    $query->where('status', 'active');

                    if (
                        $repairJob?->assigned_to
                        !== null
                    ) {
                        $query->orWhereKey($repairJob->assigned_to);
                    }
                },
            )
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $staff): array => ['id' => $staff->id, 'name' => $staff->name, 'email' => $staff->email])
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
        return collect(RepairJob::STATUSES)
            ->map(
                fn (string $status): array => [
                    'label' => str($status)
                        ->replace('_', ' ')
                        ->title()
                        ->toString(),
                    'value' => $status,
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
    private function priorityOptions(): array
    {
        return collect(RepairJob::PRIORITIES)
            ->map(
                fn (string $priority): array => [
                    'label' => str($priority)
                        ->title()
                        ->toString(),
                    'value' => $priority,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     sku: string|null,
     *     barcode: string|null,
     *     category: string|null,
     *     brand: string|null,
     *     unit: string,
     *     cost_price: string,
     *     selling_price: string,
     *     quantity: string,
     *     reorder_level: string,
     *     status: string
     * }>
     */
    private function inventoryItemOptions(User $user): array
    {
        return InventoryItem::query()
            ->where('business_id', $user->business_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'sku',
                'barcode',
                'category',
                'brand',
                'unit',
                'cost_price',
                'selling_price',
                'quantity',
                'reorder_level',
                'status',
            ])
            ->map(
                fn (InventoryItem $inventoryItem): array => [
                    'id' => $inventoryItem->id,
                    'name' => $inventoryItem->name,
                    'sku' => $inventoryItem->sku,
                    'barcode' => $inventoryItem->barcode,
                    'category' => $inventoryItem->category,
                    'brand' => $inventoryItem->brand,
                    'unit' => $inventoryItem->unit,
                    'cost_price' => $inventoryItem->cost_price,
                    'selling_price' => $inventoryItem->selling_price,
                    'quantity' => $inventoryItem->quantity,
                    'reorder_level' => $inventoryItem->reorder_level,
                    'status' => $inventoryItem->status,
                ],
            )
            ->all();
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     code: string|null,
     *     description: string|null,
     *     default_price: string
     * }>
     */
    private function serviceOptions(User $user, RepairJob $repairJob): array
    {
        $selectedServiceIds =
            RepairJobService::query()
                ->where('business_id', $user->business_id)
                ->where('repair_job_id', $repairJob->id)
                ->whereNotNull('service_id')
                ->pluck('service_id');

        return Service::query()
            ->where('business_id', $user->business_id)
            ->where(
                function ($query) use (
                    $selectedServiceIds,
                ): void {
                    $query->where('status', 'active');

                    if (
                        $selectedServiceIds->isNotEmpty()
                    ) {
                        $query->orWhereIn('id', $selectedServiceIds);
                    }
                },
            )
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'description', 'default_price'])
            ->map(
                fn (Service $service): array => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'code' => $service->code,
                    'description' => $service->description,
                    'default_price' => $service->default_price,
                ],
            )
            ->all();
    }
}