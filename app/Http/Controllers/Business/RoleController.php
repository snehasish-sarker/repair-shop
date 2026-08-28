<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class RoleController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'roles.view',
        );

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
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

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $roles = Role::query()
            ->where(
                'guard_name',
                'web',
            )
            ->where(
                'business_id',
                $user->business_id,
            )
            ->withCount('permissions')
            ->when(
                $search !== '',
                fn ($query) => $query->where(
                    'name',
                    'like',
                    "%{$search}%",
                ),
            )
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return $this->responseService->render(
            'Business/Roles/Index',
            [
                'roles' => $this
                    ->responseService
                    ->pagination(
                        $roles,
                        fn (Role $role): array => [
                            'id' => $role->id,
                            'name' => $role->name,
                            'permissions_count' =>
                                $role->permissions_count,
                            'created_at' => $role
                                ->created_at
                                ?->format(
                                    'd M Y, h:i A',
                                ),
                        ],
                    ),

                'filters' => [
                    'search' => $search,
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
            'roles.create',
        );

        return $this->responseService->render(
            'Business/Roles/Create',
            [
                'permissionGroups' =>
                    $this->permissionGroups(),
            ],
        );
    }

    public function store(
        Request $request,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'roles.create',
        );

        $this->normalizeName($request);

        $validated = $request->validate(
            $this->rules($user),
            $this->validationMessages(),
        );

        $this->ensureAssignablePermissions(
            $user,
            $validated['permissions'] ?? [],
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $user,
                ): void {
                    $role = Role::query()->create([
                        'business_id' =>
                            $user->business_id,
                        'name' => $validated['name'],
                        'guard_name' => 'web',
                    ]);

                    $permissions = Permission::query()
                        ->where('guard_name', 'web')
                        ->whereIn(
                            'id',
                            $validated['permissions'] ?? [],
                        )
                        ->get();

                    $role->syncPermissions(
                        $permissions,
                    );
                },
            );

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            return $this->responseService->success(
                'Role created successfully.',
                'business.roles.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the role.',
            );
        }
    }

    public function edit(
        Request $request,
        int $role,
    ): Response {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'roles.update',
        );

        $role = $this->tenantRole(
            $user,
            $role,
        );

        $role->load([
            'permissions:id,name',
        ]);

        return $this->responseService->render(
            'Business/Roles/Edit',
            [
                'role' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permission_ids' => $role
                        ->permissions
                        ->pluck('id')
                        ->map(
                            fn ($permissionId): int =>
                                (int) $permissionId,
                        )
                        ->values()
                        ->all(),
                ],

                'permissionGroups' =>
                    $this->permissionGroups(),
            ],
        );
    }

    public function update(
        Request $request,
        int $role,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'roles.update',
        );

        $role = $this->tenantRole(
            $user,
            $role,
        );

        $this->normalizeName($request);

        $validated = $request->validate(
            $this->rules(
                $user,
                $role,
            ),
            $this->validationMessages(),
        );

        $this->ensureAssignablePermissions(
            $user,
            $validated['permissions'] ?? [],
        );

        try {
            DB::transaction(
                function () use (
                    $validated,
                    $role,
                ): void {
                    $role->update([
                        'name' => $validated['name'],
                    ]);

                    $permissions = Permission::query()
                        ->where('guard_name', 'web')
                        ->whereIn(
                            'id',
                            $validated['permissions'] ?? [],
                        )
                        ->get();

                    $role->syncPermissions(
                        $permissions,
                    );
                },
            );

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            return $this->responseService->success(
                'Role updated successfully.',
                'business.roles.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the role.',
            );
        }
    }

    public function destroy(
        Request $request,
        int $role,
    ): RedirectResponse {
        $user = $this->businessUser($request);

        $this->ensureCan(
            $user,
            'roles.delete',
        );

        $role = $this->tenantRole(
            $user,
            $role,
        );

        if (
            $this->roleHasAssignedUsers(
                $role,
                (int) $user->business_id,
            )
        ) {
            return $this->responseService->fail(
                'This role is assigned to staff and cannot be deleted.',
            );
        }

        try {
            $role->delete();

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            return $this->responseService->success(
                'Role deleted successfully.',
                'business.roles.index',
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the role.',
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

    private function tenantRole(
        User $user,
        int $roleId,
    ): Role {
        return Role::query()
            ->whereKey($roleId)
            ->where(
                'guard_name',
                'web',
            )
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
        ?Role $role = null,
    ): array {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[A-Za-z][A-Za-z0-9 _-]*$/',
                Rule::unique(
                    'roles',
                    'name',
                )
                    ->where(
                        fn ($query) => $query
                            ->where(
                                'guard_name',
                                'web',
                            )
                            ->where(
                                'business_id',
                                $user->business_id,
                            ),
                    )
                    ->ignore($role?->id),
            ],

            'permissions' => [
                'nullable',
                'array',
            ],

            'permissions.*' => [
                'integer',
                'distinct',
                Rule::exists(
                    'permissions',
                    'id',
                )->where(
                    fn ($query) => $query->where(
                        'guard_name',
                        'web',
                    ),
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.regex' =>
                'The role name may contain letters, numbers, spaces, hyphens, and underscores.',
        ];
    }

    /**
     * @param array<int, int> $permissionIds
     */
    private function ensureAssignablePermissions(
        User $user,
        array $permissionIds,
    ): void {
        if (
            $permissionIds === [] ||
            $user->isOwner()
        ) {
            return;
        }

        $ownedPermissionIds = $user
            ->getAllPermissions()
            ->pluck('id')
            ->all();

        $disallowedPermissionIds = array_diff(
            $permissionIds,
            $ownedPermissionIds,
        );

        if ($disallowedPermissionIds !== []) {
            throw ValidationException::withMessages([
                'permissions' =>
                    'You cannot assign permissions that you do not currently have.',
            ]);
        }
    }

    private function normalizeName(
        Request $request,
    ): void {
        $request->merge([
            'name' => trim(
                (string) $request->input('name'),
            ),
        ]);
    }

    /**
     * @return array<int, array{
     *     group: string,
     *     label: string,
     *     permissions: array<int, array{
     *         id: int,
     *         name: string,
     *         label: string
     *     }>
     * }>
     */
    private function permissionGroups(): array
    {
        return Permission::query()
            ->where(
                'guard_name',
                'web',
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ])
            ->groupBy(
                fn (Permission $permission): string =>
                    Str::before(
                        $permission->name,
                        '.',
                    ),
            )
            ->map(
                function (
                    $permissions,
                    string $group,
                ): array {
                    return [
                        'group' => $group,
                        'label' => Str::headline(
                            $group,
                        ),
                        'permissions' => $permissions
                            ->map(
                                fn (
                                    Permission $permission,
                                ): array => [
                                    'id' => $permission->id,
                                    'name' => $permission->name,
                                    'label' => Str::headline(
                                        Str::after(
                                            $permission->name,
                                            '.',
                                        ),
                                    ),
                                ],
                            )
                            ->values()
                            ->all(),
                    ];
                },
            )
            ->values()
            ->all();
    }

    private function roleHasAssignedUsers(
        Role $role,
        int $businessId,
    ): bool {
        $tableNames = config(
            'permission.table_names',
        );

        $columnNames = config(
            'permission.column_names',
        );

        $rolePivotKey =
            $columnNames['role_pivot_key']
            ?? 'role_id';

        $teamForeignKey =
            $columnNames['team_foreign_key']
            ?? 'business_id';

        return DB::table(
            $tableNames['model_has_roles'],
        )
            ->where(
                $rolePivotKey,
                $role->id,
            )
            ->where(
                $teamForeignKey,
                $businessId,
            )
            ->where(
                'model_type',
                User::class,
            )
            ->exists();
    }
}