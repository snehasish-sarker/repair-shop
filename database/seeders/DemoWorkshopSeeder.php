<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\RepairJob;
use App\Models\RepairJobService as RepairJobServiceLine;
use App\Models\Service;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\ExpenseService;
use App\Services\InventoryPurchaseReceivingService;
use App\Services\InventoryPurchaseService;
use App\Services\InvoicePaymentService;
use App\Services\InvoiceService;
use App\Services\RepairJobPartService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds one fully populated demo business ("Prime Repair Workshop") so every
 * menu in the app has realistic, internally consistent sample data to show.
 *
 * Safe to run more than once: if the demo business already exists, seeding
 * is skipped entirely rather than attempting to merge transactional records.
 */
class DemoWorkshopSeeder extends Seeder
{
    private const BUSINESS_SLUG = 'prime-repair-workshop';

    private CashRegisterService $cashRegisterService;

    private ExpenseService $expenseService;

    private InventoryPurchaseReceivingService $receivingService;

    private InventoryPurchaseService $purchaseService;

    private InvoicePaymentService $invoicePaymentService;

    private InvoiceService $invoiceService;

    private RepairJobPartService $repairJobPartService;

    public function run(): void
    {
        if (Business::query()->where('slug', self::BUSINESS_SLUG)->exists()) {
            $this->command?->warn(
                'Demo workshop already exists — skipping DemoWorkshopSeeder.',
            );

            return;
        }

        $this->cashRegisterService = app(CashRegisterService::class);
        $this->expenseService = app(ExpenseService::class);
        $this->receivingService = app(InventoryPurchaseReceivingService::class);
        $this->purchaseService = app(InventoryPurchaseService::class);
        $this->invoicePaymentService = app(InvoicePaymentService::class);
        $this->invoiceService = app(InvoiceService::class);
        $this->repairJobPartService = app(RepairJobPartService::class);

        DB::transaction(function (): void {
            $plan = $this->createSubscriptionPlan();
            $business = $this->createBusiness();
            $owner = $this->createOwner($business);
            $this->createSubscription($business, $plan);

            app(PermissionRegistrar::class)->setPermissionsTeamId($business->id);

            $roles = $this->createRoles($business);
            $staff = $this->createStaff($business, $roles);

            $suppliers = $this->createSuppliers($business);
            $expenseCategories = $this->createExpenseCategories($business);
            $services = $this->createServices($business);
            $inventoryItems = $this->createInventoryItems($business);

            $this->stockInventory($business, $owner, $suppliers, $inventoryItems);

            $customers = $this->createCustomers($business);
            $devices = $this->createDevices($business, $customers);

            $repairJobs = $this->createRepairJobs(
                $business,
                $customers,
                $devices,
                $staff,
            );

            $this->seedPartsAndServices(
                $business,
                $repairJobs,
                $services,
                $inventoryItems,
                $staff,
            );

            $this->runHistoricalCashSession($business, $owner, $staff);
            $session = $this->openTodaysCashSession($business, $staff);

            $this->createInvoices(
                $business,
                $staff,
                $repairJobs,
                $session,
            );

            $this->createExpenses(
                $business,
                $staff,
                $expenseCategories,
                $suppliers,
                $session,
            );
        });

        $this->command?->info('Demo workshop seeded: ' . self::BUSINESS_SLUG);
        $this->command?->info('Owner login: owner@primerepair.test / password');
        $this->command?->info('Staff logins: nasrin@primerepair.test, kamal@primerepair.test, sadia@primerepair.test (password: password)');
    }

