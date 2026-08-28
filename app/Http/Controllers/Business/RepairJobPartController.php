<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\RepairJob;
use App\Models\RepairJobPart;
use App\Models\User;
use App\Services\RepairJobPartService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class RepairJobPartController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly RepairJobPartService $repairJobPartService,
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
            $this->storeRules($user),
            $this->validationMessages(),
        );

        try {
            $this->repairJobPartService->addPart(
                businessId: (int) $user->business_id,
                repairJobId: $repairJobRecord->id,
                createdBy: $user->id,
                data: $validated,
            );

            return $this->responseService->success(
                'Part added to the repair job successfully.',
                'business.repair-jobs.edit',
                [
                    'repairJob' => $repairJobRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to add the part to the repair job.',
            );
        }
    }

    public function update(
        Request $request,
        int $repairJob,
        int $part,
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

        $repairJobPart = $this->tenantRepairJobPart(
            $user,
            $repairJobRecord,
            $part,
        );

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->updateRules(),
            $this->validationMessages(),
        );

        try {
            $this->repairJobPartService->updatePart(
                businessId: (int) $user->business_id,
                repairJobId: $repairJobRecord->id,
                repairJobPartId: $repairJobPart->id,
                createdBy: $user->id,
                data: $validated,
            );

            return $this->responseService->success(
                'Repair job part updated successfully.',
                'business.repair-jobs.edit',
                [
                    'repairJob' => $repairJobRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the repair job part.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $repairJob,
        int $part,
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

        $repairJobPart = $this->tenantRepairJobPart(
            $user,
            $repairJobRecord,
            $part,
        );

        try {
            $this->repairJobPartService->removePart(
                businessId: (int) $user->business_id,
                repairJobId: $repairJobRecord->id,
                repairJobPartId: $repairJobPart->id,
                createdBy: $user->id,
            );

            return $this->responseService->success(
                'Part removed from the repair job and returned to inventory successfully.',
                'business.repair-jobs.edit',
                [
                    'repairJob' => $repairJobRecord->id,
                ],
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to remove the repair job part.',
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

    private function tenantRepairJobPart(
        User $user,
        RepairJob $repairJob,
        int $repairJobPartId,
    ): RepairJobPart {
        return RepairJobPart::query()
            ->whereKey($repairJobPartId)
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

    /**
     * @return array<string, array<int, mixed>>
     */
    private function storeRules(
        User $user,
    ): array {
        return [
            'inventory_item_id' => [
                'required',
                'integer',
                Rule::exists(
                    'inventory_items',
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

            'quantity' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:999999999.99',
            ],

            'selling_price' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],

            'discount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function updateRules(): array
    {
        return [
            'quantity' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:999999999.99',
            ],

            'selling_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],

            'discount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'inventory_item_id.required' =>
                'Please select an inventory item.',

            'inventory_item_id.exists' =>
                'The selected inventory item is unavailable.',

            'quantity.required' =>
                'Please enter the part quantity.',

            'quantity.gt' =>
                'The part quantity must be greater than zero.',

            'quantity.decimal' =>
                'The quantity may contain up to two decimal places.',

            'selling_price.required' =>
                'Please enter the selling price.',

            'selling_price.min' =>
                'The selling price cannot be negative.',

            'selling_price.decimal' =>
                'The selling price may contain up to two decimal places.',

            'discount.required' =>
                'Please enter the discount amount.',

            'discount.min' =>
                'The discount cannot be negative.',

            'discount.decimal' =>
                'The discount may contain up to two decimal places.',
        ];
    }

    private function normalizeInput(
        Request $request,
    ): void {
        $request->merge([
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