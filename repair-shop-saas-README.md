# Repair Shop SaaS

A web-based repair shop management platform for mobile phone and computer repair businesses.

The application allows the platform administrator to manage business owners and subscriptions. Each business owner can manage branches, staff, customers, devices, repair jobs, inventory, invoices, payments, warranties, and reports from one system.

---

## 1. Project Status

```text
Status: Planning
Application Type: SaaS Web Application
Architecture: Single Laravel Application
Database: Single MySQL Database
Frontend: Inertia.js + Vue 3 + TypeScript
Styling: Tailwind CSS
```

---

## 2. Technology Stack

### Backend

- Laravel
- PHP
- MySQL
- Laravel authentication
- Laravel authorization policies
- Laravel form requests
- Laravel notifications
- Laravel queues for background notifications

### Frontend

- Inertia.js
- Vue 3
- TypeScript
- Tailwind CSS
- Vite
- ApexCharts for reports and dashboards
- Flatpickr or a Vue date-picker for date inputs

### Development Tools

- Composer
- NPM
- Git
- Laravel Pint
- ESLint
- Prettier
- PHPUnit or Pest

---

## 3. Architecture Decision

The project will use a **single Laravel application and a single MySQL database**.

It will not use:

- Separate databases for businesses
- Separate Laravel installations
- A tenancy package
- Subdomains for tenant resolution
- Complex tenant database switching

Businesses, users, customers, repair jobs, inventory, and financial records will remain in the same database.

Business-owned records will contain a `business_id` so the application can identify which business owns each record.

Authorization rules must ensure that business owners and staff only access records that belong to their assigned business.

This approach keeps the first version simpler to build, deploy, maintain, and sell.

---

## 4. User Hierarchy

```text
Super Admin
    └── Business Owner
            ├── Manager
            ├── Receptionist
            ├── Technician
            ├── Cashier
            └── Inventory Manager
```

### Super Admin

The Super Admin owns and controls the complete platform.

Main responsibilities:

- Manage business accounts
- Create or approve business owners
- Activate, suspend, or delete businesses
- Manage subscription plans
- Manage subscriptions and payments
- Configure global settings
- Create system permissions
- View platform reports
- View audit logs
- Manage support requests

### Business Owner

A Business Owner manages one repair business.

Main responsibilities:

- Manage business profile
- Manage branches
- Manage staff
- Create staff roles
- Assign permissions
- Manage customers
- Manage devices
- Manage repair jobs
- Assign technicians
- Manage inventory
- Manage suppliers and purchases
- Create estimates and invoices
- Record payments and expenses
- Manage warranties
- View reports
- Manage subscription details

### Business Staff

Business staff work under a Business Owner.

Suggested roles:

- Manager
- Receptionist
- Technician
- Cashier
- Inventory Manager

A Business Owner may create additional roles and assign permissions based on business needs.

### Business Customer

A customer submits one or more devices for repair.

Customers do not need a full account in the first version. They can track a repair using a secure tracking code.

---

## 5. Application Areas

The application will contain three main sections.

### Super Admin Area

URL prefix:

```text
/admin
```

Modules:

- Dashboard
- Businesses
- Business owners
- Subscription plans
- Subscriptions
- Subscription payments
- Features
- Platform settings
- Support tickets
- Reports
- Audit logs

### Business Area

URL prefix:

```text
/app
```

Modules:

- Dashboard
- Business profile
- Branches
- Staff
- Roles and permissions
- Customers
- Devices
- Repair jobs
- Repair services
- Technician assignments
- Estimates
- Invoices
- Payments
- Customer dues
- Inventory
- Suppliers
- Purchases
- Expenses
- Warranties
- Reports
- Notifications
- Business settings
- Subscription

### Public Tracking Area

URL prefix:

```text
/track
```

Features:

- Search by tracking code
- View device information
- View reported problem
- View repair status
- View customer-visible repair timeline
- View estimate approval status
- View payment status
- View warranty information

---

## 6. Authentication

The project will use Laravel session-based authentication with Inertia.js.

### Authentication requirements

