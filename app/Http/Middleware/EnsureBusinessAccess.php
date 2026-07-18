<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');

        if ($user === null) {
            return redirect()->route('business.login');
        }

        if (!$user->isActive()) {
            return $this->logoutAndRedirect(
                $request,
                'Your account is not active.',
            );
        }

        $user->loadMissing('business');

        if ($user->business_id === null || $user->business === null) {
            return $this->logoutAndRedirect(
                $request,
                'No business is assigned to this account.',
            );
        }

        if ($user->business->status !== 'active') {
            return $this->logoutAndRedirect(
                $request,
                'Your business account is not active.',
            );
        }

        return $next($request);
    }

    private function logoutAndRedirect(
        Request $request,
        string $message,
    ): Response {
        Auth::guard('web')->logout();

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('business.login')
            ->with('error', $message);
    }
}