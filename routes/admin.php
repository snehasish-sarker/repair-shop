<?php

use App\Http\Controllers\Admin\Auth\AdminAuthController;
use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BusinessOwnerController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\BusinessSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'create'])
        ->name('login');

    Route::post('/login', [AdminAuthController::class, 'store'])
        ->name('login.store');
});

Route::middleware('auth:admin')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::resource('businesses', BusinessController::class)
        ->except('show');    

    Route::resource('business-owners', BusinessOwnerController::class)
        ->except(['show']);   
        
    Route::resource('permissions', PermissionController::class)
        ->except(['show']);   
        
    Route::resource('subscription-plans', SubscriptionPlanController::class)
        ->except(['show']);
        
    Route::resource('business-subscriptions', BusinessSubscriptionController::class)
        ->except(['show']);

    Route::prefix('profile')
        ->name('profile.')
        ->group(function (): void {
            Route::get('/', [ProfileController::class, 'edit'])->name('edit');
            Route::put('/', [ProfileController::class, 'update'])->name('update');
            Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        });

    Route::post('/logout', [AdminAuthController::class, 'destroy'])
        ->name('logout');
});