<?php

use App\Http\Controllers\Business\Auth\BusinessAuthController;
use App\Http\Controllers\Business\BusinessSettingsController;
use App\Http\Controllers\Business\CashRegisterController;
use App\Http\Controllers\Business\CashRegisterSessionController;
use App\Http\Controllers\Business\CashRegisterTransactionController;
use App\Http\Controllers\Business\CustomerController;
use App\Http\Controllers\Business\DashboardController;
use App\Http\Controllers\Business\DeviceController;
use App\Http\Controllers\Business\ExpenseCategoryController;
use App\Http\Controllers\Business\ExpenseController;
use App\Http\Controllers\Business\ExpenseVoidingController;
use App\Http\Controllers\Business\InventoryItemController;
use App\Http\Controllers\Business\InventoryMovementController;
use App\Http\Controllers\Business\InventoryPurchaseCancellationController;
use App\Http\Controllers\Business\InventoryPurchaseController;
use App\Http\Controllers\Business\InventoryPurchaseItemController;
use App\Http\Controllers\Business\InventoryPurchaseReceivingController;
use App\Http\Controllers\Business\InvoiceController;
use App\Http\Controllers\Business\InvoiceIssuanceController;
use App\Http\Controllers\Business\InvoiceItemController;
use App\Http\Controllers\Business\InvoicePaymentController;
use App\Http\Controllers\Business\InvoiceVoidingController;
use App\Http\Controllers\Business\ProfileController;
use App\Http\Controllers\Business\RepairJobController;
use App\Http\Controllers\Business\RepairJobPartController;
use App\Http\Controllers\Business\RepairJobServiceController;
use App\Http\Controllers\Business\ReportController;
use App\Http\Controllers\Business\RoleController;
use App\Http\Controllers\Business\ServiceController;
use App\Http\Controllers\Business\StaffController;
use App\Http\Controllers\Business\SupplierController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:web')->group(function (): void {
    Route::get('/login', [BusinessAuthController::class, 'create'])->name('login');
    Route::post('/login', [BusinessAuthController::class, 'store'])->name('login.store');
});