- Login
- Logout
- Forgot password
- Reset password
- Email verification
- Change password
- Account status checking
- Session expiration
- Optional two-factor authentication in a future release

### User status values

```text
active
inactive
suspended
```

A suspended or inactive user must not be able to access protected application areas.

---

## 7. User and Business Structure

### Users Table

```text
users

id
name
email
phone
email_verified_at
password
status
remember_token
created_at
updated_at
```

Users may be:

- Super Admin
- Business Owner
- Business Staff

### Businesses Table

```text
businesses

id
owner_id
name
slug
email
phone
address
logo
currency
timezone
status
created_at
updated_at
```

### Business Users Table

The `business_users` table connects staff users to a business.

```text
business_users

id
business_id
user_id
role_id
status
joined_at
created_at
updated_at
```

The Business Owner is stored in `businesses.owner_id`.

Staff members are connected through `business_users`.

### Branches Table

```text
branches

id
business_id
name
code
email
phone
address
is_main
status
created_at
updated_at
```

### Staff Branch Assignments

```text
business_user_branches

id
business_user_id
branch_id
created_at
updated_at
```

A staff member may be assigned to one or more branches.

---

## 8. Roles and Permissions

The application will use role-based access control.

### System Roles

System roles are managed by the Super Admin.

Examples:

```text
Super Admin
Business Owner
```

### Business Roles

Business roles are managed by the Business Owner.

Examples:

```text
Manager
Receptionist
Technician
Cashier
Inventory Manager
```

### Permission Examples

```text
dashboard.view

branches.view
branches.create
branches.update
branches.delete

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

repair_jobs.view
repair_jobs.create
repair_jobs.update
repair_jobs.delete
repair_jobs.assign
repair_jobs.change_status

inventory.view
inventory.create
inventory.update
inventory.delete
inventory.adjust_stock

estimates.view
estimates.create
estimates.update
estimates.approve

invoices.view
invoices.create
invoices.update

payments.view
payments.receive
payments.refund

expenses.view
expenses.create
expenses.update
expenses.delete

reports.view
settings.manage
subscription.view
```

### Suggested Permission Tables

```text
roles
permissions
role_permissions
user_roles
```

Suggested fields:

```text
roles

id
business_id
name
slug
is_system
created_at
updated_at
```

A system role may have a null `business_id`.

A business-created role must contain a `business_id`.

```text
permissions

id
name
slug
group
created_at
updated_at
```

```text
role_permissions

role_id
permission_id
```

```text
user_roles

user_id
role_id
business_id
```

---

## 9. Subscription System

Each business may have one active subscription.

### Example Plans

#### Starter

- 1 branch
- 3 staff members
- Limited monthly repair jobs
- Basic reports

#### Professional

- Multiple branches
- More staff members
- Higher monthly repair limit
- Inventory management
- Advanced reports
- Customer notifications

#### Enterprise

- Unlimited or high branch limit
- Unlimited or high staff limit
- Advanced permissions
- Custom branding
- Priority support
- API access

### Subscription Tables

```text
subscription_plans
features
plan_features
subscriptions
subscription_payments
```

### Feature Examples

```text
branches_limit
staff_limit
monthly_repair_limit
monthly_sms_limit
storage_limit
inventory_access
advanced_reports
custom_branding
api_access
```

### Important Rule

Permissions answer:

> What can this user do?

Subscription features answer:

> What can this business access?

Both checks may be required before allowing an action.

---

## 10. Core Modules

### Platform Modules

- Super Admin dashboard
- Business management
- Business owner management
- Subscription plan management
- Subscription management
- Subscription payments
- Features and usage limits
- Platform settings
- Support tickets
- Platform reports
- Audit logs

### Business Modules

- Business dashboard
- Business profile
- Branches
- Staff
- Roles and permissions
- Customers
- Devices
- Repair jobs
- Repair status workflow
- Technician assignment
- Repair estimates
- Repair services
- Inventory
- Suppliers
- Purchases
- Stock movements
- Invoices
- Payments
- Customer dues
- Expenses
- Refunds
- Warranties
- Notifications
- Reports
- Business settings
- Subscription details

