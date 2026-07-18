# Repair Shop SaaS — Developer Guide and AI Handoff

**Document purpose:** Technical source of truth for developers and AI assistants working on this project.

**Project state represented:** Completed first-version application plus the post-audit corrections agreed on July 18, 2026.

**Primary audience:** Laravel developers, Vue/Inertia developers, maintainers, reviewers, and ChatGPT/AI coding assistants.

---

## 1. How to Use This Document

This document is intentionally self-contained. A developer or AI assistant should be able to read it and understand:

- what the application does;
- which modules are implemented;
- how authentication, tenancy, permissions, and subscriptions work;
- the important database entities and relationships;
- the expected backend and frontend coding conventions;
- the main business workflows;
- how to install, run, deploy, audit, and extend the project;
- which old assumptions must not be used.

When this guide conflicts with the original Laravel `README.md` or the old planning file `repair-shop-saas-README.md`, **this guide and the current application code are authoritative**. The old planning document contains modules and architectural ideas that were never implemented.

### 1.1 Important repository-state note

The uploaded `full_project.zip` was created before several final audit corrections were discussed. Therefore, when onboarding from that ZIP, verify the **Post-Audit Correction Checklist** in section 22. This guide describes the intended corrected state, not every stale line that may still exist in the uploaded snapshot.

### 1.2 Rules for AI assistants

When using this file as context for ChatGPT, Claude, Copilot, Cursor, or another coding assistant, apply these rules:

1. Use English only.
2. Work one small logical step at a time when requested.
3. Do not repeat completed work.
4. Do not ask again for files or facts already supplied.
5. Every business-owned query must be scoped by `business_id`.
6. Owners bypass business permissions; staff require Spatie permissions.
7. Always set the Spatie permission team ID to the authenticated user's `business_id` before permission checks.
8. Use inline validation in controllers; do not introduce Form Request classes.
9. Use production-quality Laravel, Vue 3, TypeScript, and Inertia code.
10. Follow PSR-4 namespaces and compact PSR-12 formatting.
11. Business Inertia pages use `BusinessLayout` and `defineOptions({ layout: BusinessLayout })`.
12. Do not add tests or factories unless the project owner explicitly asks.
13. Do not add a tenancy package or separate tenant databases.
14. Do not remove or rename existing fields based only on an older migration; inspect the current model, controller, service, and latest migration together.
15. For stock, payment, invoice, expense, purchase, or cash-register state changes, preserve transactions and row locks.
16. When a change is significant, provide the complete updated file.
17. Do not browse the web unless external/current information is genuinely required.

---

## 2. Product Overview

Repair Shop SaaS is a multi-tenant repair business management application. It supports two authenticated application areas:

- **Platform Admin Console** — manages businesses, owners, permissions, plans, and subscriptions.
- **Business Console** — manages day-to-day repair-shop operations.

The first-version business workflow covers:

- business roles and staff;
- customers and their devices;
- service catalog;
- repair jobs;
- repair services and inventory parts;
- inventory items and movement history;
- suppliers and inventory purchases;
- purchase receiving and cancellation;
- invoices, invoice items, issuance, payments, and voiding;
- expense categories and expenses;
- cash-register sessions and transactions;
- dashboard metrics and reports;
- business profile/settings;
- SaaS subscription limits and feature enforcement.

This is a **single Laravel application using a single database**. Tenant separation is implemented through `business_id`, scoped queries, middleware, permissions, and validation.

---

## 3. Current Module Status

### 3.1 Admin Console modules

Implemented:

- Admin authentication
- Admin dashboard
- Businesses CRUD
- Business owners CRUD
- Permission CRUD
- Subscription plan CRUD
- Business subscription CRUD

### 3.2 Business Console modules

Implemented:

- Business authentication
- Dashboard
- Business roles CRUD
- Staff CRUD
- Customers CRUD
- Devices CRUD
- Services CRUD
- Repair jobs CRUD
- Repair-job services
- Inventory items CRUD
- Inventory movements/manual stock adjustments
- Repair-job parts with automatic stock deduction/return
- Suppliers CRUD
- Inventory purchases CRUD
- Purchase items
- Purchase receiving with automatic inventory updates
- Purchase cancellation
- Invoices CRUD
- Invoice items
- Invoice issuance
- Invoice payments and payment voiding
- Invoice voiding
- Expense categories CRUD
- Expenses with receipt support
- Expense voiding
- Cash-register session opening/closing
- Manual cash-register transactions and transaction voiding
- Cash payment integration with invoices
- Cash expense integration with cash register
- Reports
- Business settings
- Subscription active-access enforcement
- Subscription feature gates
- Subscription limits for staff, monthly repair jobs, and inventory items

### 3.3 Not implemented in the current version

Do not assume these exist merely because they appeared in an old planning document or are subscription feature flags:

- Branch management
- Public repair tracking
- Customer accounts/login
- Estimates/quotations as a separate module
- Warranty records/workflows
- SMS delivery
- API endpoints for third parties
- Automated subscription billing/payment gateway
- Automated subscription renewal
- Automatic subscription-expiry scheduler
- Audit-log module
- Support-ticket module
- General notification center
- Data-export UI
- Custom-branding workflow beyond basic business logo/settings

`max_branches` and feature flags such as `warranties`, `sms_notifications`, `custom_branding`, `data_export`, `api_access`, and `priority_support` exist as subscription-plan metadata but are not full operational modules yet.

---

## 4. Technology Stack

### 4.1 Backend

- PHP `^8.3`
- Laravel `^13.0`
- Inertia Laravel `^3.1`
- Spatie Laravel Permission `^8.3`
- Laravel Tinker `^3.0`
- Session-based authentication
- Eloquent ORM
- Database-backed queue, cache, and sessions by default

### 4.2 Frontend

- Vue `^3.5.39`
- TypeScript `5.7.3`
- Inertia Vue `^3.6.1`
- Vite `^7.0.7`
- Tailwind CSS `^4.3.2`
- Vue TypeScript compiler `2.2.0`
- ApexCharts / Vue ApexCharts
- FullCalendar
- Flatpickr
- Swiper
- Dropzone
- JSVectorMap

### 4.3 Development tooling

- Composer
- NPM
- Laravel Pint
- PHPUnit
- Laravel Pail
- Concurrently

### 4.4 TypeScript configuration

