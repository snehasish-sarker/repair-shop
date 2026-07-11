<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',

            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',

            'staff.view',
            'staff.create',
            'staff.update',
            'staff.delete',

            'customers.view',
            'customers.create',
            'customers.update',
            'customers.delete',

            'repair_jobs.view',
            'repair_jobs.create',
            'repair_jobs.update',
            'repair_jobs.delete',
            'repair_jobs.assign',
            'repair_jobs.update_status',

            'devices.view',
            'devices.create',
            'devices.update',
            'devices.delete',

            'services.view',
            'services.create',
            'services.update',
            'services.delete',

            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.delete',
            'inventory.adjust',

            'suppliers.view',
            'suppliers.create',
            'suppliers.update',
            'suppliers.delete',

            'purchases.view',
            'purchases.create',
            'purchases.update',
            'purchases.delete',

            'payments.view',
            'payments.create',
            'payments.refund',

            'invoices.view',
            'invoices.create',
            'invoices.update',
            'invoices.delete',
            'invoices.print',

            'warranties.view',
            'warranties.create',
            'warranties.update',
            'warranties.delete',

            'reports.view',
            'reports.export',

            'business_settings.view',
            'business_settings.update',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(
                [
                    'name' => $permission,
                    'guard_name' => 'web',
                ],
                []
            );
        }

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}