<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetBusinessPermissionTeam
{
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        $user = $request->user('web');

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId(
                $user?->business_id,
            );

        return $next($request);
    }
}