- Strict mode is enabled.
- Target is ES2022.
- Module resolution uses `Bundler`.
- Alias `@/*` maps to `resources/js/*`.
- TypeScript is no-emit; Vite performs the build.

---

## 5. High-Level Architecture

```text
Browser
  └── Inertia.js + Vue 3 + TypeScript
        └── Laravel web routes
              ├── /admin/*    -> admin guard and Admin controllers
              └── /business/* -> web guard, business middleware, Business controllers
                    └── Services for transactional domain operations
                          └── Eloquent models
                                └── Single relational database
```

### 5.1 Application style

- Server-driven Inertia application, not a separate REST SPA.
- Controllers validate requests, authorize users, load tenant-scoped data, and return Inertia responses or redirects.
- Services handle complex transactional operations such as stock changes, totals, payments, expenses, and cash-register synchronization.
- Models contain relationships, casts, scopes, constants, and computed properties.
- Vue pages consume server-provided props and submit through Inertia.

### 5.2 Tenant model

There is no tenancy package. Most business-domain tables contain `business_id`.

Tenant isolation depends on all of the following:

- authenticated `User.business_id`;
- business-access middleware;
- `where('business_id', $user->business_id)` on every tenant query;
- tenant-scoped `Rule::exists()` and `Rule::unique()` validation;
- Spatie team ID set to the business ID;
- nested-resource queries checking both parent ID and `business_id`;
- transactional services receiving `businessId` explicitly.

Never query a business-owned record by primary key alone.

---

## 6. Project Directory Map

```text
app/
├── Enums/
│   └── BusinessCurrency.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   └── Business/
│   └── Middleware/
├── Models/
├── Providers/
└── Services/

bootstrap/
└── app.php

config/
├── auth.php
├── permission.php
├── database.php
├── filesystems.php
├── queue.php
├── session.php
└── ...

database/
├── migrations/
└── seeders/

resources/
├── css/app.css
├── js/
│   ├── Layouts/
│   ├── Pages/
│   │   ├── Admin/
│   │   └── Business/
│   ├── components/
│   ├── composables/
│   ├── icons/
│   ├── types/
│   └── app.ts
└── views/app.blade.php

routes/
├── admin.php
├── business.php
├── console.php
└── web.php
```

---

## 7. Authentication Areas and Guards

### 7.1 Admin authentication

- Guard: `admin`
- Provider: `admins`
- Model: `App\Models\Admin`
- URL prefix: `/admin`
- Route-name prefix: `admin.`
- Login: `/admin/login`
- Dashboard: `/admin/dashboard`

Admin login only succeeds when the admin record has `status = true`.

### 7.2 Business authentication

- Guard: `web`
- Provider: `users`
- Model: `App\Models\User`
- URL prefix: `/business`
- Route-name prefix: `business.`
- Login: `/business/login`
- Dashboard: `/business/dashboard`

User types:

```text
owner
staff
```

User statuses:

```text
active
inactive
suspended
```

A valid business-console user must:

- authenticate through `web`;
- have active user status;
- have a non-null `business_id`;
- belong to an existing business;
- belong to a business with `status = active`.

### 7.3 Correct subscription-login behavior

An expired or unsubscribed business must still be able to log in and reach:

- Dashboard
- Business Settings
- Logout

Operational routes are blocked by `business.subscription.active`.

Therefore, **neither `BusinessAuthController::store()` nor `EnsureBusinessAccess` should reject login/access solely because there is no active subscription**. Any old active-subscription query in those two locations is stale and must be removed.

---

## 8. Middleware

Middleware aliases are registered in `bootstrap/app.php`.

```php
'business.access' => EnsureBusinessAccess::class,
'business.permission.team' => SetBusinessPermissionTeam::class,
'business.subscription.active' => EnsureActiveBusinessSubscription::class,
'business.subscription.feature' => EnsureBusinessSubscriptionFeature::class,
```

### 8.1 `EnsureBusinessAccess`

Responsibilities:

- confirm an authenticated `web` user;
- confirm active user status;
- load and confirm assigned business;
- confirm active business status;
- log out and redirect invalid users.

It must **not** enforce subscriptions.

When logging out an invalid business user, use secure session handling:

```php
Auth::guard('web')->logout();
app(PermissionRegistrar::class)->setPermissionsTeamId(null);
$request->session()->invalidate();
$request->session()->regenerateToken();
```

### 8.2 `SetBusinessPermissionTeam`

Sets Spatie's team ID to the authenticated user's `business_id` before permission checks.

### 8.3 `EnsureActiveBusinessSubscription`

Uses `BusinessSubscriptionService::activeSubscription()` and returns HTTP 403 when the business has no effective active subscription.

### 8.4 `EnsureBusinessSubscriptionFeature`

Accepts a feature key as a middleware parameter, for example:

```php
business.subscription.feature:inventory
```

It calls `BusinessSubscriptionService::ensureFeatureEnabled()` and returns HTTP 403 when the feature is disabled.

### 8.5 `HandleInertiaRequests`

Shares:

```text
flash.success
flash.error
flash.warning
flash.info

auth.user
auth.business
auth.is_owner
auth.permissions
```

For business routes, it sets the permission team ID before loading permissions.

---

## 9. Authorization and Permissions

The project uses Spatie Laravel Permission with teams enabled.

### 9.1 Authorization rule

Controller pattern:

```php
private function ensureCan(User $user, string $permission): void
{
    abort_unless(
        $user->isOwner() || $user->can($permission),
        403,
    );
}
```

- Owners bypass staff permissions.
- Staff must have the requested permission for the current business team.
- Roles use guard `web` and are scoped with `business_id`.

### 9.2 Seeded permission names

```text
dashboard.view

roles.view
roles.create
roles.update
roles.delete

staff.view
staff.create
staff.update
staff.delete

customers.view
customers.create
customers.update
customers.delete

devices.view
devices.create
devices.update
devices.delete

services.view
services.create
services.update
services.delete

repair_jobs.view
repair_jobs.create
repair_jobs.update
repair_jobs.delete
repair_jobs.assign
repair_jobs.update_status

inventory.view
inventory.create
inventory.update
inventory.delete
inventory.adjust

suppliers.view
suppliers.create
suppliers.update
suppliers.delete

purchases.view
purchases.create
purchases.update
purchases.delete

payments.view
payments.create
payments.refund

invoices.view
invoices.create
invoices.update
invoices.delete
invoices.print

expenses.view
expenses.create
expenses.update
expenses.delete

cash_register.view
cash_register.open
cash_register.close
cash_register.create_transaction
cash_register.void_transaction

reports.view
reports.export

business_settings.view
business_settings.update

subscription.view
```