    private function createSubscriptionPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::query()->create([
            'name' => 'Professional',
            'slug' => 'demo-professional',
            'description' => 'Full-featured plan used for the demo workshop.',
            'price' => '49.99',
            'validity_days' => 365,
            'max_branches' => null,
            'max_staff' => 50,
            'max_monthly_repairs' => 1000,
            'max_inventory_items' => 5000,
            'features' => [
                'inventory' => true,
                'suppliers' => true,
                'purchases' => true,
                'warranties' => true,
                'advanced_reports' => true,
                'sms_notifications' => true,
                'custom_branding' => true,
                'data_export' => true,
                'api_access' => false,
                'priority_support' => true,
            ],
            'status' => SubscriptionPlan::STATUS_ACTIVE,
            'sort_order' => 1,
        ]);
    }

    private function createBusiness(): Business
    {
        return Business::query()->create([
            'name' => 'Prime Repair Workshop',
            'slug' => self::BUSINESS_SLUG,
            'email' => 'contact@primerepair.test',
            'phone' => '+8801700000001',
            'address' => "House 12, Road 5, Gulshan Avenue\nDhaka 1212, Bangladesh",
            'currency' => 'BDT',
            'status' => 'active',
        ]);
    }

    private function createOwner(Business $business): User
    {
        $owner = User::query()->create([
            'business_id' => $business->id,
            'user_type' => 'owner',
            'name' => 'Rafiq Ahmed',
            'email' => 'owner@primerepair.test',
            'phone' => '+8801711111111',
            'password' => 'password',
            'status' => 'active',
        ]);

        $business->update(['owner_id' => $owner->id]);

        return $owner;
    }

    private function createSubscription(
        Business $business,
        SubscriptionPlan $plan,
    ): BusinessSubscription {
        return BusinessSubscription::query()->create([
            'business_id' => $business->id,
            'subscription_plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'price' => $plan->price,
            'validity_days' => $plan->validity_days,
            'max_branches' => $plan->max_branches,
            'max_staff' => $plan->max_staff,
            'max_monthly_repairs' => $plan->max_monthly_repairs,
            'max_inventory_items' => $plan->max_inventory_items,
            'features' => $plan->features,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->addMonths(10),
            'status' => 'active',
            'notes' => 'Demo subscription seeded for showcase purposes.',
        ]);
    }

    /**
     * @return array<string, Role>
     */
    private function createRoles(Business $business): array
    {
        $permissionNames = fn (array $names): iterable => Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->get();

        $manager = Role::query()->create([
            'business_id' => $business->id,
            'name' => 'Manager',
            'guard_name' => 'web',
        ]);

        $manager->syncPermissions($permissionNames([
            'dashboard.view',
            'staff.view', 'staff.create', 'staff.update',
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
            'devices.view', 'devices.create', 'devices.update', 'devices.delete',
            'services.view', 'services.create', 'services.update', 'services.delete',
            'repair_jobs.view', 'repair_jobs.create', 'repair_jobs.update', 'repair_jobs.delete', 'repair_jobs.assign', 'repair_jobs.update_status',
            'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete', 'inventory.adjust',
            'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
            'purchases.view', 'purchases.create', 'purchases.update', 'purchases.delete',
            'payments.view', 'payments.create', 'payments.refund',
            'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete', 'invoices.print',
            'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
            'cash_register.view', 'cash_register.open', 'cash_register.close', 'cash_register.create_transaction', 'cash_register.void_transaction',
            'reports.view', 'reports.export',
            'business_settings.view',
            'subscription.view',
        ]));

        $technician = Role::query()->create([
            'business_id' => $business->id,
            'name' => 'Technician',
            'guard_name' => 'web',
        ]);

        $technician->syncPermissions($permissionNames([
            'dashboard.view',
            'customers.view',
            'devices.view', 'devices.create', 'devices.update',
            'services.view',
            'repair_jobs.view', 'repair_jobs.create', 'repair_jobs.update', 'repair_jobs.update_status',
            'inventory.view', 'inventory.adjust',
        ]));

        $cashier = Role::query()->create([
            'business_id' => $business->id,
            'name' => 'Cashier',
            'guard_name' => 'web',
        ]);

        $cashier->syncPermissions($permissionNames([
            'dashboard.view',
            'customers.view',
            'invoices.view', 'invoices.create', 'invoices.update', 'invoices.print',
            'payments.view', 'payments.create', 'payments.refund',
            'cash_register.view', 'cash_register.open', 'cash_register.close', 'cash_register.create_transaction', 'cash_register.void_transaction',
            'expenses.view', 'expenses.create',
        ]));

        return [
            'manager' => $manager,
            'technician' => $technician,
            'cashier' => $cashier,
        ];
    }

    /**
     * @param array<string, Role> $roles
     *
     * @return array<string, User>
     */
    private function createStaff(Business $business, array $roles): array
    {
        $manager = User::query()->create([
            'business_id' => $business->id,
            'user_type' => 'staff',
            'name' => 'Nasrin Akter',
            'email' => 'nasrin@primerepair.test',
            'phone' => '+8801722222222',
            'password' => 'password',
            'status' => 'active',
        ]);

        $manager->syncRoles([$roles['manager']]);

        $technician = User::query()->create([
            'business_id' => $business->id,
            'user_type' => 'staff',
            'name' => 'Kamal Hossain',
            'email' => 'kamal@primerepair.test',
            'phone' => '+8801733333333',
            'password' => 'password',
            'status' => 'active',
        ]);

        $technician->syncRoles([$roles['technician']]);

        $cashier = User::query()->create([
            'business_id' => $business->id,
            'user_type' => 'staff',
            'name' => 'Sadia Islam',
            'email' => 'sadia@primerepair.test',
            'phone' => '+8801744444444',
            'password' => 'password',
            'status' => 'active',
        ]);

        $cashier->syncRoles([$roles['cashier']]);

        return [
            'manager' => $manager,
            'technician' => $technician,
            'cashier' => $cashier,
        ];
    }

    /**
     * @return array<int, Supplier>
     */
    private function createSuppliers(Business $business): array
    {
        $rows = [
            ['name' => 'TechParts Bangladesh Ltd', 'contact_person' => 'Faruk Miah', 'phone' => '+8801811100001', 'city' => 'Dhaka'],
            ['name' => 'Global Mobile Accessories', 'contact_person' => 'Selina Rahman', 'phone' => '+8801811100002', 'city' => 'Dhaka'],
            ['name' => 'Apex Electronics Supply', 'contact_person' => 'Imran Kabir', 'phone' => '+8801811100003', 'city' => 'Chattogram'],
            ['name' => 'Reliable Components Co.', 'contact_person' => 'Nurul Amin', 'phone' => '+8801811100004', 'city' => 'Dhaka'],
        ];

        return array_map(
            fn (array $row): Supplier => Supplier::query()->create([
                'business_id' => $business->id,
                'name' => $row['name'],
                'contact_person' => $row['contact_person'],
                'email' => null,
                'phone' => $row['phone'],
                'alternate_phone' => null,
                'address_line_1' => 'Wholesale Electronics Market',
                'address_line_2' => null,
                'city' => $row['city'],
                'state' => null,
                'postal_code' => null,
                'country' => 'Bangladesh',
                'tax_number' => null,
                'notes' => null,
                'status' => Supplier::STATUS_ACTIVE,
            ]),
            $rows,
        );
    }

    /**
     * @return array<int, ExpenseCategory>
     */
    private function createExpenseCategories(Business $business): array
    {
        $names = ['Rent', 'Utilities', 'Office Supplies', 'Marketing', 'Miscellaneous'];

        return array_map(
            fn (string $name): ExpenseCategory => ExpenseCategory::query()->create([
                'business_id' => $business->id,
                'name' => $name,
                'status' => ExpenseCategory::STATUS_ACTIVE,
                'description' => null,
            ]),
            $names,
        );
    }

    /**
     * @return array<string, Service>
     */
    private function createServices(Business $business): array
    {
        $rows = [
            'screen' => ['name' => 'Screen Replacement', 'code' => 'SVC-SCR', 'price' => '1500.00', 'minutes' => 60],
            'battery' => ['name' => 'Battery Replacement', 'code' => 'SVC-BAT', 'price' => '800.00', 'minutes' => 30],
            'charging_port' => ['name' => 'Charging Port Repair', 'code' => 'SVC-CHG', 'price' => '600.00', 'minutes' => 45],
            'water_damage' => ['name' => 'Water Damage Treatment', 'code' => 'SVC-WTR', 'price' => '2000.00', 'minutes' => 120],
            'software' => ['name' => 'Software Troubleshooting', 'code' => 'SVC-SFT', 'price' => '400.00', 'minutes' => 30],
            'diagnostic' => ['name' => 'Diagnostic Check', 'code' => 'SVC-DIAG', 'price' => '200.00', 'minutes' => 20],
            'camera' => ['name' => 'Camera Module Repair', 'code' => 'SVC-CAM', 'price' => '1200.00', 'minutes' => 40],
            'speaker' => ['name' => 'Speaker / Mic Repair', 'code' => 'SVC-SPK', 'price' => '500.00', 'minutes' => 30],
        ];

        $services = [];

        foreach ($rows as $key => $row) {
            $services[$key] = Service::query()->create([
                'business_id' => $business->id,
                'name' => $row['name'],
                'code' => $row['code'],
                'description' => $row['name'] . ' service.',
                'default_price' => $row['price'],
                'estimated_duration_minutes' => $row['minutes'],
                'status' => 'active',
            ]);
        }

        return $services;
    }

    /**
     * @return array<string, InventoryItem>
     */
    private function createInventoryItems(Business $business): array
    {
        $rows = [
            'ip12_screen' => ['name' => 'iPhone 12 OLED Screen', 'sku' => 'SCR-IP12', 'category' => 'Screens', 'brand' => 'Apple', 'cost' => '6000.00', 'sell' => '9000.00', 'reorder' => '3.00'],
            'ip13_screen' => ['name' => 'iPhone 13 OLED Screen', 'sku' => 'SCR-IP13', 'category' => 'Screens', 'brand' => 'Apple', 'cost' => '7500.00', 'sell' => '11000.00', 'reorder' => '3.00'],
            's21_screen' => ['name' => 'Samsung Galaxy S21 AMOLED Screen', 'sku' => 'SCR-S21', 'category' => 'Screens', 'brand' => 'Samsung', 'cost' => '5500.00', 'sell' => '8500.00', 'reorder' => '3.00'],
            'ip12_battery' => ['name' => 'iPhone 12 Battery', 'sku' => 'BAT-IP12', 'category' => 'Batteries', 'brand' => 'Apple', 'cost' => '900.00', 'sell' => '1800.00', 'reorder' => '5.00'],
            's21_battery' => ['name' => 'Samsung S21 Battery', 'sku' => 'BAT-S21', 'category' => 'Batteries', 'brand' => 'Samsung', 'cost' => '800.00', 'sell' => '1600.00', 'reorder' => '5.00'],
            'charge_universal' => ['name' => 'Universal Charging Port Flex', 'sku' => 'CHG-UNI', 'category' => 'Charging Parts', 'brand' => 'Generic', 'cost' => '250.00', 'sell' => '600.00', 'reorder' => '10.00'],
            'charge_iphone' => ['name' => 'iPhone Lightning Charging Port', 'sku' => 'CHG-IP', 'category' => 'Charging Parts', 'brand' => 'Apple', 'cost' => '350.00', 'sell' => '750.00', 'reorder' => '8.00'],
            'camera_ip12' => ['name' => 'Rear Camera Module (iPhone 12)', 'sku' => 'CAM-IP12', 'category' => 'Camera Modules', 'brand' => 'Apple', 'cost' => '2200.00', 'sell' => '3500.00', 'reorder' => '3.00'],
            'camera_universal' => ['name' => 'Front Camera Module (Universal)', 'sku' => 'CAM-UNI', 'category' => 'Camera Modules', 'brand' => 'Generic', 'cost' => '800.00', 'sell' => '1500.00', 'reorder' => '5.00'],
            'speaker_universal' => ['name' => 'Loudspeaker Module', 'sku' => 'SPK-UNI', 'category' => 'Speakers', 'brand' => 'Generic', 'cost' => '300.00', 'sell' => '700.00', 'reorder' => '8.00'],
            'ram_8gb' => ['name' => 'Laptop RAM 8GB DDR4', 'sku' => 'RAM-8GB', 'category' => 'Laptop Parts', 'brand' => 'Kingston', 'cost' => '1800.00', 'sell' => '2800.00', 'reorder' => '4.00'],
            'ssd_256' => ['name' => 'Laptop SSD 256GB', 'sku' => 'SSD-256', 'category' => 'Laptop Parts', 'brand' => 'Samsung', 'cost' => '3200.00', 'sell' => '4800.00', 'reorder' => '4.00'],
            'tempered_glass' => ['name' => 'Tempered Glass Screen Protector', 'sku' => 'ACC-TG', 'category' => 'Accessories', 'brand' => 'Generic', 'cost' => '50.00', 'sell' => '150.00', 'reorder' => '20.00'],
            'phone_case' => ['name' => 'Universal Phone Case', 'sku' => 'ACC-CASE', 'category' => 'Accessories', 'brand' => 'Generic', 'cost' => '80.00', 'sell' => '250.00', 'reorder' => '15.00'],
        ];

        $items = [];
        $sequence = 1;

        foreach ($rows as $key => $row) {
            $items[$key] = InventoryItem::query()->create([
                'business_id' => $business->id,
                'name' => $row['name'],
                'sku' => $row['sku'],
                'barcode' => sprintf('PR%010d', $sequence++),
                'category' => $row['category'],
                'brand' => $row['brand'],
                'unit' => 'piece',
                'description' => $row['name'] . ' — genuine replacement part.',
                'cost_price' => $row['cost'],
                'selling_price' => $row['sell'],
                'quantity' => '0.00',
                'reorder_level' => $row['reorder'],
                'status' => 'active',
            ]);
        }

        return $items;
    }

    /**
     * @param array<int, Supplier> $suppliers
     * @param array<string, InventoryItem> $items
     */
    private function stockInventory(
        Business $business,
        User $owner,
        array $suppliers,
        array $items,
    ): void {
        // Purchase 1: fully received — stocks every item repair jobs will consume.
        $purchase1 = InventoryPurchase::query()->create([
            'business_id' => $business->id,
            'supplier_id' => $suppliers[0]->id,
            'created_by' => $owner->id,
            'purchase_number' => 'PO-DEMO-0001',
            'invoice_number' => 'SUP-INV-8841',
            'supplier_name' => $suppliers[0]->name,
            'supplier_contact_person' => $suppliers[0]->contact_person,
            'supplier_phone' => $suppliers[0]->phone,
            'supplier_email' => $suppliers[0]->email,
            'status' => InventoryPurchase::STATUS_ORDERED,
            'purchase_date' => now()->subDays(20)->toDateString(),
            'expected_delivery_date' => now()->subDays(15)->toDateString(),
            'subtotal' => '0.00',
            'discount' => '0.00',
            'tax' => '0.00',
            'shipping_cost' => '150.00',
            'total' => '0.00',
            'notes' => 'Restocking screens, batteries, charging parts, cameras, and speakers.',
        ]);

        $purchase1Items = [
            ['item' => 'ip12_screen', 'quantity' => '10.00'],
            ['item' => 'ip12_battery', 'quantity' => '20.00'],
            ['item' => 'charge_universal', 'quantity' => '15.00'],
            ['item' => 'camera_ip12', 'quantity' => '8.00'],
            ['item' => 'speaker_universal', 'quantity' => '12.00'],
        ];

        $receiveItems1 = [];

        foreach ($purchase1Items as $row) {
            $item = $items[$row['item']];

            $purchaseItem = $this->purchaseService->addItem(
                $business->id,
                $purchase1->id,
                [
                    'inventory_item_id' => $item->id,
                    'quantity' => $row['quantity'],
                    'unit_cost' => $item->cost_price,
                    'discount' => '0.00',
                    'notes' => null,
                ],
            );

            $receiveItems1[] = [
                'purchase_item_id' => $purchaseItem->id,
                'quantity' => $row['quantity'],
            ];
        }

        $this->receivingService->receive(
            $business->id,
            $purchase1->id,
            $owner->id,
            $receiveItems1,
            'Full shipment received and checked.',
        );

        // Purchase 2: partially received — leaves a "partially received" purchase in the list.
        $purchase2 = InventoryPurchase::query()->create([
            'business_id' => $business->id,
            'supplier_id' => $suppliers[1]->id,
            'created_by' => $owner->id,
            'purchase_number' => 'PO-DEMO-0002',
            'invoice_number' => 'SUP-INV-9053',
            'supplier_name' => $suppliers[1]->name,
            'supplier_contact_person' => $suppliers[1]->contact_person,
            'supplier_phone' => $suppliers[1]->phone,
            'supplier_email' => $suppliers[1]->email,
            'status' => InventoryPurchase::STATUS_ORDERED,
            'purchase_date' => now()->subDays(10)->toDateString(),
            'expected_delivery_date' => now()->addDays(2)->toDateString(),
            'subtotal' => '0.00',
            'discount' => '0.00',
            'tax' => '0.00',
            'shipping_cost' => '100.00',
            'total' => '0.00',
            'notes' => 'Samsung parts restock — battery shipment delayed by supplier.',
        ]);

        $screenPurchaseItem = $this->purchaseService->addItem(
            $business->id,
            $purchase2->id,
            [
                'inventory_item_id' => $items['s21_screen']->id,
                'quantity' => '8.00',
                'unit_cost' => $items['s21_screen']->cost_price,
                'discount' => '0.00',
                'notes' => null,
            ],
        );

        $this->purchaseService->addItem(
            $business->id,
            $purchase2->id,
            [
                'inventory_item_id' => $items['s21_battery']->id,
                'quantity' => '15.00',
                'unit_cost' => $items['s21_battery']->cost_price,
                'discount' => '0.00',
                'notes' => null,
            ],
        );

        // Only the screens arrived so far — the battery line stays unreceived.
        $this->receivingService->receive(
            $business->id,
            $purchase2->id,
            $owner->id,
            [
                [
                    'purchase_item_id' => $screenPurchaseItem->id,
                    'quantity' => '8.00',
                ],
            ],
            'Screens received; battery shipment still in transit.',
        );
    }

    /**
     * @return array<int, Customer>
     */
    private function createCustomers(Business $business): array
    {
        $rows = [
            ['name' => 'Mahin Chowdhury', 'phone' => '+8801611100001', 'email' => 'mahin.chowdhury@example.test'],
            ['name' => 'Farzana Yasmin', 'phone' => '+8801611100002', 'email' => 'farzana.yasmin@example.test'],
            ['name' => 'Tanvir Hasan', 'phone' => '+8801611100003', 'email' => 'tanvir.hasan@example.test'],
            ['name' => 'Sabrina Sultana', 'phone' => '+8801611100004', 'email' => 'sabrina.sultana@example.test'],
            ['name' => 'Arif Rahman', 'phone' => '+8801611100005', 'email' => 'arif.rahman@example.test'],
            ['name' => 'Nusrat Jahan', 'phone' => '+8801611100006', 'email' => 'nusrat.jahan@example.test'],
            ['name' => 'Shakil Ahmed', 'phone' => '+8801611100007', 'email' => 'shakil.ahmed@example.test'],
            ['name' => 'Ruma Akter', 'phone' => '+8801611100008', 'email' => 'ruma.akter@example.test'],
            ['name' => 'Zubair Khan', 'phone' => '+8801611100009', 'email' => 'zubair.khan@example.test'],
            ['name' => 'Lamia Haque', 'phone' => '+8801611100010', 'email' => 'lamia.haque@example.test'],
            ['name' => 'Habibur Rahman', 'phone' => '+8801611100011', 'email' => 'habibur.rahman@example.test'],
            ['name' => 'Taslima Begum', 'phone' => '+8801611100012', 'email' => 'taslima.begum@example.test'],
        ];

        return array_map(
            fn (array $row): Customer => Customer::query()->create([
                'business_id' => $business->id,
                'name' => $row['name'],
                'phone' => $row['phone'],
                'email' => $row['email'],
                'address' => 'Dhaka, Bangladesh',
                'notes' => null,
                'status' => 'active',
            ]),
            $rows,
        );
    }

    /**
     * @param array<int, Customer> $customers
     *
     * @return array<int, Device>
     */
    private function createDevices(Business $business, array $customers): array
    {
        $rows = [
            ['type' => 'Smartphone', 'brand' => 'Apple', 'model' => 'iPhone 12', 'color' => 'Black'],
            ['type' => 'Smartphone', 'brand' => 'Apple', 'model' => 'iPhone 12 Pro', 'color' => 'Graphite'],
            ['type' => 'Smartphone', 'brand' => 'Samsung', 'model' => 'Galaxy S21', 'color' => 'Phantom Grey'],
            ['type' => 'Smartphone', 'brand' => 'Apple', 'model' => 'iPhone 12', 'color' => 'Blue'],
            ['type' => 'Smartphone', 'brand' => 'Samsung', 'model' => 'Galaxy A52', 'color' => 'White'],
            ['type' => 'Smartphone', 'brand' => 'Apple', 'model' => 'iPhone 11', 'color' => 'Red'],
            ['type' => 'Laptop', 'brand' => 'Dell', 'model' => 'Inspiron 15', 'color' => 'Silver'],
            ['type' => 'Smartphone', 'brand' => 'Xiaomi', 'model' => 'Redmi Note 10', 'color' => 'Green'],
            ['type' => 'Tablet', 'brand' => 'Apple', 'model' => 'iPad 9th Gen', 'color' => 'Space Grey'],
            ['type' => 'Smartphone', 'brand' => 'Samsung', 'model' => 'Galaxy S21', 'color' => 'Violet'],
            ['type' => 'Laptop', 'brand' => 'HP', 'model' => 'Pavilion 14', 'color' => 'Black'],
            ['type' => 'Smartphone', 'brand' => 'Apple', 'model' => 'iPhone 13', 'color' => 'Midnight'],
            ['type' => 'Smartphone', 'brand' => 'Apple', 'model' => 'iPhone 12', 'color' => 'White'],
        ];

        $devices = [];

        foreach ($rows as $index => $row) {
            $customer = $customers[$index % count($customers)];
            $sequence = $index + 1;

            $devices[] = Device::query()->create([
                'business_id' => $business->id,
                'customer_id' => $customer->id,
                'device_type' => $row['type'],
                'brand' => $row['brand'],
                'model' => $row['model'],
                'serial_number' => sprintf('SN-DEMO-%04d', $sequence),
                'imei' => $row['type'] === 'Smartphone' ? sprintf('35012345%07d', $sequence) : null,
                'color' => $row['color'],
                'condition_notes' => null,
                'accessories' => null,
                'notes' => null,
                'status' => 'active',
            ]);
        }

        return $devices;
    }

    /**
     * @param array<int, Customer> $customers
     * @param array<int, Device> $devices
     * @param array<string, User> $staff
     *
     * @return array<string, RepairJob>
     */
    private function createRepairJobs(
        Business $business,
        array $customers,
        array $devices,
        array $staff,
    ): array {
        $technician = $staff['technician'];

        $make = function (
            int $customerIndex,
            int $deviceIndex,
            string $status,
            string $priority,
            string $issue,
            array $lifecycle = [],
            ?string $diagnosis = null,
        ) use ($business, $customers, $devices, $technician): RepairJob {
            static $sequence = 0;
            $sequence++;

            return RepairJob::query()->create([
                'business_id' => $business->id,
                'customer_id' => $customers[$customerIndex]->id,
                'device_id' => $devices[$deviceIndex]->id,
                'assigned_to' => $technician->id,
                'job_number' => sprintf('RJ-DEMO-%04d', $sequence),
                'status' => $status,
                'priority' => $priority,
                'reported_issue' => $issue,
                'diagnosis' => $diagnosis,
                'work_notes' => null,
                'completion_notes' => in_array($status, ['completed', 'delivered'], true)
                    ? 'Repair completed and tested.'
                    : null,
                'estimated_cost' => null,
                'final_cost' => null,
                'expected_completion_at' => now()->addDays(2),
                ...$lifecycle,
            ]);
        };

        return [
            // Full lifecycle: repaired, invoiced, paid in cash.
            'delivered_cash' => $make(
                0,
                0,
                'delivered',
                'normal',
                'Screen is cracked and touch is unresponsive in the corner.',
                [
                    'started_at' => now()->subDays(6),
                    'completed_at' => now()->subDays(5),
                    'delivered_at' => now(),
                ],
                'Digitizer and OLED panel damaged, requires full screen replacement.',
            ),

            // Full lifecycle: repaired, invoiced, paid by card.
            'delivered_card' => $make(
                1,
                1,
                'delivered',
                'normal',
                'Battery drains very quickly and phone shuts down at 20%.',
                [
                    'started_at' => now()->subDays(12),
                    'completed_at' => now()->subDays(11),
                    'delivered_at' => now()->subDays(10),
                ],
                'Battery health degraded below 70% capacity, replacement recommended.',
            ),

            // Completed, invoiced, partially paid by bank transfer.
            'completed_partial' => $make(
                2,
                2,
                'completed',
                'high',
                'Device does not charge unless the cable is held at an angle.',
                [
                    'started_at' => now()->subDays(6),
                    'completed_at' => now()->subDays(5),
                ],
                'Charging port flex cable worn out, replaced and tested.',
            ),

            // Completed, invoiced, issued but unpaid.
            'completed_unpaid' => $make(
                3,
                3,
                'completed',
                'normal',
                'Rear camera photos are blurry and app crashes when opening it.',
                [
                    'started_at' => now()->subDays(4),
                    'completed_at' => now()->subDays(3),
                ],
                'Rear camera module faulty, replaced with genuine part.',
            ),

            // Delivered, invoice issued then voided (billing error, corrected).
            'delivered_voided_invoice' => $make(
                4,
                4,
                'delivered',
                'urgent',
                'Phone was dropped in water and will not power on.',
                [
                    'started_at' => now()->subDays(16),
                    'completed_at' => now()->subDays(15),
                    'delivered_at' => now()->subDays(14),
                ],
                'Liquid damage cleaned and dried; device recovered fully.',
            ),

            // In progress: parts/services attached, invoice left as a draft.
            'in_progress_draft' => $make(
                5,
                5,
                'in_progress',
                'normal',
                'Speaker crackles at high volume and mic is muffled on calls.',
                ['started_at' => now()->subDay()],
                'Loudspeaker module confirmed faulty; replacement in progress.',
            ),

            // Simple statuses with no invoice yet, to round out every list state.
            'pending' => $make(
                6,
                6,
                'pending',
                'low',
                'Laptop is running very slowly and fans are always at full speed.',
            ),
            'diagnosing' => $make(
                7,
                7,
                'diagnosing',
                'normal',
                'Touchscreen is unresponsive in the top half of the display.',
            ),
            'waiting_for_approval' => $make(
                8,
                8,
                'waiting_for_approval',
                'normal',
                'Tablet screen is shattered, customer wants a repair quote first.',
                [],
                'Full digitizer replacement required; quote sent to customer.',
            ),
            'approved' => $make(
                9,
                9,
                'approved',
                'high',
                'Charging port is loose and cable falls out during use.',
                [],
                'Charging port replacement approved by customer.',
            ),
            'waiting_for_parts' => $make(
                10,
                10,
                'waiting_for_parts',
                'normal',
                'Laptop SSD is failing; frequent blue screens and boot failures.',
                [],
                'SSD confirmed failing via diagnostics; replacement SSD on order.',
            ),
            'cancelled' => $make(
                11,
                11,
                'cancelled',
                'low',
                'Minor scratch on the back glass, customer wanted a cosmetic fix.',
                [],
                'Customer decided the cost was not worth a cosmetic-only repair.',
            ),
        ];
    }

    /**
     * @param array<string, RepairJob> $repairJobs
     * @param array<string, Service> $services
     * @param array<string, InventoryItem> $items
     * @param array<string, User> $staff
     */
    private function seedPartsAndServices(
        Business $business,
        array $repairJobs,
        array $services,
        array $items,
        array $staff,
    ): void {
        $technicianId = $staff['technician']->id;

        $addService = function (RepairJob $job, Service $service, int $quantity = 1) use ($business): RepairJobServiceLine {
            return RepairJobServiceLine::query()->create([
                'business_id' => $business->id,
                'repair_job_id' => $job->id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'service_code' => $service->code,
                'description' => $service->description,
                'quantity' => $quantity,
                'unit_price' => $service->default_price,
                'discount_amount' => '0.00',
                'notes' => null,
            ]);
        };

        $addService($repairJobs['delivered_cash'], $services['screen']);
        $this->repairJobPartService->addPart(
            $business->id,
            $repairJobs['delivered_cash']->id,
            $technicianId,
            ['inventory_item_id' => $items['ip12_screen']->id, 'quantity' => '1.00', 'discount' => '0.00'],
        );

        $addService($repairJobs['delivered_card'], $services['battery']);
        $this->repairJobPartService->addPart(
            $business->id,
            $repairJobs['delivered_card']->id,
            $technicianId,
            ['inventory_item_id' => $items['ip12_battery']->id, 'quantity' => '1.00', 'discount' => '0.00'],
        );

        $addService($repairJobs['completed_partial'], $services['charging_port']);
        $addService($repairJobs['completed_partial'], $services['diagnostic']);
        $this->repairJobPartService->addPart(
            $business->id,
            $repairJobs['completed_partial']->id,
            $technicianId,
            ['inventory_item_id' => $items['charge_universal']->id, 'quantity' => '1.00', 'discount' => '0.00'],
        );

        $addService($repairJobs['completed_unpaid'], $services['camera']);
        $this->repairJobPartService->addPart(
            $business->id,
            $repairJobs['completed_unpaid']->id,
            $technicianId,
            ['inventory_item_id' => $items['camera_ip12']->id, 'quantity' => '1.00', 'discount' => '0.00'],
        );

        $addService($repairJobs['delivered_voided_invoice'], $services['water_damage']);

        $addService($repairJobs['in_progress_draft'], $services['speaker']);
        $this->repairJobPartService->addPart(
            $business->id,
            $repairJobs['in_progress_draft']->id,
            $technicianId,
            ['inventory_item_id' => $items['speaker_universal']->id, 'quantity' => '1.00', 'discount' => '0.00'],
        );
    }

    /**
     * @param array<string, User> $staff
     */
    private function runHistoricalCashSession(
        Business $business,
        User $owner,
        array $staff,
    ): void {
        $cashier = $staff['cashier'];

        $session = $this->cashRegisterService->openSession(
            $business->id,
            $owner->id,
            [
                'opening_balance' => '5000.00',
                'opened_at' => now()->subDays(2)->setTime(9, 0),
                'opening_notes' => 'Opening float for the day.',
            ],
        );

        $this->cashRegisterService->createManualTransaction(
            $business->id,
            $session->id,
            $cashier->id,
            [
                'direction' => 'cash_in',
                'amount' => '1000.00',
                'occurred_at' => now()->subDays(2)->setTime(10, 30),
                'description' => 'Change fund top-up from safe.',
            ],
        );

        $this->cashRegisterService->createManualTransaction(
            $business->id,
            $session->id,
            $cashier->id,
            [
                'direction' => 'cash_out',
                'amount' => '350.00',
                'occurred_at' => now()->subDays(2)->setTime(15, 0),
                'description' => 'Cash paid for courier delivery.',
            ],
        );

        $this->cashRegisterService->closeSession(
            $business->id,
            $session->id,
            $owner->id,
            [
                'actual_closing_balance' => '5600.00',
                'closed_at' => now()->subDays(2)->setTime(19, 0),
                'closing_notes' => 'Counted and reconciled at close of business.',
            ],
        );
    }

    /**
     * @param array<string, User> $staff
     */
    private function openTodaysCashSession(Business $business, array $staff): \App\Models\CashRegisterSession
    {
        return $this->cashRegisterService->openSession(
            $business->id,
            $staff['cashier']->id,
            [
                'opening_balance' => '5600.00',
                'opened_at' => now()->subHours(4),
                'opening_notes' => 'Opening float carried over from yesterday.',
            ],
        );
    }

    /**
     * @param array<string, User> $staff
     * @param array<string, RepairJob> $repairJobs
     */
    private function createInvoices(
        Business $business,
        array $staff,
        array $repairJobs,
        \App\Models\CashRegisterSession $session,
    ): void {
        $cashier = $staff['cashier'];
        $currency = $business->currency->value;

        // 1. Delivered + fully paid in cash (linked to today's open register session).
        $invoiceA = $this->createDraftInvoice(
            $business,
            $cashier,
            $repairJobs['delivered_cash'],
            now(),
            $currency,
        );

        $this->addRepairJobLineItems($business, $invoiceA, $repairJobs['delivered_cash']);
        $this->issueInvoice($invoiceA);

        $paymentA = $this->invoicePaymentService->recordPayment(
            $business->id,
            $invoiceA->id,
            $cashier->id,
            [
                'payment_method' => 'cash',
                'amount' => $invoiceA->fresh()->total,
                'paid_at' => now(),
                'notes' => 'Paid in full at pickup.',
            ],
        );

        $this->cashRegisterService->recordInvoicePayment($paymentA, $cashier);

        // 2. Delivered + fully paid by card.
        $invoiceB = $this->createDraftInvoice(
            $business,
            $cashier,
            $repairJobs['delivered_card'],
            now()->subDays(10),
            $currency,
        );

        $this->addRepairJobLineItems($business, $invoiceB, $repairJobs['delivered_card']);
        $this->issueInvoice($invoiceB);

        $this->invoicePaymentService->recordPayment(
            $business->id,
            $invoiceB->id,
            $cashier->id,
            [
                'payment_method' => 'card',
                'amount' => $invoiceB->fresh()->total,
                'transaction_reference' => 'CARD-AUTH-7743',
                'paid_at' => now()->subDays(10),
                'notes' => null,
            ],
        );

        // 3. Completed + partially paid by bank transfer.
        $invoiceC = $this->createDraftInvoice(
            $business,
            $cashier,
            $repairJobs['completed_partial'],
            now()->subDays(5),
            $currency,
        );

        $this->addRepairJobLineItems($business, $invoiceC, $repairJobs['completed_partial']);
        $this->issueInvoice($invoiceC);

        $invoiceCTotal = (float) $invoiceC->fresh()->total;

        $this->invoicePaymentService->recordPayment(
            $business->id,
            $invoiceC->id,
            $cashier->id,
            [
                'payment_method' => 'bank_transfer',
                'amount' => number_format($invoiceCTotal / 2, 2, '.', ''),
                'transaction_reference' => 'BANK-TXN-2291',
                'paid_at' => now()->subDays(5),
                'notes' => 'Partial payment; balance due on delivery.',
            ],
        );

        // 4. Completed + invoiced but unpaid.
        $invoiceD = $this->createDraftInvoice(
            $business,
            $cashier,
            $repairJobs['completed_unpaid'],
            now()->subDays(3),
            $currency,
        );

        $this->addRepairJobLineItems($business, $invoiceD, $repairJobs['completed_unpaid']);
        $this->issueInvoice($invoiceD);

        // 5. Delivered, but the invoice was issued in error and then voided.
        $invoiceE = $this->createDraftInvoice(
            $business,
            $cashier,
            $repairJobs['delivered_voided_invoice'],
            now()->subDays(15),
            $currency,
        );

        $this->addRepairJobLineItems($business, $invoiceE, $repairJobs['delivered_voided_invoice']);
        $this->issueInvoice($invoiceE);
        $this->voidInvoice($invoiceE);

        // 6. In progress: items added, invoice deliberately left as a draft.
        $invoiceF = $this->createDraftInvoice(
            $business,
            $cashier,
            $repairJobs['in_progress_draft'],
            now(),
            $currency,
        );

        $this->addRepairJobLineItems($business, $invoiceF, $repairJobs['in_progress_draft']);
    }

    private function createDraftInvoice(
        Business $business,
        User $creator,
        RepairJob $repairJob,
        \Illuminate\Support\Carbon $invoiceDate,
        string $currency,
    ): Invoice {
        static $sequence = 0;
        $sequence++;

        $repairJob->loadMissing('customer');

        return Invoice::query()->create([
            'business_id' => $business->id,
            'repair_job_id' => $repairJob->id,
            'customer_id' => $repairJob->customer_id,
            'created_by' => $creator->id,
            'invoice_number' => sprintf('INV-DEMO-%04d', $sequence),
            'status' => Invoice::STATUS_DRAFT,
            'currency' => $currency,
            'customer_name' => $repairJob->customer->name,
            'customer_phone' => $repairJob->customer->phone,
            'customer_email' => $repairJob->customer->email,
            'customer_address' => $repairJob->customer->address,
            'invoice_date' => $invoiceDate->toDateString(),
            'due_date' => $invoiceDate->copy()->addDays(7)->toDateString(),
            'notes' => null,
            'terms' => 'Payment due within 7 days. Parts carry a 30-day warranty.',
        ]);
    }

    private function addRepairJobLineItems(
        Business $business,
        Invoice $invoice,
        RepairJob $repairJob,
    ): void {
        $repairServices = RepairJobServiceLine::query()
            ->where('business_id', $business->id)
            ->where('repair_job_id', $repairJob->id)
            ->get();

        foreach ($repairServices as $repairService) {
            $this->invoiceService->addItem(
                $business->id,
                $invoice->id,
                [
                    'repair_job_service_id' => $repairService->id,
                    'type' => 'service',
                    'name' => $repairService->service_name,
                    'description' => $repairService->description,
                    'sku' => $repairService->service_code,
                    'unit' => 'service',
                    'quantity' => $repairService->quantity,
                    'unit_price' => $repairService->unit_price,
                    'discount' => $repairService->discount_amount,
                    'tax' => '0.00',
                ],
            );
        }

        $repairParts = \App\Models\RepairJobPart::query()
            ->where('business_id', $business->id)
            ->where('repair_job_id', $repairJob->id)
            ->get();

        foreach ($repairParts as $repairPart) {
            $this->invoiceService->addItem(
                $business->id,
                $invoice->id,
                [
                    'repair_job_part_id' => $repairPart->id,
                    'type' => 'part',
                    'name' => $repairPart->part_name,
                    'description' => $repairPart->part_description,
                    'sku' => $repairPart->part_sku,
                    'unit' => $repairPart->part_unit,
                    'quantity' => $repairPart->quantity,
                    'unit_price' => $repairPart->selling_price,
                    'discount' => $repairPart->discount,
                    'tax' => '0.00',
                ],
            );
        }
    }

    private function issueInvoice(Invoice $invoice): void
    {
        $invoice->refresh();

        $invoice->update([
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
            'paid_at' => null,
            'voided_at' => null,
            'paid_amount' => '0.00',
            'balance_due' => $invoice->total,
        ]);
    }

    private function voidInvoice(Invoice $invoice): void
    {
        $invoice->update([
            'status' => Invoice::STATUS_VOID,
            'voided_at' => now(),
            'paid_at' => null,
            'paid_amount' => '0.00',
            'balance_due' => '0.00',
        ]);
    }

    /**
     * @param array<string, User> $staff
     * @param array<int, ExpenseCategory> $expenseCategories
     * @param array<int, Supplier> $suppliers
     */
    private function createExpenses(
        Business $business,
        array $staff,
        array $expenseCategories,
        array $suppliers,
        \App\Models\CashRegisterSession $session,
    ): void {
        $manager = $staff['manager'];

        [$rent, $utilities, $officeSupplies, $marketing, $misc] = $expenseCategories;

        $rows = [
            ['category' => $rent, 'amount' => '25000.00', 'method' => 'bank_transfer', 'date' => now()->subDays(25), 'desc' => 'Monthly workshop rent.'],
            ['category' => $utilities, 'amount' => '3200.00', 'method' => 'cash', 'date' => now()->subDays(18), 'desc' => 'Electricity bill.'],
            ['category' => $officeSupplies, 'amount' => '1500.00', 'method' => 'card', 'date' => now()->subDays(14), 'desc' => 'Stationery and invoice paper.', 'supplier' => $suppliers[2]],
            ['category' => $marketing, 'amount' => '4000.00', 'method' => 'bank_transfer', 'date' => now()->subDays(9), 'desc' => 'Local Facebook ad campaign.'],
            ['category' => $misc, 'amount' => '600.00', 'method' => 'cash', 'date' => now()->subDays(6), 'desc' => 'Cleaning supplies for the workshop.'],
            ['category' => $utilities, 'amount' => '900.00', 'method' => 'cash', 'date' => now(), 'desc' => 'Fuel for parts pickup and delivery.'],
            ['category' => $officeSupplies, 'amount' => '2200.00', 'method' => 'card', 'date' => now()->subDays(2), 'desc' => 'Replacement tool kit for the bench.', 'supplier' => $suppliers[3]],
        ];

        foreach ($rows as $row) {
            $expense = $this->expenseService->createExpense(
                $business->id,
                $manager->id,
                [
                    'expense_category_id' => $row['category']->id,
                    'supplier_id' => $row['supplier']->id ?? null,
                    'amount' => $row['amount'],
                    'expense_date' => $row['date']->toDateString(),
                    'payment_method' => $row['method'],
                    'description' => $row['desc'],
                ],
            );

            if ($row['method'] === 'cash') {
                $this->cashRegisterService->recordExpensePayment($expense, $manager);
            }
        }

        // One voided expense, to show the void flow in the demo.
        $voidedExpense = $this->expenseService->createExpense(
            $business->id,
            $manager->id,
            [
                'expense_category_id' => $misc->id,
                'supplier_id' => null,
                'amount' => '750.00',
                'expense_date' => now()->subDays(8)->toDateString(),
                'payment_method' => 'card',
                'description' => 'Duplicate charge for courier service — voided after refund.',
            ],
        );

        $this->expenseService->voidExpense(
            $business->id,
            $voidedExpense->id,
            $manager->id,
            'Charged twice by mistake; corrected after review.',
        );

        // Leave today's session open so the demo owner can close it themselves.
        unset($session);
    }
}
