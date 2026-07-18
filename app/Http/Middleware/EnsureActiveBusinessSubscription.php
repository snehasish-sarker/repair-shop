<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\BusinessSubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveBusinessSubscription
{
    public function __construct(
        private readonly BusinessSubscriptionService $businessSubscriptionService,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null || $user->business_id === null,
            403,
        );

        abort_if(
            $this->businessSubscriptionService->activeSubscription(
                (int) $user->business_id,
            ) === null,
            403,
            'An active subscription is required to access this feature.',
        );

        return $next($request);
    }
}