### 9.3 Important permission standards

- Inventory purchase controllers use `purchases.*`, not `inventory.*`.
- Inventory purchase sidebar visibility uses `purchases.view`.
- Repair-job part create/update/delete uses `repair_jobs.update`, not `repairs.update`.
- Expense categories intentionally share the `expenses.*` permission group.
- Invoice item, issue, payment, and void actions currently use `invoices.update`.

After changing permissions, run:

```bash
php artisan db:seed --class=PermissionSeeder
php artisan permission:cache-reset
```

If the second command is unavailable, use:

```bash
php artisan optimize:clear
```

---

## 10. Subscription System

### 10.1 Subscription plans

`SubscriptionPlan` defines the reusable plan template:

- name and slug;
- description and price;
- validity days;
- maximum branches;
- maximum staff;
- maximum monthly repairs;
- maximum inventory items;
- feature map;
- active/inactive status;
- sort order.

### 10.2 Business subscription snapshots

`BusinessSubscription` stores a snapshot of plan information at assignment time:

- `subscription_plan_id` may later become null;
- `plan_name`, price, validity, limits, and features remain preserved;
- start/end dates define effective access;
- statuses are `pending`, `active`, `expired`, and `cancelled`.

This snapshot design preserves historical subscription terms even if a plan is edited or deleted.

### 10.3 Effective active subscription

A subscription is effectively active when:

```text
status = active
AND (starts_at is null OR starts_at <= now)
AND (ends_at is null OR ends_at >= now)
```

`BusinessSubscriptionService` is the central source for this logic.

Public methods:

```text
activeSubscription()
requireActiveSubscription()
ensureStaffCapacity()
ensureMonthlyRepairCapacity()
ensureInventoryItemCapacity()
ensureFeatureEnabled()
featureIsEnabled()
```

### 10.4 Limits

The following creation flows enforce subscription capacity:

- Staff creation → `max_staff`
- Repair-job creation → `max_monthly_repairs`
- Inventory-item creation → `max_inventory_items`

A null limit means unlimited.

Limit checks belong inside the same transaction as record creation to reduce race conditions.

### 10.5 Feature keys

```text
inventory
suppliers
purchases
warranties
advanced_reports
sms_notifications
custom_branding
data_export
api_access
priority_support
```

Currently routed feature gates:

- `inventory` → inventory CRUD, movement pages/adjustments, and repair-job parts
- `suppliers` → supplier CRUD
- `purchases` → inventory purchases, items, receiving, and cancellation
- `advanced_reports` → reports page

### 10.6 Subscription route behavior

Without an active subscription, a business can access only:

- `/business/dashboard`
- `/business/settings`
- `/business/logout`

All operational modules are inside the `business.subscription.active` route group.

---

## 11. Route Architecture

### 11.1 Root web route

`routes/web.php` renders the generic Welcome page at `/`.

### 11.2 Admin routes

Guest routes:

```text
GET  /admin/login
POST /admin/login
```

Authenticated admin resource areas:

```text
/admin/dashboard
/admin/businesses
/admin/business-owners
/admin/permissions
/admin/subscription-plans
/admin/business-subscriptions
/admin/logout
```

### 11.3 Business outer middleware

All authenticated business routes use:

```php
'auth:web',
'business.access',
'business.permission.team',
```

Dashboard is outside active-subscription enforcement.

Operational modules are nested under:

```php
business.subscription.active
```

Settings and logout remain outside the active-subscription group.

### 11.4 Business route groups

Core resources:

```text
roles
staff
customers
devices
services
repair-jobs
inventory
suppliers
inventory-purchases
invoices
expense-categories
expenses
```

Nested/custom actions:

```text
repair-jobs/{repairJob}/services
repair-jobs/{repairJob}/parts
inventory/{inventoryItem}/adjust
inventory/{inventoryItem}/movements
inventory-purchases/{inventoryPurchase}/items
inventory-purchases/{inventoryPurchase}/receive
inventory-purchases/{inventoryPurchase}/cancel
invoices/{invoice}/items
invoices/{invoice}/issue
invoices/{invoice}/payments
invoices/{invoice}/payments/{invoicePayment}/void
invoices/{invoice}/void
expenses/{expense}/void
cash-register/*
reports
settings
logout
```

### 11.5 Route/controller consistency

Expected invoice payment void route:

```php
Route::post(
    'invoices/{invoice}/payments/{invoicePayment}/void',
    [InvoicePaymentController::class, 'destroy'],
)->name('invoices.payments.void');
```

The invoice resource excludes `show`, so post-action redirects should use `business.invoices.edit`, not `business.invoices.show`.

---

## 12. Core Business Workflows

## 12.1 Platform onboarding workflow

Recommended order:

1. Admin creates or confirms permission definitions.
2. Admin creates a business.
3. Admin creates/assigns the business owner.
4. Admin creates a subscription plan.
5. Admin assigns an active subscription to the business.
6. Owner logs into the Business Console.
7. Owner creates business roles.
8. Owner adds staff and assigns roles.
9. Owner configures business settings.

## 12.2 Repair workflow

```text
Customer
  └── Device
        └── Repair Job
              ├── Repair Job Services
              ├── Repair Job Parts -> inventory deduction/return
              └── Invoice
                    ├── Invoice Items
                    ├── Issue
                    ├── Payments
                    └── Void operations
```

Repair-job statuses:

```text
pending
diagnosing
waiting_for_approval
approved
in_progress
waiting_for_parts
completed
delivered
cancelled
```

Priorities:

```text
low
normal
high
urgent
```

Lifecycle timestamps are filled according to status:

- in-progress and later states set `started_at`;
- completed/delivered set `completed_at`;
- delivered sets `delivered_at`.

## 12.3 Repair service workflow

Repair-job services copy service details into snapshot fields, including service name/code, description, quantity, unit price, and discount. This preserves job history if the service catalog changes later.

## 12.4 Repair-part workflow

Adding a repair part:

1. Lock the repair job.
2. Lock the tenant inventory item.
3. Validate requested stock.
4. Create a `repair_job_parts` snapshot.
5. Deduct inventory quantity.
6. Create `inventory_movements` using `movement_type = repair_usage`.