### Customer Modules

- Repair tracking
- Device information
- Reported problem
- Current repair status
- Repair history
- Estimate approval information
- Payment status
- Warranty information

---

## 11. Customer Management

### Customers Table

```text
customers

id
business_id
name
phone
email
address
notes
status
created_by
created_at
updated_at
```

### Customer Rules

- Phone number should be searchable
- Email may be optional
- Duplicate phone numbers should be detected
- A customer may own multiple devices
- A customer may have multiple repair jobs
- Customer deletion should be restricted when repair or financial records exist

---

## 12. Device Management

### Device Types

Examples:

```text
Mobile Phone
Laptop
Desktop Computer
Tablet
Smartwatch
Gaming Console
Other
```

### Device Tables

```text
device_types
device_brands
device_models
devices
```

### Devices Table

```text
devices

id
business_id
customer_id
device_type_id
device_brand_id
device_model_id
serial_number
imei
color
device_password
unlock_pattern
notes
created_at
updated_at
```

Sensitive device credentials must be encrypted using Laravel encrypted casts.

These values must not appear in:

- List pages
- Search results
- Logs
- Exports
- Public tracking pages

---

## 13. Repair Job Workflow

Default workflow:

```text
Received
    ↓
Diagnosing
    ↓
Waiting for Customer Approval
    ↓
Approved
    ↓
Waiting for Parts
    ↓
Repairing
    ↓
Quality Check
    ↓
Ready for Delivery
    ↓
Delivered
```

Additional statuses:

```text
Rejected
Cancelled
Unrepairable
Returned Under Warranty
```

Every status change must create a history record.

---

## 14. Repair Job Structure

### Repair Jobs Table

```text
repair_jobs

id
business_id
branch_id
job_number
tracking_token
customer_id
device_id
technician_id
status_id
priority
accessories_received
reported_problem
physical_condition
initial_diagnosis
internal_notes
customer_notes
estimated_cost
final_cost
advance_payment
expected_delivery_at
received_at
completed_at
delivered_at
warranty_days
created_by
updated_by
created_at
updated_at
```

### Job Number Format

Example:

```text
REP-2026-000001
```

Job numbers should be unique within a business.

### Tracking Token

The public tracking token must be random and must not expose the repair job database ID.

### Repair Job Status History

```text
repair_job_status_histories

id
repair_job_id
from_status_id
to_status_id
changed_by
internal_note
customer_visible_note
created_at
updated_at
```

### Repair Job Attachments

```text
repair_job_attachments

id
repair_job_id
file_name
file_path
file_type
attachment_type
uploaded_by
created_at
updated_at
```

Attachment types may include:

```text
before_repair
after_repair
damage
receipt
other
```

---

## 15. Technician Assignment

A repair job may be assigned to a technician.

### Technician Assignment Table

```text
technician_assignments

id
repair_job_id
technician_id
assigned_by
assigned_at
completed_at
notes
created_at
updated_at
```

The system should record assignment history rather than only storing the current technician.

---

## 16. Estimates, Invoices, and Payments

Recommended flow:

```text
Repair Job
    ↓
Estimate
    ↓
Customer Approval
    ↓
Repair Work
    ↓
Invoice
    ↓
Payment
    ↓
Delivery
```

### Estimate Tables

```text
estimates
estimate_items
```

### Invoice Tables

```text
invoices
invoice_items
```

### Payments Table

```text
payments

id
business_id
branch_id
customer_id
invoice_id
repair_job_id
payment_number
amount
payment_method
transaction_reference
payment_date
received_by
notes
status
created_at
updated_at
```

### Payment Methods

```text
cash
card
bank_transfer
mobile_banking
other
```

### Financial Rules

- Estimate and invoice totals must come from line items
- Approved estimates should remain unchanged as historical records
- Customer due is calculated from invoice total, payments, and refunds
- Refunds must be stored separately
- Payment records should not be hard deleted
- Important financial actions must be written to audit logs

---

