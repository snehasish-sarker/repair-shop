<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\PermissionRegistrar;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        /** @var User|null $businessUser */
        $businessUser = $request->is('business/*')
            ? $request->user('web')
            : null;

        /** @var Admin|null $admin */
        $admin = $request->is('admin/*')
            ? $request->user('admin')
            : null;

        if ($request->is('business/*')) {
            app(PermissionRegistrar::class)
                ->setPermissionsTeamId(
                    $businessUser?->business_id,
                );
        }

        if ($businessUser !== null) {
            $businessUser->loadMissing([
                'business:id,name,slug,status',
            ]);
        }

        return [
            ...parent::share($request),

             'flash' => [
                'success' => fn (): ?string =>
                    $request->session()->get('success'),

                'error' => fn (): ?string =>
                    $request->session()->get('error'),

                'warning' => fn (): ?string =>
                    $request->session()->get('warning'),

                'info' => fn (): ?string =>
                    $request->session()->get('info'),
            ],

            'auth' => [
                'admin' => $admin
                    ? [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                    ]
                    : null,

                'user' => $businessUser
                    ? [
                        'id' => $businessUser->id,
                        'business_id' => $businessUser->business_id,
                        'name' => $businessUser->name,
                        'email' => $businessUser->email,
                        'phone' => $businessUser->phone,
                        'user_type' => $businessUser->user_type,
                        'status' => $businessUser->status,
                    ]
                    : null,

                'business' => $businessUser?->business
                    ? [
                        'id' => $businessUser->business->id,
                        'name' => $businessUser->business->name,
                        'slug' => $businessUser->business->slug,
                        'status' => $businessUser->business->status,
                    ]
                    : null,

                'is_owner' => $businessUser?->isOwner() ?? false,

                'permissions' => $businessUser !== null
                    && ! $businessUser->isOwner()
                        ? $businessUser
                            ->getAllPermissions()
                            ->pluck('name')
                            ->values()
                            ->all()
                        : [],
            ],
        ];
    }
}