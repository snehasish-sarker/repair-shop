<?php

use App\Http\Controllers\Business\Auth\BusinessAuthController;
use App\Http\Controllers\Business\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:web')->group(function (): void {
    Route::get('/login', [BusinessAuthController::class, 'create'])
        ->name('login');

    Route::post('/login', [BusinessAuthController::class, 'store'])
        ->name('login.store');
});

Route::middleware([
    'auth:web',
    'business.permission.team',
])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [BusinessAuthController::class, 'destroy'])
        ->name('logout');
});