Updating part quantity adjusts inventory by the difference.

Removing a part returns stock and creates `movement_type = repair_return`.

Critical field name:

```php
'movement_type' => $type
```

Never use a non-existent `type` field for inventory movements.

## 12.5 Inventory item workflow

Creating an inventory item may include opening quantity. When opening quantity is greater than zero:

- create the item;
- create an `opening_stock` movement;
- preserve quantity before/after and unit/total cost.

Manual adjustments use movement types:

```text
stock_in
stock_out
adjustment_in
adjustment_out
```

All inventory quantities and movement rows must remain business-scoped.

## 12.6 Purchase workflow

Purchase statuses:

```text
draft
ordered
partially_received
received
cancelled
```

Purchase records snapshot supplier details. Purchase items snapshot inventory item details.

Receiving stock:

1. Lock the purchase and relevant purchase items.
2. Validate remaining receivable quantities.
3. Lock inventory items.
4. Increase inventory quantities.
5. Increase `received_quantity`.
6. Create `inventory_movements` with `movement_type = purchase`.
7. Set purchase status to partially received or received.
8. Store receiver and received timestamp.

Cancellation is allowed only before stock has been received and for cancellable statuses.

Purchase authorization uses `purchases.*` permissions.

## 12.7 Invoice workflow

Invoice statuses:

```text
draft
issued
partially_paid
paid
void
```

Invoice item types:

```text
service
part
custom
```

Invoices snapshot customer information. Items can be linked to repair services/parts while retaining snapshot values.

Typical flow:

1. Create draft invoice.
2. Add/update/remove items.
3. Recalculate subtotal, discount, tax, total, paid amount, and balance.
4. Issue invoice.
5. Record one or more payments.
6. Void a payment when required.
7. Void the invoice when business rules allow.

## 12.8 Invoice payment workflow

Payment statuses:

```text
completed
voided
```

Payment methods:

```text
cash
card
bank_transfer
mobile_banking
cheque
other
```

Authoritative payment schema fields include:

```text
received_by
voided_by
payment_number
status
payment_method
currency
amount
transaction_reference
paid_at
voided_at
void_reason
notes
```

`InvoicePaymentController` should delegate to `InvoicePaymentService`:

- `recordPayment()` creates the payment and refreshes invoice totals/status.
- `voidPayment()` marks it voided and refreshes invoice totals/status.

Do not write stale fields such as `created_by` or `reference` to `invoice_payments`.

For a cash payment, record a linked cash-register transaction inside the encompassing database transaction. If cash-register recording fails, the payment operation should roll back.

## 12.9 Expense workflow

Expense statuses:

```text
recorded
voided
```

Payment methods are the same general set used by invoice payments.

Expenses snapshot category and supplier names. They may include receipt files.

`ExpenseService` handles:

- creation;
- update;
- voiding;
- receipt storage/removal.

Cash expenses are synchronized with the cash register:

- recorded cash expense → cash-out transaction;
- edited cash expense → update/synchronize transaction;
- changed from cash to another method → reverse cash transaction;
- voided cash expense → reverse cash transaction.

Use the final `CashRegisterService` version containing `recordExpense()`, `syncExpense()`, and `reverseExpense()`.

## 12.10 Cash-register workflow

Session statuses:

```text
open
closed
```

Transaction statuses:

```text
recorded
voided
```

Directions:

```text
cash_in
cash_out
```

Sources:

```text
manual
invoice_payment
expense
```

Rules:

- One business can have only one open session.
- Opening balance must be non-negative.
- Transactions must belong to the open session.
- Cash-out cannot violate available-cash rules enforced by the service.
- Only manual transactions can be manually voided through the manual void endpoint.
- Source-linked transactions are reversed through their source workflow.
- Session totals are recalculated from recorded transactions.
- Closing stores expected balance, actual balance, and variance.

## 12.11 Reports and dashboard

Dashboard combines:

- business details;
- active subscription and usage;
- business overview counts;
- financial summaries;
- repair-job status counts;
- six-month financial trend;
- open cash-register information;
- recent jobs and invoices.

Reports provide date/filter-based operational and financial summaries. The Reports route requires:

```text
reports.view permission
active subscription
advanced_reports subscription feature
```

---

## 13. Service Layer

### 13.1 `ResponseService`

Central response helper:

```text
render()
success()
fail()
validationFail()
jsonSuccess()
jsonFail()
pagination()
```

Use it for consistent Inertia responses, redirects, flash messages, JSON, and paginator transformation.

### 13.2 `BusinessSubscriptionService`

Centralizes effective-subscription lookup, limits, and feature checks. Do not duplicate subscription queries in controllers.

### 13.3 `RepairJobPartService`

Handles stock-safe add/update/remove part operations with database transactions and row locking.

### 13.4 `InventoryPurchaseService`

Handles purchase item add/update/remove and purchase-total refresh.

### 13.5 `InventoryPurchaseReceivingService`

Handles purchase receiving, inventory increments, movements, and purchase-status changes.

### 13.6 `InvoiceService`

Handles invoice item mutations and invoice-total recalculation.

### 13.7 `InvoicePaymentService`

Handles payment creation, voiding, invoice paid totals, balance, and status refresh.

### 13.8 `ExpenseService`

Handles expense lifecycle and receipt storage.

### 13.9 `CashRegisterService`

Final expected public API includes at least:

```text
openSession()
closeSession()
createManualTransaction()
voidManualTransaction()
refreshSession()
recordInvoicePayment()
reverseInvoicePayment()
recordExpense()
syncExpense()
reverseExpense()
```

Use the latest integrated service, not an older version containing invoice integration only.

---

## 14. Database Model and Relationships

### 14.1 Relationship overview