## 17. Inventory Management

Inventory items belong to a business.

Stock may be maintained by branch.

### Inventory Tables

```text
inventory_categories
inventory_items
inventory_stocks
stock_movements
suppliers
purchases
purchase_items
```

### Inventory Items Table

```text
inventory_items

id
business_id
inventory_category_id
name
sku
barcode
description
purchase_price
selling_price
low_stock_quantity
status
created_at
updated_at
```

### Inventory Stocks Table

```text
inventory_stocks

id
business_id
branch_id
inventory_item_id
quantity
created_at
updated_at
```

### Stock Movement Types

```text
purchase
repair_usage
adjustment_in
adjustment_out
return_in
return_out
transfer_in
transfer_out
```

Every stock increase or decrease must create a stock movement.

### Repair Part Usage

```text
repair_job_parts

id
repair_job_id
inventory_item_id
quantity
unit_cost
unit_price
added_by
created_at
updated_at
```

Adding a repair part should reduce branch stock and create a stock movement.

---

## 18. Suppliers and Purchases

### Suppliers Table

```text
suppliers

id
business_id
name
contact_person
email
phone
address
notes
status
created_at
updated_at
```

### Purchases Table

```text
purchases

id
business_id
branch_id
supplier_id
purchase_number
purchase_date
subtotal
discount
tax
total
paid_amount
due_amount
payment_status
created_by
created_at
updated_at
```

### Purchase Items Table

```text
purchase_items

id
purchase_id
inventory_item_id
quantity
unit_cost
total
created_at
updated_at
```

Completing a purchase should increase stock and create stock movements.

---

## 19. Warranties

### Warranties Table

```text
warranties

id
business_id
repair_job_id
customer_id
device_id
warranty_number
starts_at
expires_at
terms
status
created_by
created_at
updated_at
```

Warranty statuses:

```text
active
expired
void
claimed
```

A warranty return should create a linked repair job or warranty claim record.

---

## 20. Expenses

### Expenses Table

```text
expenses

id
business_id
branch_id
expense_category_id
title
amount
expense_date
payment_method
reference
notes
created_by
created_at
updated_at
```

Expense categories may include:

- Rent
- Salary
- Utility
- Transport
- Equipment
- Maintenance
- Marketing
- Other

---

## 21. Reports

### Business Reports

- Repair jobs by status
- Repair jobs by technician
- Repair jobs by date
- Technician performance
- Daily sales
- Monthly sales
- Payments received
- Outstanding customer dues
- Expenses
- Profit summary
- Inventory stock
- Low-stock items
- Spare-parts usage
- Purchases
- Warranty claims
- Customer history
- Branch performance

### Super Admin Reports

- Total businesses
- Active businesses
- Suspended businesses
- Active subscriptions
- Trial subscriptions
- Expired subscriptions
- Subscription revenue
- Businesses by plan
- New registrations
- Platform usage

---

## 22. Notifications

The system should support notifications for:

- Repair job received
- Estimate ready
- Customer approval required
- Repair started
- Waiting for parts
- Repair completed
- Device ready for collection
- Payment due
- Warranty update

Initial notification channels:

- In-app notification
- Email

Future channels:

- SMS
- WhatsApp

Notification delivery should use Laravel queues.

---

## 23. Audit Logs

Sensitive actions should be recorded.

Examples:

- Login and logout
- Business activation or suspension
- Staff creation or deletion
- Role and permission changes
- Repair status changes
- Estimate approval
- Invoice creation
- Payment creation
- Refund creation
- Stock adjustments
- Device credential access
- Settings changes

Suggested fields:

```text
audit_logs

id
business_id
user_id
event
auditable_type
auditable_id
old_values
new_values
ip_address
user_agent
created_at
```

---

## 24. TypeScript Models

Frontend entities should use TypeScript models or interfaces.

Recommended location:

```text
resources/js/Models
```

Suggested files:

