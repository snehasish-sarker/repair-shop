<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BusinessSubscriptionService;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class StaffController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
        private readonly BusinessSubscriptionService $businessSubscriptionService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'staff.view');

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'role_id' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where(
                    fn ($query) => $query
                        ->where('business_id', $user->business_id)
                        ->where('guard_name', 'web'),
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
        $roleId = isset($validated['role_id'])
            ? (int) $validated['role_id']
            : null;
        $perPage = (int) ($validated['per_page'] ?? 10);

        $staff = User::query()
            ->where('business_id', $user->business_id)
            ->where('user_type', 'staff')
            ->with(['roles:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(
                $status !== null,
                fn ($query) => $query->where('status', $status),
            )
            ->when(
                $roleId !== null,
                fn ($query) => $query->whereHas(
                    'roles',
                    fn ($roleQuery) => $roleQuery->whereKey($roleId),
                ),
            )
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render('Business/Staff/Index', [
            'staff' => $this->responseService->pagination(
                $staff,
                function (User $staffMember): array {
                    $role = $staffMember->roles->first();

                    return [
                        'id' => $staffMember->id,
                        'name' => $staffMember->name,
                        'email' => $staffMember->email,
                        'phone' => $staffMember->phone,
                        'status' => $staffMember->status === 'active',
                        'role' => $role
                            ? [
                                'id' => $role->id,
                                'name' => $role->name,
                            ]
                            : null,
                        'created_at' => $staffMember->created_at?->format(
                            'd M Y, h:i A',
                        ),
                    ];
                },
            ),
            'roles' => $this->rolesForBusiness($user),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'role_id' => $roleId,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'staff.create');

        return $this->responseService->render('Business/Staff/Create', [
            'roles' => $this->rolesForBusiness($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'staff.create');
        $this->normalizeInput($request);

        $validated = $request->validate($this->rules($user));

        $role = $this->tenantRole(
            $user,
            (int) $validated['role_id'],
        );

        $this->ensureAssignableRole($user, $role);

        try {
            DB::transaction(function () use ($validated, $user, $role): void {
                $this->businessSubscriptionService->ensureStaffCapacity(
                    (int) $user->business_id,
                );

                $staff = User::query()->create([
                    'business_id' => $user->business_id,
                    'user_type' => 'staff',
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => $validated['password'],
                    'status' => ($validated['status'] ?? true)
                        ? 'active'
                        : 'inactive',
                ]);

                $staff->syncRoles([$role]);
            }, 3);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->responseService->success(
                'Staff member created successfully.',
                'business.staff.index',
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the staff member.',
            );
        }
    }

    public function edit(Request $request, int $staff): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'staff.update');

        $staffMember = $this->tenantStaff($user, $staff);
        $staffMember->load(['roles:id,name']);

        return $this->responseService->render('Business/Staff/Edit', [
            'staffMember' => [
                'id' => $staffMember->id,
                'name' => $staffMember->name,
                'email' => $staffMember->email,
                'phone' => $staffMember->phone,
                'status' => $staffMember->status === 'active',
                'role_id' => $staffMember->roles->first()?->id,
            ],
            'roles' => $this->rolesForBusiness($user),
        ]);
    }

    public function update(
        Request $request,
        int $staff,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'staff.update');

        $staffMember = $this->tenantStaff($user, $staff);

        $this->normalizeInput($request);

        $validated = $request->validate(
            $this->rules($user, $staffMember),
        );

        $role = $this->tenantRole(
            $user,
            (int) $validated['role_id'],
        );

        $this->ensureAssignableRole($user, $role);

        try {
            DB::transaction(function () use (
                $validated,
                $staffMember,
                $role,
            ): void {
                $data = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'status' => ($validated['status'] ?? true)
                        ? 'active'
                        : 'inactive',
                ];

                if (!empty($validated['password'] ?? null)) {
                    $data['password'] = $validated['password'];
                }

                $staffMember->update($data);
                $staffMember->syncRoles([$role]);
            }, 3);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->responseService->success(
                'Staff member updated successfully.',
                'business.staff.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the staff member.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $staff,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan($user, 'staff.delete');

        $staffMember = $this->tenantStaff($user, $staff);

        try {
            DB::transaction(function () use ($staffMember): void {
                $staffMember->syncRoles([]);
                $staffMember->delete();
            }, 3);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return $this->responseService->success(
                'Staff member deleted successfully.',
                'business.staff.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the staff member.',
            );
        }
    }

    private function businessUser(Request $request): User
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null || $user->business_id === null,
            403,
        );

        app(PermissionRegistrar::class)->setPermissionsTeamId(
            $user->business_id,
        );

        return $user;
    }

    private function ensureCan(User $user, string $permission): void
    {
        abort_unless(
            $user->isOwner() || $user->can($permission),
            403,
        );
    }

    private function tenantStaff(User $user, int $staffId): User
    {
        return User::query()
            ->whereKey($staffId)
            ->where('business_id', $user->business_id)
            ->where('user_type', 'staff')
            ->firstOrFail();
    }

    private function tenantRole(User $user, int $roleId): Role
    {
        return Role::query()
            ->whereKey($roleId)
            ->where('business_id', $user->business_id)
            ->where('guard_name', 'web')
            ->firstOrFail();
    }

    private function ensureAssignableRole(User $user, Role $role): void
    {
        if ($user->isOwner()) {
            return;
        }

        $ownedPermissionIds = $user
            ->getAllPermissions()
            ->pluck('id')
            ->all();

        $rolePermissionIds = $role
            ->permissions()
            ->pluck('id')
            ->all();

        $disallowedPermissionIds = array_diff(
            $rolePermissionIds,
            $ownedPermissionIds,
        );

        if ($disallowedPermissionIds !== []) {
            throw ValidationException::withMessages([
                'role_id' =>
                    'You cannot assign a role that has permissions you do not currently have.',
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(User $user, ?User $staff = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff?->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('users', 'phone')->ignore($staff?->id),
            ],
            'password' => [
                $staff === null ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'status' => [
                'required',
                'boolean',
            ],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(
                    fn ($query) => $query
                        ->where('business_id', $user->business_id)
                        ->where('guard_name', 'web'),
                ),
            ],
        ];
    }

    private function normalizeInput(Request $request): void
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(
                trim((string) $request->input('email')),
            ),
            'phone' => filled($request->input('phone'))
                ? trim((string) $request->input('phone'))
                : null,
        ]);
    }

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string
     * }>
     */
    private function rolesForBusiness(User $user): array
    {
        return Role::query()
            ->where('business_id', $user->business_id)
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(
                fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                ],
            )
            ->all();
    }
}