```mermaid
erDiagram
    BUSINESSES ||--o{ USERS : employs
    USERS ||--o| BUSINESSES : owns
    BUSINESSES ||--o{ BUSINESS_SUBSCRIPTIONS : has
    SUBSCRIPTION_PLANS ||--o{ BUSINESS_SUBSCRIPTIONS : snapshots

    BUSINESSES ||--o{ CUSTOMERS : has
    CUSTOMERS ||--o{ DEVICES : owns
    CUSTOMERS ||--o{ REPAIR_JOBS : requests
    DEVICES ||--o{ REPAIR_JOBS : receives
    USERS ||--o{ REPAIR_JOBS : assigned

    REPAIR_JOBS ||--o{ REPAIR_JOB_SERVICES : includes
    SERVICES ||--o{ REPAIR_JOB_SERVICES : snapshots
    REPAIR_JOBS ||--o{ REPAIR_JOB_PARTS : includes
    INVENTORY_ITEMS ||--o{ REPAIR_JOB_PARTS : supplies

    INVENTORY_ITEMS ||--o{ INVENTORY_MOVEMENTS : history
    SUPPLIERS ||--o{ INVENTORY_PURCHASES : supplies
    INVENTORY_PURCHASES ||--o{ INVENTORY_PURCHASE_ITEMS : includes
    INVENTORY_ITEMS ||--o{ INVENTORY_PURCHASE_ITEMS : replenished

    REPAIR_JOBS ||--o{ INVOICES : billed
    CUSTOMERS ||--o{ INVOICES : receives
    INVOICES ||--o{ INVOICE_ITEMS : includes
    INVOICES ||--o{ INVOICE_PAYMENTS : paid_by

    EXPENSE_CATEGORIES ||--o{ EXPENSES : classifies
    SUPPLIERS ||--o{ EXPENSES : payee

    BUSINESSES ||--o{ CASH_REGISTER_SESSIONS : opens
    CASH_REGISTER_SESSIONS ||--o{ CASH_REGISTER_TRANSACTIONS : contains
    INVOICE_PAYMENTS ||--o| CASH_REGISTER_TRANSACTIONS : cash_source
    EXPENSES ||--o| CASH_REGISTER_TRANSACTIONS : cash_source
```

### 14.2 Core identity and SaaS tables

#### `admins`

```text
id, name, email, phone, email_verified_at, password, status,
remember_token, created_at, updated_at
```

#### `businesses`

```text
id, owner_id, name, slug, email, phone, logo, address,
currency, status, created_at, updated_at
```

Business currencies:

```text
BDT, AED, SAR, QAR, KWD, BHD, OMR
```

#### `users`

```text
id, business_id, user_type, name, email, phone,
email_verified_at, password, status, remember_token,
created_at, updated_at
```

#### Spatie permission tables

Standard Spatie permission/role tables are installed with team support. Roles contain a business/team identifier based on configured column names.

#### `subscription_plans`

```text
id, name, slug, description, price, validity_days,
max_branches, max_staff, max_monthly_repairs,
max_inventory_items, features, status, sort_order,
created_at, updated_at
```

#### `business_subscriptions`

```text
id, business_id, subscription_plan_id, plan_name, price,
validity_days, max_branches, max_staff, max_monthly_repairs,
max_inventory_items, features, starts_at, ends_at, status,
notes, created_at, updated_at
```

### 14.3 Customer and repair tables

#### `customers`

```text
id, business_id, name, phone, email, address, notes,
status, created_at, updated_at
```

Phone and email are unique per business when present.

#### `devices`

```text
id, business_id, customer_id, device_type, brand, model,
serial_number, imei, color, condition_notes, accessories,
notes, status, created_at, updated_at
```

Serial number and IMEI are unique per business when present.

#### `services`

```text
id, business_id, name, code, description, default_price,
estimated_duration_minutes, status, created_at, updated_at
```

Name and code are unique per business.

#### `repair_jobs`

```text
id, business_id, customer_id, device_id, assigned_to,
job_number, status, priority, reported_issue, diagnosis,
work_notes, completion_notes, estimated_cost, final_cost,
expected_completion_at, started_at, completed_at, delivered_at,
created_at, updated_at
```

#### `repair_job_services`

```text
id, business_id, repair_job_id, service_id, service_name,
service_code, description, quantity, unit_price,
discount_amount, notes, created_at, updated_at
```

`total_amount` is computed/model-derived rather than a trusted request value.

#### `repair_job_parts`

```text
id, business_id, repair_job_id, inventory_item_id,
part_name, part_sku, part_barcode, part_category, part_brand,
part_unit, part_description, quantity, cost_price, selling_price,
discount, subtotal, total, notes, created_at, updated_at
```

### 14.4 Inventory and purchase tables

#### `inventory_items`

```text
id, business_id, name, sku, barcode, category, brand, unit,
description, cost_price, selling_price, quantity, reorder_level,
status, created_at, updated_at
```

SKU and barcode are unique per business when present.

#### `inventory_movements`

```text
id, business_id, inventory_item_id, created_by, movement_type,
quantity_change, quantity_before, quantity_after, unit_cost,
total_cost, reference_type, reference_id, reason, notes,
occurred_at, created_at, updated_at
```

Movement constants:

```text
opening_stock
stock_in
stock_out
adjustment_in
adjustment_out
purchase
purchase_return
repair_usage
repair_return
```

#### `suppliers`

```text
id, business_id, name, contact_person, email, phone,
alternate_phone, address_line_1, address_line_2, city, state,
postal_code, country, tax_number, notes, status,
created_at, updated_at
```

#### `inventory_purchases`

```text
id, business_id, supplier_id, created_by, received_by,
purchase_number, invoice_number, supplier_name,
supplier_contact_person, supplier_phone, supplier_email,
status, purchase_date, expected_delivery_date, received_at,
cancelled_at, subtotal, discount, tax, shipping_cost, total,
notes, created_at, updated_at
```

#### `inventory_purchase_items`

```text
id, business_id, inventory_purchase_id, inventory_item_id,
item_name, item_sku, item_barcode, item_category, item_brand,
item_unit, item_description, quantity, received_quantity,
unit_cost, discount, subtotal, total, notes,
created_at, updated_at
```

### 14.5 Invoice tables

#### `invoices`

```text
id, business_id, repair_job_id, customer_id, created_by,
invoice_number, status, currency, customer_name, customer_phone,
customer_email, customer_address, invoice_date, due_date,
issued_at, paid_at, voided_at, subtotal, discount, tax, total,
paid_amount, balance_due, notes, terms, created_at, updated_at
```

#### `invoice_items`

```text
id, business_id, invoice_id, repair_job_service_id,
repair_job_part_id, type, name, description, sku, unit,
quantity, unit_price, subtotal, discount, tax, total,
sort_order, notes, created_at, updated_at
```

#### `invoice_payments`

```text
id, business_id, invoice_id, received_by, voided_by,
payment_number, status, payment_method, currency, amount,
transaction_reference, paid_at, voided_at, void_reason, notes,
created_at, updated_at
```

