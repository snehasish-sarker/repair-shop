<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\RepairJob;
use App\Models\RepairJobService;
use App\Models\Service;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class RepairJobServiceController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function store(
        Request $request,
        int $repairJob,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'repair_jobs.update',
        );

        $repairJobRecord = $this->tenantRepairJob(
            $user,
            $repairJob,
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules($user),
        );

        $service = $this->tenantService(
            $user,
            (int) $validated['service_id'],
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                    $repairJobRecord,
                    $service,
                ): void {
                    RepairJobService::query()->create([
                        'business_id' =>
                            $user->business_id,

                        'repair_job_id' =>
                            $repairJobRecord->id,

                        'service_id' =>
                            $service->id,

                        'service_name' =>
                            $service->name,

                        'service_code' =>
                            $service->code,

                        'description' =>
                            $validated['description']
                            ?? $service->description,

                        'quantity' =>
                            $validated['quantity'],

                        'unit_price' =>
                            $validated['unit_price']
                            ?? $service->default_price,

                        'discount_amount' =>
                            $validated['discount_amount']
                            ?? 0,

                        'notes' =>
                            $validated['notes']
                            ?? null,
                    ]);
                },
            );

            return $this->responseService->success(
                'Service added to the repair job successfully.',
                'business.repair-jobs.edit',
                [
                    'repairJob' =>
                        $repairJobRecord->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to add the service to the repair job.',
            );
        }
    }

    public function update(
        Request $request,
        int $repairJob,
        int $repairJobService,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'repair_jobs.update',
        );

        $repairJobRecord = $this->tenantRepairJob(
            $user,
            $repairJob,
        );

        $repairJobServiceRecord =
            $this->tenantRepairJobService(
                $user,
                $repairJobRecord,
                $repairJobService,
            );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules($user),
        );

        $service = $this->tenantService(
            $user,
            (int) $validated['service_id'],
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $service,
                    $repairJobServiceRecord,
                ): void {
                    $repairJobServiceRecord->update([
                        'service_id' =>
                            $service->id,

                        'service_name' =>
                            $service->name,

                        'service_code' =>
                            $service->code,

                        'description' =>
                            $validated['description']
                            ?? $service->description,

                        'quantity' =>
                            $validated['quantity'],

                        'unit_price' =>
                            $validated['unit_price']
                            ?? $service->default_price,

                        'discount_amount' =>
                            $validated['discount_amount']
                            ?? 0,

                        'notes' =>
                            $validated['notes']
                            ?? null,
                    ]);
                },
            );

            return $this->responseService->success(
                'Repair job service updated successfully.',
                'business.repair-jobs.edit',
                [
                    'repairJob' =>
                        $repairJobRecord->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the repair job service.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $repairJob,
        int $repairJobService,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'repair_jobs.update',
        );

        $repairJobRecord = $this->tenantRepairJob(
            $user,
            $repairJob,
        );

        $repairJobServiceRecord =
            $this->tenantRepairJobService(
                $user,
                $repairJobRecord,
                $repairJobService,
            );

        try {
            DB::transaction(
                function () use (
                    $repairJobServiceRecord,
                ): void {
                    $repairJobServiceRecord->delete();
                },
            );

            return $this->responseService->success(
                'Service removed from the repair job successfully.',
                'business.repair-jobs.edit',
                [
                    'repairJob' =>
                        $repairJobRecord->id,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to remove the service from the repair job.',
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

    private function tenantRepairJob(
        User $user,
        int $repairJobId,
    ): RepairJob {
        return RepairJob::query()
            ->whereKey($repairJobId)
            ->where(
                'business_id',
                $user->business_id,
            )
            ->firstOrFail();
    }

    private function tenantRepairJobService(
        User $user,
        RepairJob $repairJob,
        int $repairJobServiceId,
    ): RepairJobService {
        return RepairJobService::query()
            ->whereKey($repairJobServiceId)
            ->where(
                'business_id',
                $user->business_id,
            )
            ->where(
                'repair_job_id',
                $repairJob->id,
            )
            ->firstOrFail();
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
    ): array {
        return [
            'service_id' => [
                'required',
                'integer',

                Rule::exists(
                    'services',
                    'id',
                )->where(
                    fn ($query) => $query
                        ->where(
                            'business_id',
                            $user->business_id,
                        ),
                ),
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],

            'unit_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
            'unit_price' => filled(
                $request->input('unit_price'),
            )
                ? $request->input('unit_price')
                : null,

            'discount_amount' => filled(
                $request->input(
                    'discount_amount',
                ),
            )
                ? $request->input(
                    'discount_amount',
                )
                : 0,

            'description' =>
                $this->nullableTrimmed(
                    $request->input(
                        'description',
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
        if (! filled($value)) {
            return null;
        }

        return trim(
            (string) $value,
        );
    }
}