```text
User.ts
Business.ts
Branch.ts
Role.ts
Permission.ts
Customer.ts
Device.ts
RepairJob.ts
RepairStatus.ts
Estimate.ts
Invoice.ts
Payment.ts
InventoryItem.ts
Supplier.ts
Purchase.ts
Warranty.ts
Subscription.ts
Pagination.ts
SharedPageProps.ts
```

### Example User Model

```ts
export interface User {
    id: number
    name: string
    email: string
    phone: string | null
    status: 'active' | 'inactive' | 'suspended'
    created_at: string
    updated_at: string
}
```

### Example Customer Model

```ts
export interface Customer {
    id: number
    business_id: number
    name: string
    phone: string
    email: string | null
    address: string | null
    notes: string | null
    status: 'active' | 'inactive'
    created_at: string
    updated_at: string
}
```

### Example Repair Job Model

```ts
import type { Customer } from './Customer'
import type { Device } from './Device'
import type { RepairStatus } from './RepairStatus'
import type { User } from './User'

export interface RepairJob {
    id: number
    business_id: number
    branch_id: number
    job_number: string
    tracking_token: string
    customer_id: number
    device_id: number
    technician_id: number | null
    status_id: number
    priority: 'low' | 'normal' | 'high' | 'urgent'
    reported_problem: string
    initial_diagnosis: string | null
    estimated_cost: number | null
    final_cost: number | null
    expected_delivery_at: string | null
    created_at: string
    updated_at: string

    customer?: Customer
    device?: Device
    technician?: User | null
    status?: RepairStatus
}
```

### Example Paginated Model

```ts
export interface PaginationLink {
    url: string | null
    label: string
    active: boolean
}

export interface PaginatedData<T> {
    current_page: number
    data: T[]
    first_page_url: string
    from: number | null
    last_page: number
    last_page_url: string
    links: PaginationLink[]
    next_page_url: string | null
    path: string
    per_page: number
    prev_page_url: string | null
    to: number | null
    total: number
}
```

### TypeScript Rules

- Avoid using `any`
- Use interfaces for API and Inertia data
- Use union types for known statuses
- Use shared pagination models
- Use typed form payloads
- Use typed page props
- Keep date values as ISO strings on the frontend
- Keep database IDs as numbers
- Keep optional relationships marked with `?`
- Use backend enums and matching frontend union types

---

## 25. Inertia Shared Props

Laravel should share common data with Inertia.

Suggested shared props:

```text
auth.user
auth.business
auth.branch
auth.roles
auth.permissions
subscription
flash.success
flash.error
flash.warning
errors
```

Suggested TypeScript model:

```ts
import type { User } from './User'
import type { Business } from './Business'
import type { Branch } from './Branch'
import type { Subscription } from './Subscription'

export interface SharedPageProps {
    auth: {
        user: User
        business: Business | null
        branch: Branch | null
        roles: string[]
        permissions: string[]
    }
    subscription: Subscription | null
    flash: {
        success: string | null
        error: string | null
        warning: string | null
    }
}
```

---

## 26. Frontend Folder Structure

```text
resources/js/
├── Components/
│   ├── Common/
│   ├── Forms/
│   ├── Tables/
│   ├── Repair/
│   ├── Inventory/
│   └── Ui/
├── Composables/
├── Icons/
├── Layouts/
│   ├── AdminLayout.vue
│   ├── BusinessLayout.vue
│   ├── AuthLayout.vue
│   └── PublicLayout.vue
├── Models/
│   ├── User.ts
│   ├── Business.ts
│   ├── Branch.ts
│   ├── Customer.ts
│   ├── Device.ts
│   ├── RepairJob.ts
│   ├── InventoryItem.ts
│   ├── Invoice.ts
│   ├── Payment.ts
│   ├── Subscription.ts
│   ├── Pagination.ts
│   └── SharedPageProps.ts
├── Pages/
│   ├── Admin/
│   ├── Business/
│   ├── Auth/
│   └── Public/
├── Utils/
├── app.ts
└── bootstrap.ts
```

---

## 27. Laravel Folder Structure

