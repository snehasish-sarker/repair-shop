<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Throwable;

class PermissionController extends Controller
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
            'group' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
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

        $group = trim(
            (string) ($validated['group'] ?? '')
        );

        $perPage = (int) (
            $validated['per_page'] ?? 10
        );

        $permissions = Permission::query()
            ->withCount('roles')
            ->where('guard_name', 'web')
            ->when(
                $search,
                fn ($query) => $query->where(
                    'name',
                    'like',
                    "%{$search}%"
                )
            )
            ->when(
                $group,
                fn ($query) => $query->where(
                    'name',
                    'like',
                    "{$group}.%"
                )
            )
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $groups = Permission::query()
            ->where('guard_name', 'web')
            ->selectRaw(
                "SUBSTRING_INDEX(name, '.', 1) as permission_group"
            )
            ->distinct()
            ->orderBy('permission_group')
            ->pluck('permission_group')
            ->filter()
            ->values();

        return $this->responseService->render(
            'Admin/Permissions/Index',
            [
                'permissions' => $this
                    ->responseService
                    ->pagination(
                        $permissions,
                        fn (Permission $permission): array => [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'group' => Str::before(
                                $permission->name,
                                '.'
                            ),
                            'roles_count' => $permission
                                ->roles_count,
                            'created_at' => $permission
                                ->created_at
                                ?->format(
                                    'd M Y, h:i A'
                                ),
                        ]
                    ),
                'groups' => $groups,
                'filters' => [
                    'search' => $search,
                    'group' => $group,
                    'per_page' => $perPage,
                ],
            ]
        );
    }

    public function create(): Response
    {
        return $this->responseService->render(
            'Admin/Permissions/Create'
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => Str::lower(
                trim((string) $request->input('name'))
            ),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/',
                Rule::unique('permissions', 'name')
                    ->where(
                        fn ($query) => $query->where(
                            'guard_name',
                            'web'
                        )
                    ),
            ],
        ], [
            'name.regex' => 'Use a permission name such as repairs.view or staff.create.',
        ]);

        try {
            Permission::query()->create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            return $this->responseService->success(
                'Permission created successfully.',
                'admin.permissions.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to create the permission.'
            );
        }
    }

    public function edit(
        Permission $permission
    ): Response {
        abort_unless(
            $permission->guard_name === 'web',
            404
        );

        return $this->responseService->render(
            'Admin/Permissions/Edit',
            [
                'permission' => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                ],
            ]
        );
    }

    public function update(
        Request $request,
        Permission $permission
    ): RedirectResponse {
        abort_unless(
            $permission->guard_name === 'web',
            404
        );

        $request->merge([
            'name' => Str::lower(
                trim((string) $request->input('name'))
            ),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/',
                Rule::unique('permissions', 'name')
                    ->where(
                        fn ($query) => $query->where(
                            'guard_name',
                            'web'
                        )
                    )
                    ->ignore($permission->id),
            ],
        ], [
            'name.regex' => 'Use a permission name such as repairs.view or staff.create.',
        ]);

        try {
            $permission->update([
                'name' => $validated['name'],
            ]);

            return $this->responseService->success(
                'Permission updated successfully.',
                'admin.permissions.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to update the permission.'
            );
        }
    }

    public function destroy(
        Permission $permission
    ): RedirectResponse {
        abort_unless(
            $permission->guard_name === 'web',
            404
        );

        $tableNames = config(
            'permission.table_names'
        );

        $columnNames = config(
            'permission.column_names'
        );

        $permissionPivotKey = $columnNames[
            'permission_pivot_key'
        ] ?? 'permission_id';

        $assignedToRole = $permission
            ->roles()
            ->exists();

        $assignedDirectly = DB::table(
            $tableNames['model_has_permissions']
        )
            ->where(
                $permissionPivotKey,
                $permission->id
            )
            ->exists();

        if ($assignedToRole || $assignedDirectly) {
            return $this->responseService->fail(
                'This permission is currently assigned and cannot be deleted.'
            );
        }

        try {
            $permission->delete();

            return $this->responseService->success(
                'Permission deleted successfully.',
                'admin.permissions.index'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->responseService->fail(
                'Unable to delete the permission.'
            );
        }
    }
}