### 14.6 Expense and cash-register tables

#### `expense_categories`

```text
id, business_id, name, status, description,
created_at, updated_at
```

#### `expenses`

```text
id, business_id, expense_category_id, supplier_id, created_by,
voided_by, expense_number, status, currency, amount, expense_date,
category_name, supplier_name, payee_name, payment_method,
transaction_reference, description, notes, receipt_path,
receipt_original_name, voided_at, void_reason,
created_at, updated_at
```

#### `cash_register_sessions`

```text
id, business_id, opened_by, closed_by, session_number, status,
open_session_key, currency, opening_balance, cash_in_total,
cash_out_total, expected_closing_balance, actual_closing_balance,
closing_variance, opened_at, closed_at, opening_notes,
closing_notes, created_at, updated_at
```

A composite unique constraint on `(business_id, open_session_key)` ensures one open session when open sessions use the same non-null key.

#### `cash_register_transactions`

```text
id, business_id, cash_register_session_id, invoice_payment_id,
expense_id, created_by, voided_by, transaction_number, status,
direction, source, currency, amount, occurred_at, description,
reference, notes, voided_at, void_reason, created_at, updated_at
```

Invoice-payment and expense links are unique per business to prevent duplicate source transactions.

### 14.7 Framework tables

The project also contains standard Laravel tables for:

- password reset tokens;
- sessions;
- cache and cache locks;
- jobs, job batches, and failed jobs.

---

## 15. Backend Coding Conventions

### 15.1 Namespace and formatting

- Follow PSR-4 directory-to-namespace mapping.
- Follow PSR-12.
- Prefer compact readable formatting.
- A simple method call such as `->where('business_id', $businessId)` should remain on one line.
- Break lines when a statement becomes difficult to read, not merely because it is a chain.

### 15.2 Controller pattern

Typical sequence:

```text
1. Resolve business user.
2. Set permission team ID.
3. Authorize owner/staff.
4. Normalize input.
5. Validate inline.
6. Resolve tenant-scoped related records.
7. Execute service or DB transaction.
8. Preserve ValidationException.
9. Report unexpected Throwable.
10. Return ResponseService result.
```

### 15.3 Exception pattern

```php
try {
    // domain operation
} catch (ValidationException $exception) {
    throw $exception;
} catch (Throwable $exception) {
    report($exception);

    return $this->responseService->fail(
        'User-friendly failure message.',
    );
}
```

Do not swallow validation errors inside a generic `Throwable` catch.

### 15.4 Validation

- Inline controller rules only.
- Scope existence/uniqueness by business.
- Normalize empty optional strings to null.
- Use model constants for statuses and types.
- Validate nested parent/child ownership.

Example:

```php
Rule::exists('inventory_items', 'id')->where(
    fn ($query) => $query->where('business_id', $user->business_id),
)
```

### 15.5 Tenant lookup pattern

```php
return Model::query()
    ->whereKey($id)
    ->where('business_id', $user->business_id)
    ->firstOrFail();
```

Nested resources must additionally match the parent foreign key.

### 15.6 Transactions and locking

Use `DB::transaction(..., 3)` where concurrency or aggregate state matters.

Use `lockForUpdate()` for:

- inventory stock mutations;
- purchase receiving;
- repair-part stock deduction/return;
- invoice payment and status refresh;
- cash-register session/transaction totals;
- unique open-session operations;
- mutable aggregates that could be changed concurrently.

### 15.7 Money and quantities

- Database money fields are decimal values.
- Inventory/purchase/repair quantities may use 2 or 3 decimal places depending on the table.
- Complex stock services convert decimals to integers at fixed scale to reduce floating-point errors.
- Do not trust client-calculated totals; recalculate server-side.

### 15.8 Historical snapshots

The following copy names/details into transaction records to preserve history:

- business subscriptions snapshot plan terms;
- repair-job services snapshot service data;
- repair-job parts snapshot inventory data;
- purchases snapshot supplier data;
- purchase items snapshot inventory data;
- invoices snapshot customer data;
- expenses snapshot category/supplier data.

Do not replace snapshot fields with live relation-only display logic.

---

## 16. Frontend Architecture and Conventions

### 16.1 Entry point

`resources/js/app.ts`:

- imports global CSS and third-party styles;
- resolves `resources/js/Pages/**/*.vue` through `import.meta.glob`;
- wraps the Inertia app with `ThemeProvider` and `SidebarProvider`;
- uses `VITE_APP_NAME` for page titles.

### 16.2 Layouts

- Admin pages use `AdminLayout`.
- Business pages use `BusinessLayout`.
- A `StaffLayout` exists but normal business pages currently use the shared business layout.

Business page convention:

```ts
import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

defineOptions({
    layout: BusinessLayout,
})
```

### 16.3 Types

Domain types live under `resources/js/types/` and should be used instead of ad hoc `any` values.

Important files include:

```text
business-auth.ts
business-dashboard.ts
business-settings.ts
business-subscription.ts
business.ts
cash-register.ts
customer.ts
device.ts
expense.ts
inventory-movement.ts
inventory-purchase.ts
inventory.ts
invoice.ts
pagination.ts
repair-job-part.ts
repair-job.ts
report.ts
service.ts
supplier.ts
```

### 16.4 Shared props

Use `usePage()` to access:

```ts
page.props.auth.user
page.props.auth.business
page.props.auth.is_owner
page.props.auth.permissions
page.props.flash
```

### 16.5 Sidebar visibility

The Business Sidebar:

- always allows owner access to permitted menu definitions;
- filters staff menu items by permission;
- marks Business Settings as owner-only;
- uses `purchases.view` for Inventory Purchases;
- should eventually also hide feature-disabled modules based on shared subscription feature props if those props are added.

Server middleware remains authoritative even when a menu is hidden.

### 16.6 Inertia forms

- Use `useForm()`.
- Use server-side validation errors.
- For file uploads, submit multipart data.
- Laravel method spoofing may be used for file-upload updates, for example POST with `_method: 'put'`.
- Do not rely only on frontend permission checks.

### 16.7 Styling

- Tailwind CSS utility classes.
- Dark mode is supported in layouts/components.
- Existing menu utility classes such as `menu-item-active` and `menu-item-inactive` are used consistently.

---

## 17. Installation and Local Development

## 17.1 Requirements

Install:

- PHP 8.3 or compatible newer version supported by Laravel 13
- Composer
- Node.js compatible with Vite 7 and package dependencies
- NPM
- MySQL for the normal project environment, or SQLite for quick local setup
- Required PHP extensions for Laravel and your selected database

## 17.2 Safe environment setup

Never reuse or publish the uploaded real `.env`. It contained local credentials and an application key. Use `.env.example` and create a new key.

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
```

For MySQL, configure:

```dotenv
APP_NAME="Repair Shop"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://repair-shop.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=repair_shop
DB_USERNAME=your_username
DB_PASSWORD=your_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

Never commit `.env`.

## 17.3 Database setup

```bash
php artisan migrate --seed
```

This runs:

- `AdminSeeder`
- `PermissionSeeder`

Create the storage symlink for business logos and expense receipts:

```bash
php artisan storage:link
```

## 17.4 Run development servers

Option A — Composer combined script:

```bash
composer dev
```

This starts:

- Laravel development server;
- queue listener;
- Laravel Pail;
- Vite.

Option B — separate terminals:

```bash
php artisan serve
npm run dev
php artisan queue:work
```

## 17.5 Build frontend

```bash
npm run build
```

## 17.6 Composer setup script

The project defines:

```bash
composer setup
```

It installs dependencies, copies `.env` when absent, generates a key, migrates, installs NPM dependencies, and builds assets. Configure the database before relying on the migration step.

---

## 18. Seed Data and First Login

`AdminSeeder` creates or updates:

```text
Email: admin@repairshop.com
Password: password
```

This is development-only bootstrap access. Change the password immediately in any shared, staging, or production environment.

Admin login URL:

```text
/admin/login
```

Business users are created through the Admin Console and Business Console workflows rather than a general public registration route.

---

## 19. Useful Commands

```bash
# Clear caches
php artisan optimize:clear

# Regenerate autoload files
composer dump-autoload

# Database status
php artisan migrate:status

# Run migrations
php artisan migrate

# Seed permissions
php artisan db:seed --class=PermissionSeeder

# List routes
php artisan route:list

# Filter business routes
php artisan route:list --path=business

# Filter admin routes
php artisan route:list --path=admin

# Build frontend
npm run build

# Type-check Vue/TypeScript
npx vue-tsc --noEmit

# Format PHP
./vendor/bin/pint

# Run PHP tests when tests are introduced
php artisan test

# Queue worker
php artisan queue:work

# Create storage link
php artisan storage:link
```

---

## 20. Production Deployment Checklist

1. Use PHP 8.3+ and a production-supported database.
2. Set `APP_ENV=production`.
3. Set `APP_DEBUG=false`.
4. Generate a unique `APP_KEY`.
5. Use secure database credentials.
6. Configure real mail and queue infrastructure as required.
7. Ensure `storage/` and `bootstrap/cache/` are writable.
8. Install optimized backend dependencies:

```bash
composer install --no-dev --optimize-autoloader
```

9. Install/build frontend:

```bash
npm ci
npm run build
```

10. Run migrations:

```bash
php artisan migrate --force
```

11. Seed required permissions carefully:

```bash
php artisan db:seed --class=PermissionSeeder --force
```

12. Link public storage:

```bash
php artisan storage:link
```

13. Cache framework configuration:

```bash
php artisan optimize
```

14. Run a persistent queue worker if queue jobs are added/used.
15. Configure HTTPS, secure cookies, backups, log rotation, and monitoring.
16. Change/remove default admin credentials.
17. Verify no `.env`, database dump, storage upload, or local credential is publicly accessible.

---

## 21. Manual Verification Checklist

Before release, test at least the following.

### Authentication and tenancy

- Admin login/logout.
- Business owner login/logout.
- Staff login/logout.
- Inactive/suspended user rejection.
- Inactive business rejection.
- Tenant A cannot access Tenant B IDs by editing URLs.

### Subscription behavior

- Business with active subscription can use operational routes.
- Business with no subscription can log in and access Dashboard, Settings, Logout only.
- Expired subscription behaves the same as no active subscription.
- Feature-disabled inventory/supplier/purchase/report routes return 403.
- Staff limit blocks only new staff creation.
- Monthly repair limit blocks only new repair jobs in the current month.
- Inventory limit blocks only new inventory items.

### Permissions

- Owner bypasses staff permissions.
- Staff sees only allowed sidebar entries.
- Purchase permissions use `purchases.*`.
- Repair parts use `repair_jobs.update`.
- Team ID prevents cross-business role leakage.

### Repair and inventory

- Create customer and device.
- Create repair job.
- Add/update/remove service.
- Add part and verify stock deduction.
- Increase/decrease part quantity and verify stock difference.
- Remove part and verify stock return.
- Verify movement type and before/after quantities.

### Purchases

- Create draft purchase.
- Add/update/remove items.
- Receive partial quantity.
- Receive remaining quantity.
- Verify stock and `purchase` movements.
- Verify partially-received/received status.
- Reject cancellation after receiving stock.

### Invoices

- Create draft invoice.
- Add service/part/custom items.
- Verify totals.
- Issue invoice.
- Record non-cash payment.
- Record cash payment with an open register.
- Reject cash payment without an open register.
- Void payment and verify invoice balance/status.
- Verify cash payment reversal.
- Void invoice according to rules.

### Expenses and cash register

- Open session.
- Record manual cash-in/out.
- Record cash expense and verify cash-out transaction.
- Edit cash expense and verify synchronization.
- Change expense from cash to non-cash and verify reversal.
- Void cash expense and verify reversal.
- Close session and verify expected/actual/variance values.

### Frontend/build

```bash
php artisan route:list
php artisan migrate:status
npm run build
npx vue-tsc --noEmit
```

---

## 22. Post-Audit Correction Checklist

The uploaded project ZIP may still contain pre-audit code. Confirm these corrections in the working repository.

### 22.1 Subscription access

#### `app/Http/Middleware/EnsureBusinessAccess.php`

Must validate user/business access only. Remove active-subscription lookup.

#### `app/Http/Controllers/Business/Auth/BusinessAuthController.php`

Must validate user and business status only. Remove active-subscription lookup so expired/unsubscribed businesses can reach Dashboard and Settings.

Subscription enforcement belongs to route middleware.

### 22.2 Invoice payments

#### `InvoicePaymentController`

Expected behavior:

- uses `InvoicePaymentService`;
- accepts `transaction_reference`;
- schema uses `received_by`, not `created_by`;
- voids payments through `voidPayment()` rather than deleting them;
- redirects to `business.invoices.edit`;
- records/reverses linked cash-register transactions for cash payments;
- rethrows `ValidationException`.

### 22.3 Inventory movements

#### `RepairJobPartService`

Use:

```php
'movement_type' => $type,
```

not:

```php
'type' => $type,
```

#### `InventoryPurchaseReceivingService`

Use:

```php
'movement_type' => InventoryMovement::TYPE_PURCHASE,
```

### 22.4 Purchase permissions

Use `purchases.*` in:

- `InventoryPurchaseController`
- `InventoryPurchaseItemController`
- `InventoryPurchaseReceivingController`
- `InventoryPurchaseCancellationController`
- `BusinessSidebar.vue`

Expected actions:

```text
index/edit -> purchases.view
create/store -> purchases.create
update/item mutation/receiving/cancellation -> purchases.update
destroy -> purchases.delete
sidebar -> purchases.view
```

### 22.5 Repair-job part permission

The ZIP snapshot contains `repairs.update`, which is not seeded. Replace it in all `RepairJobPartController` actions with:

```text
repair_jobs.update
```

### 22.6 Cash-register integration version

Confirm the final `CashRegisterService` includes both invoice and expense integrations. An older source snapshot may include invoice methods only.

### 22.7 Final verification commands

```bash
composer dump-autoload
php artisan optimize:clear
php artisan db:seed --class=PermissionSeeder
php artisan route:list
php artisan migrate:status
npm run build
npx vue-tsc --noEmit
```

---

## 23. Known Constraints and Technical Notes

1. The project currently has no automated tests covering business workflows.
2. The old planning README is not an implementation specification.
3. The migration filename `2026_07_15_074322_create_inventory_movements_table.php` actually creates `repair_job_parts`; the filename is misleading but the migration body is authoritative.
4. Some seeded permissions are reserved for future/direct action separation and may not yet have distinct controllers, such as `payments.*`, `reports.export`, `invoices.print`, `repair_jobs.assign`, and `repair_jobs.update_status`.
5. `max_branches` is stored but branch management is not implemented.
6. Subscription expiry is evaluated dynamically by dates; rows may remain status `active` after `ends_at` unless an admin or future scheduler changes the status.
7. Frontend menu hiding is convenience only; route middleware and controller authorization are the security boundary.
8. Business Settings is owner-only in the UI/controller design and remains available without an active subscription.
9. File uploads require a storage link and correct filesystem permissions.
10. Database-backed session, cache, and queue settings require their migrations to exist and be migrated.

---

## 24. How to Extend the Project Safely

### 24.1 Adding a new tenant-owned module

1. Add migration with `business_id` and appropriate indexes.
2. Add model fillable fields, casts, constants, and relationships.
3. Add permissions to `PermissionSeeder`.
4. Seed permissions.
5. Add controller with inline validation.
6. Add tenant lookup helpers.
7. Add owner bypass/staff permission checks.
8. Add routes under the correct subscription group.
9. Add subscription feature middleware if required.
10. Add TypeScript types.
11. Add Vue pages using `BusinessLayout`.
12. Add sidebar entry with permission.
13. Manually test cross-tenant IDs.

### 24.2 Adding a new subscription feature

1. Add the key and label to `SubscriptionPlanController::FEATURES`.
2. Add the key to `SubscriptionPlanFeatureKey` in TypeScript.
3. Add default form values in plan Create/Edit pages.
4. Persist the feature in plan and business subscription snapshots.
5. Protect routes with `business.subscription.feature:<key>`.
6. Optionally share feature data with Inertia to hide menu/UI elements.
7. Keep server middleware authoritative.

### 24.3 Adding a new stock-changing workflow

1. Lock the inventory item.
2. Convert/validate quantity at fixed scale.
3. calculate quantity before and after.
4. Save the inventory item.
5. Create an `InventoryMovement` using `movement_type`.
6. Store source reference type/id.
7. Keep all writes in one transaction.
8. Add a reversal flow rather than deleting history.

### 24.4 Adding a new financial source to cash register

1. Add a source constant to `CashRegisterTransaction`.
2. Add nullable source foreign key and unique constraint if required.
3. Add record/sync/reverse methods to `CashRegisterService`.
4. Call them inside the source domain transaction.
5. Recalculate session totals after record/reversal.
6. Prevent direct manual voiding of source-managed transactions.

---

## 25. AI Handoff Summary

Use the following as a compact context prompt when beginning a new AI session:

> Continue the Laravel Repair Shop SaaS project. The backend is Laravel 13/PHP 8.3 with a Vue 3 + TypeScript + Inertia frontend. Admin routes use `/admin` and `admin.*`; business routes use `/business` and `business.*`. The application uses one database and every tenant-owned query must be scoped by `business_id`. Business owners bypass permissions; staff use Spatie Laravel Permission with team ID equal to `business_id`. Set the permission team ID before checks. Use inline validation, not Form Requests. Business pages use `BusinessLayout`. Preserve PSR-4 and compact PSR-12. Use services, transactions, and row locks for stock and financial workflows. Implemented modules are admin businesses/owners/permissions/plans/subscriptions; business roles, staff, customers, devices, services, repair jobs/services/parts, inventory/movements, suppliers/purchases/receiving, invoices/items/payments/voiding, expenses/categories/voiding, cash register, reports, dashboard, settings, and subscription enforcement. Active-subscription middleware protects operational routes; Dashboard, Settings, and Logout remain accessible without an active subscription. Feature gates currently protect inventory, suppliers, purchases, and advanced reports. Subscription limits apply to staff, monthly repairs, and inventory item creation. Purchase permissions are `purchases.*`; repair-part actions use `repair_jobs.update`; inventory movement field is `movement_type`; invoice payment schema uses `received_by` and `transaction_reference`. Work one small logical step at a time and do not repeat completed work.

---

## 26. Source-of-Truth Priority

When investigating a discrepancy, use this priority:

1. Latest agreed post-audit behavior in this guide.
2. Current models and domain services.
3. Current controllers and middleware.
4. Current routes.
5. Latest migrations.
6. Vue pages and TypeScript types.
7. Old README/planning documents only as historical context.

Never let an old planning document override implemented code.

---

**End of Developer Guide**