Route::middleware([
    'auth:web',
    'business.access',
    'business.permission.team',
])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('business.subscription.active')->group(function (): void {
        Route::resource('roles', RoleController::class)->except(['show']);
        Route::resource('staff', StaffController::class)->except(['show']);
        Route::resource('customers', CustomerController::class)->except(['show']);
        Route::resource('devices', DeviceController::class)->except(['show']);
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::resource('repair-jobs', RepairJobController::class)->except(['show']);

        Route::post('repair-jobs/{repairJob}/services', [RepairJobServiceController::class, 'store'])->name('repair-jobs.services.store');
        Route::put('repair-jobs/{repairJob}/services/{repairJobService}', [RepairJobServiceController::class, 'update'])->name('repair-jobs.services.update');
        Route::delete('repair-jobs/{repairJob}/services/{repairJobService}', [RepairJobServiceController::class, 'destroy'])->name('repair-jobs.services.destroy');

        Route::middleware('business.subscription.feature:inventory')->group(function (): void {
            Route::prefix('repair-jobs/{repairJob}/parts')
                ->name('repair-jobs.parts.')
                ->controller(RepairJobPartController::class)
                ->group(function (): void {
                    Route::post('/', 'store')->name('store');
                    Route::put('/{part}', 'update')->name('update');
                    Route::delete('/{part}', 'destroy')->name('destroy');
                });

            Route::resource('inventory', InventoryItemController::class)
                ->parameters(['inventory' => 'inventoryItem'])
                ->except(['show']);

            Route::post('inventory/{inventoryItem}/adjust', [InventoryMovementController::class, 'store'])->name('inventory.adjustments.store');
            Route::get('inventory/{inventoryItem}/movements', [InventoryMovementController::class, 'index'])->name('inventory.movements.index');
        });

        Route::middleware('business.subscription.feature:suppliers')->group(function (): void {
            Route::resource('suppliers', SupplierController::class)->except(['show']);
        });

        Route::middleware('business.subscription.feature:purchases')->group(function (): void {
            Route::resource('inventory-purchases', InventoryPurchaseController::class)
                ->parameters(['inventory-purchases' => 'inventoryPurchase'])
                ->except(['show']);

            Route::prefix('inventory-purchases/{inventoryPurchase}/items')
                ->name('inventory-purchases.items.')
                ->controller(InventoryPurchaseItemController::class)
                ->group(function (): void {
                    Route::post('/', 'store')->name('store');
                    Route::put('/{purchaseItem}', 'update')->name('update');
                    Route::delete('/{purchaseItem}', 'destroy')->name('destroy');
                });

            Route::post('inventory-purchases/{inventoryPurchase}/receive', [InventoryPurchaseReceivingController::class, 'store'])->name('inventory-purchases.receive');
            Route::post('inventory-purchases/{inventoryPurchase}/cancel', [InventoryPurchaseCancellationController::class, 'store'])->name('inventory-purchases.cancel');
        });

        Route::resource('invoices', InvoiceController::class)->except(['show']);

        Route::post('invoices/{invoice}/items', [InvoiceItemController::class, 'store'])->name('invoices.items.store');
        Route::put('invoices/{invoice}/items/{invoiceItem}', [InvoiceItemController::class, 'update'])->name('invoices.items.update');
        Route::delete('invoices/{invoice}/items/{invoiceItem}', [InvoiceItemController::class, 'destroy'])->name('invoices.items.destroy');
        Route::post('invoices/{invoice}/issue', [InvoiceIssuanceController::class, 'store'])->name('invoices.issue');
        Route::post('invoices/{invoice}/payments', [InvoicePaymentController::class, 'store'])->name('invoices.payments.store');
        Route::post('invoices/{invoice}/payments/{invoicePayment}/void', [InvoicePaymentController::class, 'destroy'])->name('invoices.payments.void');
        Route::post('invoices/{invoice}/void', [InvoiceVoidingController::class, 'store'])->name('invoices.void');

        Route::resource('expense-categories', ExpenseCategoryController::class)->except(['show']);
        Route::resource('expenses', ExpenseController::class)->except(['show', 'destroy']);
        Route::post('expenses/{expense}/void', [ExpenseVoidingController::class, 'store'])->name('expenses.void');

        Route::prefix('cash-register')
            ->name('cash-register.')
            ->group(function (): void {
                Route::get('/', [CashRegisterController::class, 'index'])->name('index');
                Route::post('/open', [CashRegisterSessionController::class, 'open'])->name('open');
                Route::post('/{cashRegisterSession}/close', [CashRegisterSessionController::class, 'close'])->name('close');
                Route::post('/{cashRegisterSession}/transactions', [CashRegisterTransactionController::class, 'store'])->name('transactions.store');
                Route::post('/{cashRegisterSession}/transactions/{cashRegisterTransaction}/void', [CashRegisterTransactionController::class, 'void'])->name('transactions.void');
            });

        Route::get('/reports', [ReportController::class, 'index'])
            ->middleware('business.subscription.feature:advanced_reports')
            ->name('reports.index');
    });

    Route::prefix('settings')
        ->name('settings.')
        ->group(function (): void {
            Route::get('/', [BusinessSettingsController::class, 'index'])->name('index');
            Route::put('/', [BusinessSettingsController::class, 'update'])->name('update');
        });

    Route::prefix('profile')
        ->name('profile.')
        ->group(function (): void {
            Route::get('/', [ProfileController::class, 'edit'])->name('edit');
            Route::put('/', [ProfileController::class, 'update'])->name('update');
            Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        });

    Route::post('/logout', [BusinessAuthController::class, 'destroy'])->name('logout');
});