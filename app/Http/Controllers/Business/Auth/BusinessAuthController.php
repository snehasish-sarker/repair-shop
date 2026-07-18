<?php

namespace App\Http\Controllers\Business\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

class BusinessAuthController extends Controller
{
    public function __construct(
        private readonly ResponseService $responseService,
    ) {
    }

    public function create(): Response
    {
        return $this->responseService->render(
            'Business/Auth/Login',
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
            ],
            'remember' => [
                'nullable',
                'boolean',
            ],
        ]);

        $remember = (bool) ($credentials['remember'] ?? false);

        unset($credentials['remember']);

        if (! Auth::guard('web')->attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::guard('web')->user();

        if (! $user->isActive()) {
            $this->logout($request);

            throw ValidationException::withMessages([
                'email' => 'Your account is not active.',
            ]);
        }

        if ($user->business_id === null || $user->business === null) {
            $this->logout($request);

            throw ValidationException::withMessages([
                'email' => 'No business is assigned to this account.',
            ]);
        }

        if ($user->business->status !== 'active') {
            $this->logout($request);

            throw ValidationException::withMessages([
                'email' => 'Your business account is not active.',
            ]);
        }

        $hasActiveSubscription = $user->business
            ->subscriptions()
            ->where('status', 'active')
            ->where(function ($query): void {
                $query
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query): void {
                $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->exists();

        if (! $hasActiveSubscription) {
            $this->logout($request);

            throw ValidationException::withMessages([
                'email' => 'Your business does not have an active subscription.',
            ]);
        }

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId($user->business_id);

        return redirect()->intended(
            route('business.dashboard'),
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->logout($request);

        return $this->responseService->success(
            'Logged out successfully.',
            'business.login',
        );
    }

    private function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        app(PermissionRegistrar::class)
            ->setPermissionsTeamId(null);

        // Rotate the session ID while preserving other guard data.
        $request->session()->regenerate();

        // Rotate only the CSRF token.
        $request->session()->regenerateToken();
    }
}