```text
app/
├── Actions/
│   ├── Business/
│   ├── Repair/
│   ├── Inventory/
│   ├── Billing/
│   └── Subscription/
├── Enums/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Business/
│   │   └── PublicTracking/
│   ├── Middleware/
│   └── Requests/
│       ├── Admin/
│       └── Business/
├── Models/
├── Notifications/
├── Policies/
├── Services/
│   ├── Repair/
│   ├── Inventory/
│   ├── Billing/
│   └── Subscription/
└── Support/
```

Controllers should remain small.

Business logic should be placed in actions or services when it is too complex for a controller.

---

## 28. Route Structure

Recommended route files:

```text
routes/web.php
routes/admin.php
routes/business.php
routes/tracking.php
```

### Admin Routes

```text
/admin/*
```

### Business Routes

```text
/app/*
```

### Public Tracking Routes

```text
/track/*
```

Use Laravel named routes and Inertia `<Link>` components.

Do not use Vue Router for application pages.

---

## 29. TailAdmin Integration

The uploaded TailAdmin Vue template should be used as the UI foundation.

### Components to Reuse

- Sidebar
- Header
- Breadcrumbs
- Cards
- Tables
- Dropdowns
- Modals
- Forms
- Alerts
- Badges
- Charts
- Icons
- Authentication layout

### Required Conversion

Replace:

```text
Vue Router routes
router-link
router.push()
useRoute()
```

With:

```text
Laravel named routes
Inertia Link
Inertia router
usePage()
```

Standalone Vue pages should be converted into Inertia pages inside:

```text
resources/js/Pages
```

Unused template pages and dependencies should be removed gradually.

---

## 30. Middleware

Suggested middleware:

```text
auth
verified
user.active
business.access
business.active
branch.access
subscription.active
feature
permission
```

### Responsibilities

#### `business.access`

Ensures the authenticated user belongs to or owns the selected business.

#### `business.active`

Prevents access when the business is suspended or inactive.

#### `branch.access`

Ensures staff only access assigned branches.

#### `subscription.active`

Checks whether the business has an active trial or subscription.

#### `feature`

Checks whether the current subscription includes a feature.

#### `permission`

Checks whether the authenticated user has permission to perform an action.

---

## 31. Data Access Rules

The application must follow these rules:

1. Never trust `business_id` submitted from a form.
2. Determine the business from the authenticated user.
3. Add `business_id` inside the controller, action, or service.
4. Scope business queries by the authenticated user's business.
5. Use policies for view, create, update, and delete actions.
6. Restrict branch records by staff branch assignment.
7. Do not expose sensitive device credentials through resources or props.
8. Do not allow users to modify another business's records by changing a URL.
9. Add automated tests for business and branch access.
10. Record sensitive actions in audit logs.

---

## 32. MVP Scope

The first release should include:

1. Super Admin authentication
2. Business Owner authentication
3. Business management
4. Subscription plans
5. Subscription management
6. Business profile
7. Branch management
8. Staff management
9. Roles and permissions
10. Customer management
11. Device management
12. Repair job creation
13. Repair status tracking
14. Technician assignment
15. Estimates
16. Invoices
17. Payments and customer dues
18. Basic inventory
19. Suppliers and purchases
20. Customer tracking page
21. Basic reports
22. Settings
23. Audit logs

---

## 33. Future Features

- Customer accounts
- Online appointment booking
- Mobile application
- WhatsApp integration
- SMS packages
- Barcode support
- QR code support
- Label printing
- Digital signatures
- Online estimate approval
- Online payments
- Multi-language support
- Custom branding
- API integrations
- Accounting integration
- AI-assisted diagnosis
- Device trade-in management
- Refurbished-device sales

---

## 34. Development Roadmap

### Phase 1: Project Foundation

- Install and configure Laravel
- Configure MySQL
- Install Inertia.js
- Install Vue 3
- Configure TypeScript
- Configure Tailwind CSS
- Integrate the TailAdmin base layout
- Create Admin and Business layouts
- Configure code formatting and linting

### Phase 2: Authentication and Users

- Authentication
- Email verification
- Password reset
- User statuses
- Super Admin access
- Business Owner access
- Staff access

