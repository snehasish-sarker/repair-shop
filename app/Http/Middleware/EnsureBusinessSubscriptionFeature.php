<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\BusinessSubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessSubscriptionFeature
{
    public function __construct(
        private readonly BusinessSubscriptionService $businessSubscriptionService,
    ) {
    }

    public function handle(
        Request $request,
        Closure $next,
        string $feature,
    ): Response {
        /** @var User|null $user */
        $user = $request->user('web');

        abort_if(
            $user === null || $user->business_id === null,
            403,
        );

        try {
            $this->businessSubscriptionService->ensureFeatureEnabled(
                (int) $user->business_id,
                $feature,
            );
        } catch (ValidationException $exception) {
            abort(
                403,
                $exception->validator->errors()->first(
                    'subscription',
                    'This feature is not available under your current subscription.',
                ),
            );
        }

        return $next($request);
    }
}