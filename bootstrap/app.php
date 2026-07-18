<?php

use App\Http\Middleware\EnsureActiveBusinessSubscription;
use App\Http\Middleware\EnsureBusinessAccess;
use App\Http\Middleware\EnsureBusinessSubscriptionFeature;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetBusinessPermissionTeam;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware('web')
                ->prefix('business')
                ->name('business.')
                ->group(base_path('routes/business.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(
            fn (Request $request): string => $request->is('admin/*')
                ? route('admin.login')
                : route('business.login'),
        );

        $middleware->redirectUsersTo(
            fn (Request $request): string => $request->is('admin/*')
                ? route('admin.dashboard')
                : route('business.dashboard'),
        );

        $middleware->alias([
            'business.access' => EnsureBusinessAccess::class,
            'business.permission.team' => SetBusinessPermissionTeam::class,
            'business.subscription.active' => EnsureActiveBusinessSubscription::class,
            'business.subscription.feature' => EnsureBusinessSubscriptionFeature::class,
        ]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();