### Phase 3: Business Management

- Business CRUD
- Business activation and suspension
- Branch CRUD
- Staff CRUD
- Staff branch assignments
- Business settings

### Phase 4: Roles and Permissions

- Permission seeder
- System roles
- Business roles
- Role assignment
- Permission middleware
- Permission-aware menus and buttons

### Phase 5: Subscription System

- Subscription plans
- Features
- Plan features
- Subscriptions
- Trial handling
- Usage limits
- Subscription payments

### Phase 6: Customers and Devices

- Customer CRUD
- Customer search
- Device types
- Device brands
- Device models
- Device CRUD
- Customer repair history

### Phase 7: Repair Workflow

- Repair statuses
- Repair job creation
- Job number generation
- Secure tracking token
- Technician assignment
- Repair status changes
- Repair history
- Attachments
- Delivery process

### Phase 8: Estimates and Billing

- Repair services
- Estimate creation
- Estimate items
- Customer approval status
- Invoice creation
- Invoice items
- Payments
- Refunds
- Outstanding dues
- Printable invoices

### Phase 9: Inventory

- Inventory categories
- Inventory items
- Branch stock
- Suppliers
- Purchases
- Purchase items
- Stock movements
- Repair part usage
- Low-stock alerts

### Phase 10: Tracking and Reports

- Public tracking page
- Customer-visible repair timeline
- Business dashboard
- Repair reports
- Sales reports
- Payment reports
- Inventory reports
- Technician reports
- Branch reports

### Phase 11: Security and Finalization

- Audit logs
- Upload validation
- Rate limiting
- Sensitive data encryption
- Authorization tests
- Business access tests
- Branch access tests
- Performance optimization
- Backup strategy
- Deployment configuration

---

## 35. Testing Priorities

Automated tests should verify that:

1. A normal user cannot access Super Admin routes.
2. A suspended user cannot log in.
3. Staff cannot access another business's records.
4. Staff cannot access an unauthorized branch.
5. Staff cannot perform actions without permission.
6. A suspended business cannot create repair jobs.
7. A business cannot exceed subscription limits.
8. Repair job numbers are unique within a business.
9. Public tracking tokens do not expose database IDs.
10. Every repair status change creates history.
11. Device credentials are encrypted.
12. Inventory usage creates a stock movement.
13. Payments update invoice balances correctly.
14. Refunds do not delete original payment records.
15. Financial and stock actions create audit logs.

---

## 36. Security Requirements

- Laravel CSRF protection
- Secure session authentication
- Email verification
- Strong password requirements
- Role and permission checks
- Business access checks
- Branch access checks
- Subscription feature checks
- Encrypted device credentials
- Secure public tracking tokens
- Rate limiting
- File upload validation
- File type and file size restrictions
- Audit logs
- Session expiration
- Database backups
- Environment variable protection
- Production error reporting disabled

---

## 37. Features to Avoid in the First Release

Do not include these in the first MVP:

- Separate business databases
- Dedicated tenancy packages
- Mobile applications
- Full customer authentication
- Complex accounting ledgers
- WhatsApp automation
- AI fault diagnosis
- Custom domains
- Multiple currencies
- Online appointment booking
- Advanced tax engines
- White-label deployment
- Complex inter-branch transfers

These features may be added after the repair workflow and business operations are stable.

---

## 38. First Coding Target

The first development target should be:

```text
Laravel Setup
    ↓
Inertia + Vue + TypeScript Setup
    ↓
TailAdmin Layout Integration
    ↓
Authentication
    ↓
Super Admin Access
    ↓
Business Creation
    ↓
Business Owner Access
    ↓
Branch Management
    ↓
Staff Management
    ↓
Roles and Permissions
```

Customers, devices, and repair jobs should be developed only after this foundation is complete and tested.

---

## 39. Final Product Principle

The application should remain easy for small repair shops while supporting larger businesses with branches, staff roles, subscriptions, inventory, and reports.

The repair job workflow is the main product.

Every additional module should make repair operations easier without creating unnecessary complexity.
