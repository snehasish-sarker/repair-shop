<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.view',

            // Roles
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',

            // Staff
            'staff.view',
            'staff.create',
            'staff.update',
            'staff.delete',

            // Customers
            'customers.view',
            'customers.create',
            'customers.update',
            'customers.delete',

            // Devices
            'devices.view',
            'devices.create',
            'devices.update',
            'devices.delete',

            // Services
            'services.view',
            'services.create',
            'services.update',
            'services.delete',

            // Repair Jobs
            'repair_jobs.view',
            'repair_jobs.create',
            'repair_jobs.update',
            'repair_jobs.delete',
            'repair_jobs.assign',
            'repair_jobs.update_status',

            // Inventory
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.delete',
            'inventory.adjust',

            // Suppliers
            'suppliers.view',
            'suppliers.create',
            'suppliers.update',
            'suppliers.delete',

            // Inventory Purchases
            'purchases.view',
            'purchases.create',
            'purchases.update',
            'purchases.delete',

            // Payments
            'payments.view',
            'payments.create',
            'payments.refund',

            // Invoices
            'invoices.view',
            'invoices.create',
            'invoices.update',
            'invoices.delete',
            'invoices.print',

            // Expenses
            'expenses.view',
            'expenses.create',
            'expenses.update',
            'expenses.delete',

            // Cash Register
            'cash_register.view',
            'cash_register.open',
            'cash_register.close',
            'cash_register.create_transaction',
            'cash_register.void_transaction',

            // Reports
            'reports.view',
            'reports.export',

            // Business Settings
            'business_settings.view',
            'business_settings.update',

            // Subscription
            'subscription.view',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                [
                    'name' => $permission,
                    'guard_name' => 'web',
                ],
                [],
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}