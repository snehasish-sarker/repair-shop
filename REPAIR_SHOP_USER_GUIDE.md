# Repair Shop SaaS — User Guide

**Document purpose:** Practical operating manual for platform administrators, repair-shop owners, managers, and staff.

**Project state represented:** Completed first-version application plus the agreed post-audit corrections as of July 18, 2026.

---

## 1. About the System

Repair Shop SaaS is a multi-business repair management system with two separate areas:

- **Admin Panel** — used by the SaaS/platform administrator.
- **Business Console** — used by each repair shop owner and authorized staff.

The system helps a repair business manage:

- business staff and permissions;
- customers and customer devices;
- repair services and repair jobs;
- inventory items and stock movements;
- suppliers and inventory purchases;
- invoices and payments;
- expenses;
- cash-register sessions;
- dashboard summaries and reports;
- business profile settings;
- subscription plans, limits, and feature access.

Each repair shop can see only its own records.

---

## 2. User Types

### 2.1 Platform Administrator

The platform administrator manages the complete SaaS platform.

Main responsibilities:

- create and manage businesses;
- create and manage business owners;
- manage the global permission catalogue;
- create subscription plans;
- assign subscriptions to businesses;
- activate, suspend, or deactivate accounts when required.

Admin login page:

```text
/admin/login
```

### 2.2 Business Owner

A business owner controls one repair-shop account.

The owner:

- can access every allowed business module;
- bypasses staff permission checks;
- creates roles and assigns permissions;
- creates staff accounts;
- manages business settings;
- is still limited by the assigned subscription plan.

Business login page:

```text
/business/login
```

### 2.3 Business Staff

A staff member can use only the modules and actions granted through their assigned role.

Examples:

- a technician may access customers, devices, and repair jobs;
- an inventory manager may access inventory, suppliers, and purchases;
- an accountant may access invoices, expenses, cash register, and reports.

A staff account belongs to one business and cannot access another business's information.

---

## 3. Recommended First-Time Setup Order

For a new installation or new repair-shop account, use this order.

### Platform administrator

1. Log in to the Admin Panel.
2. Create the business.
3. Create or assign the business owner.
4. Create a subscription plan if one does not already exist.
5. Assign an active subscription to the business.
6. Confirm the plan limits and enabled features.

### Business owner

1. Log in to the Business Console.
2. Open **Business Settings** and confirm the business details.
3. Create business roles.
4. Create staff accounts and assign roles.
5. Create the service catalogue.
6. Add customers.
7. Add customer devices.
8. Add suppliers and inventory items if inventory is enabled.
9. Open the cash register before recording cash payments or cash expenses.
10. Begin creating repair jobs.

---

# Part I — Admin Panel

## 4. Admin Dashboard

The Admin Dashboard provides a platform-level overview.

Depending on the current dashboard configuration, it may summarize:

- total businesses;
- active or inactive businesses;
- owner accounts;
- subscription plans;
- assigned subscriptions.

Use the dashboard to identify accounts that need attention before opening a specific management page.

---

## 5. Managing Businesses

Open **Businesses** from the Admin sidebar.

### Create a business

1. Select **Add Business** or **Create Business**.
2. Enter the business name.
3. Enter contact information such as email and phone.
4. Enter the business address.
5. Select the business currency.
6. Set the account status.
7. Save the business.

### Edit a business

Use **Edit** to change:

- business name;
- email or phone;
- address;
- currency;
- account status.

### Business status

An inactive or suspended business cannot use normal Business Console operations.

Changing business status is separate from subscription status.

---

## 6. Managing Business Owners

Open **Business Owners**.

### Create an owner

1. Select **Add Business Owner**.
2. Enter the owner's name.
3. Enter a unique email address.
4. Enter a phone number when available.
5. Set a password.
6. Select the assigned business.
7. Set the owner account status.
8. Save.

An owner should be assigned to the correct business before login.

### Edit an owner

Use the edit page to update:

- owner name;
- email;
- phone;
- assigned business;
- password when needed;
- account status.

Do not assign the same owner to the wrong business. Owner access is business-specific.

---

## 7. Managing the Permission Catalogue

Open **Permissions**.

Permissions are global action names used by business roles.

Examples:

```text
customers.view
customers.create
repair_jobs.update
inventory.adjust
purchases.view
invoices.update
cash_register.open
reports.view
```

Normally, use the permissions provided by the system seeder. Add or rename permissions only when the application code is updated to use the same permission name.

A permission existing in the Admin Panel does not automatically enable a feature in a subscription plan.

---

## 8. Managing Subscription Plans

Open **Subscription Plans**.

A plan can contain:

- name and description;
- price;
- validity period in days;
- maximum staff count;
- maximum monthly repair jobs;
- maximum inventory items;
- maximum branches metadata;
- enabled features;
- status and display order.

### Main currently enforced limits

- **Maximum staff** — prevents creating additional staff after the limit is reached.
- **Maximum monthly repairs** — prevents creating additional repair jobs during the current month after the limit is reached.
- **Maximum inventory items** — prevents creating additional inventory items after the limit is reached.

A null or unlimited value may mean no limit, depending on how the plan is configured.

### Main currently enforced feature flags

- `inventory`
- `suppliers`
- `purchases`
- `advanced_reports`

Other feature labels may exist in a plan but may not yet have a complete operational module.

### Plan status

Only active plans should normally be assigned for current use.

---

## 9. Managing Business Subscriptions

Open **Business Subscriptions**.

### Assign a subscription

1. Select **Add Business Subscription**.
2. Choose the business.
3. Choose the subscription plan.
4. Confirm the copied plan name, price, limits, and features.
5. Set the start date.
6. Set the end date or validity period.
7. Set the subscription status to active.
8. Add notes when necessary.
9. Save.

The assigned subscription stores a snapshot of the plan details. Editing the plan later may not automatically rewrite every existing subscription record.

### Active subscription requirements

A subscription is treated as active when:

- its status is active;
- its start date is empty or not in the future;
- its end date is empty or not expired.

### Expired or missing subscription behavior

A business without a valid active subscription can still access:

- Dashboard;
- Business Settings;
- Logout.

Operational modules are blocked until the business receives a valid active subscription.

---

# Part II — Business Console

## 10. Business Dashboard

The Dashboard is the main overview page.

It may show:

- business and subscription details;
- staff and plan usage;
- customer, device, and repair totals;
- repair-job status totals;
- today's or monthly financial totals;
- open cash-register information;
- recent repair jobs;
- recent invoices;
- multi-month financial trends.

Use it to review the current business situation before entering individual modules.

The Dashboard remains available even if the subscription has expired, allowing the owner to review subscription information.

---

## 11. Business Settings

Only the business owner should normally manage Business Settings.

Open **Business Settings** to update:

- business name;
- business email;
- phone number;
- address;
- currency;
- logo.

### Logo handling

Uploading a new logo replaces the previous stored logo when the update succeeds.

Use a clear business logo with a reasonable file size.

### Currency

The selected currency is used when displaying amounts in the Business Console.

Changing currency does not convert historical amounts. It changes the currency label used by the business.

---

## 12. Roles and Permissions

Open **Roles**.

Roles define what staff members can do.

### Create a role

1. Select **Add Role**.
2. Enter a clear role name, such as:
   - Technician
   - Inventory Manager
   - Cashier
   - Accountant
   - Supervisor
3. Select the required permissions.
4. Save.

### Edit a role

Use **Edit** to change the role name or assigned permissions.

Changes affect staff members currently assigned to that role.

### Recommended permission practice

Grant only the permissions needed for the employee's work.

For example, a technician may need:

```text
customers.view
devices.view
repair_jobs.view
repair_jobs.update
```

An inventory manager may need:

```text
inventory.view
inventory.create
inventory.update
inventory.adjust
suppliers.view
purchases.view
purchases.create
purchases.update
```

The owner does not depend on role permissions for normal business access.

---

## 13. Staff Accounts

Open **Staff**.

### Create a staff member

1. Select **Add Staff**.
2. Enter the staff member's name.
3. Enter a unique email.
4. Enter the phone number when available.
5. Enter and confirm the password.
6. Select a role.
7. Set the account as active.
8. Save.

### Subscription staff limit

The system checks the business subscription before creating a new staff member.

When the maximum staff limit has been reached, the owner must:

- deactivate or remove an unnecessary staff account when appropriate; or
- obtain a subscription with a higher staff limit.

### Edit staff

Use **Edit** to change:

- name;
- email;
- phone;
- role;
- active status;
- password when required.

Updating an existing staff member does not consume another subscription slot.

### Disable access

Set the staff member to inactive when they should no longer log in.

---

## 14. Customers

Open **Customers**.

### Create a customer

1. Select **Add Customer**.
2. Enter the customer's name.
3. Enter phone and/or email.
4. Enter the address when needed.
5. Add notes when useful.
6. Set the customer status.
7. Save.

Use accurate contact information so the shop can communicate repair progress and payment details.

### Edit a customer

Customer contact information and notes can be updated later.

### Customer status

Inactive customers remain in historical records but may not appear in all new-record selection lists.

---

## 15. Devices

Open **Devices**.

Each device belongs to a customer.

### Create a device

1. Select **Add Device**.
2. Select the customer.
3. Enter the device type.
4. Enter the brand and model.
5. Enter the serial number or IMEI when applicable.
6. Add device notes.
7. Set the device status.
8. Save.

Examples of device types:

- smartphone;
- laptop;
- tablet;
- desktop computer;
- game console;
- appliance;
- other repairable equipment.

Use serial number or IMEI information whenever possible to reduce identification mistakes.

---

## 16. Service Catalogue

Open **Services**.

The service catalogue contains reusable repair-service definitions.

### Create a service

1. Select **Add Service**.
2. Enter the service name.
3. Enter a service code when used by the business.
4. Enter a description.
5. Enter the default price.
6. Set the service as active.
7. Save.

Examples:

- Device inspection
- Screen replacement labor
- Battery replacement labor
- Software installation
- Data recovery assessment

The default price can be used when adding the service to a repair job, but the actual job price can be adjusted where the interface permits.

---

## 17. Repair Jobs

Open **Repair Jobs**.

A repair job connects:

- one customer;
- one of that customer's devices;
- an optional assigned staff member;
- repair status and priority;
- issue, diagnosis, notes, costs, services, and parts.

### Create a repair job

1. Select **Create Repair Job**.
2. Select the customer.
3. Select a device belonging to that customer.
4. Assign a staff member when appropriate.
5. Select status and priority.
6. Enter the reported issue.
7. Enter diagnosis or work notes when already known.
8. Enter estimated cost if available.
9. Enter the expected completion date/time if available.
10. Save.

The system generates a unique repair job number.

### Subscription monthly repair limit

Creating a new repair job counts toward the current month's plan limit.

Editing an existing job does not create another monthly usage entry.

### Repair statuses

Available statuses are:

- **Pending** — job received but work has not started.
- **Diagnosing** — issue is being inspected.
- **Waiting for approval** — diagnosis or estimate is waiting for customer approval.
- **Approved** — customer has approved the work.
- **In progress** — repair work is underway.
- **Waiting for parts** — work is paused until required parts arrive.
- **Completed** — repair work is complete.
- **Delivered** — device has been returned to the customer.
- **Cancelled** — repair job will not continue.

### Repair priorities

- Low
- Normal
- High
- Urgent

Use urgent only for genuinely time-sensitive work.

### Lifecycle timestamps

The system records relevant timestamps when statuses reach stages such as:

- started;
- completed;
- delivered.

### Editing a repair job

The edit page is also the main workspace for:

- updating diagnosis and work notes;
- changing status or priority;
- adding repair services;
- adding inventory parts;
- reviewing service and part totals.

---

## 18. Repair-Job Services

Open a repair job's edit page and use the services section.

### Add a service

1. Select an active service.
2. Confirm or change the description.
3. Enter quantity.
4. Confirm or change unit price.
5. Enter any discount.
6. Add notes if necessary.
7. Save.

The system calculates:

- subtotal;
- discount;
- total amount.

Services may be edited or removed while the related workflow allows it.

---

## 19. Inventory Items

Inventory access requires the `inventory` subscription feature.

Open **Inventory Items**.

### Create an inventory item

1. Select **Add Inventory Item**.
2. Enter the item name.
3. Enter SKU and/or barcode.
4. Enter category and brand.
5. Enter the unit, such as piece, set, meter, or box.
6. Enter cost price.
7. Enter selling price.
8. Enter opening quantity.
9. Enter reorder level.
10. Set item status.
11. Save.

If opening quantity is greater than zero, the system creates an opening-stock movement.

### Subscription inventory-item limit

The system checks the subscription before creating a new inventory item.

Updating an existing item does not consume another item slot.

### Stock indicators

- **In stock** — quantity is greater than zero.
- **Low stock** — quantity is at or below the reorder level.
- **Out of stock** — quantity is zero or below.

### Edit an item

The standard edit form does not directly rewrite stock history. Use stock adjustment for quantity corrections.

---

## 20. Stock Adjustments and Movement History

From Inventory, open an item's movement or adjustment action.

### Adjust stock

Use stock adjustment for situations such as:

- physical count correction;
- damaged stock;
- lost stock;
- unrecorded stock receipt;
- other approved correction.

Enter:

- adjustment direction or quantity change;
- reason;
- notes when needed;
- date/time when supported.

Never change stock without a clear reason.

### Movement types

The system can record movement types including:

- opening stock;
- stock in;
- stock out;
- adjustment in;
- adjustment out;
- purchase;
- purchase return;
- repair usage;
- repair return.

Movement history should be treated as an audit trail.

---

## 21. Repair-Job Parts

Repair parts are managed from the repair job edit page.

### Add a part

1. Open the repair job.
2. Find the parts section.
3. Select an active inventory item.
4. Enter the quantity used.
5. Confirm cost and selling price.
6. Enter discount if applicable.
7. Add notes.
8. Save.

The system reduces inventory and records a **repair usage** movement.

### Update a part

Changing the quantity adjusts stock by the difference.

### Remove a part

Removing a part returns its quantity to inventory and records a **repair return** movement.

### Important stock rule

Do not use more quantity than is available. The system should reject insufficient-stock operations.

---

## 22. Suppliers

Supplier access requires the `suppliers` subscription feature.

Open **Suppliers**.

### Create a supplier

Enter:

- supplier name;
- contact person;
- email;
- phone;
- address;
- notes;
- status.

Use active suppliers for new purchases.

Historical purchases remain connected to their supplier even if the supplier later becomes inactive.

---

## 23. Inventory Purchases

Purchase access requires the `purchases` subscription feature.

Staff also need the appropriate `purchases.*` permissions.

### Purchase statuses

- **Draft** — purchase is being prepared.
- **Ordered** — order has been placed.
- **Partially received** — only part of the order has arrived.
- **Received** — all expected stock has been received.
- **Cancelled** — purchase was cancelled before receiving stock.

### Create a purchase

1. Open **Inventory Purchases**.
2. Select **Create Purchase**.
3. Select an active supplier.
4. Enter purchase date and reference information.
5. Enter shipping, tax, discount, or notes when applicable.
6. Save the draft purchase.

### Add purchase items

From the purchase edit page:

1. Select an inventory item.
2. Enter ordered quantity.
3. Enter unit cost.
4. Add discount/tax details when available.
5. Save the item.

The purchase totals update based on its items and additional costs.

### Receive inventory

1. Open the purchase edit page.
2. Go to the receiving section.
3. Enter the quantity received for each selected item.
4. Add receiving notes when necessary.
5. Select **Receive Inventory**.

The system:

- increases inventory quantity;
- updates received quantities;
- creates purchase inventory movements;
- changes the purchase to partially received or received.

Partial receiving is supported.

### Cancel a purchase

A purchase can normally be cancelled only while it is draft or ordered and before any stock has been received.

A purchase containing received stock cannot be cancelled through the normal cancellation action.

---

## 24. Invoices

Open **Invoices**.

### Invoice statuses

- **Draft** — editable invoice not yet issued.
- **Issued** — finalized and ready for payment.
- **Partially paid** — some payment has been recorded.
- **Paid** — balance is fully paid.
- **Void** — invoice has been cancelled/voided.

### Create a draft invoice

1. Select **Create Invoice**.
2. Select the related customer and repair job where applicable.
3. Enter invoice date and due date.
4. Enter notes, terms, tax, or discount details when supported.
5. Save.

### Add invoice items

While the invoice is draft:

1. Open the invoice edit page.
2. Add an item or service description.
3. Enter quantity.
4. Enter unit price.
5. Enter discount or tax values when available.
6. Save.

The system recalculates invoice totals.

### Issue an invoice

Select **Issue Invoice** only after checking:

- customer;
- invoice items;
- prices;
- tax and discounts;
- total amount;
- due date.

Issued invoices cannot be edited in the same way as drafts.

### Record a payment

Payments can use:

- cash;
- card;
- bank transfer;
- mobile banking;
- cheque;
- other.

Enter:

- payment method;
- amount;
- payment date/time;
- transaction reference when applicable;
- notes.

The system updates paid amount, balance due, and invoice status.

### Cash payment rule

An open cash-register session is required before recording a cash invoice payment.

Non-cash payments do not require an open cash register.

### Void a payment

Use the payment void action and enter a clear void reason.

Voiding a payment:

- marks the payment as voided;
- recalculates invoice totals and balance;
- reverses the linked cash-register transaction when the payment was cash.

Do not delete payment history manually.

### Void an invoice

Use the invoice void action only when the invoice should no longer be collectible.

Always record an appropriate reason when requested.

---

## 25. Expense Categories

Open **Expense Categories**.

Create categories before recording expenses.

Examples:

- Rent
- Utilities
- Salaries
- Transport
- Equipment
- Office supplies
- Maintenance
- Marketing

Categories help organize reports and expense searches.

An active category is normally required for a new expense.

---

## 26. Expenses

Open **Expenses**.

### Record an expense

1. Select **Record Expense**.
2. Select an active expense category.
3. Enter title or description.
4. Enter amount.
5. Select payment method.
6. Enter expense date/time.
7. Enter reference and notes when applicable.
8. Upload a receipt when supported.
9. Save.

### Payment methods

- Cash
- Card
- Bank transfer
- Mobile banking
- Cheque
- Other

### Cash expense rule

An open cash-register session is required for cash expenses that are synchronized with the cash register.

The expense creates a cash-out transaction.

### Edit an expense

Recorded expenses may be editable according to their current status and system rules.

Changing a cash expense may also update its linked cash-register transaction.

### Void an expense

Use the expense void action instead of deleting financial history.

Voiding a cash expense also voids or reverses the related cash-register transaction.

### Receipts

Uploaded receipts should be readable and related only to the recorded expense.

---

## 27. Cash Register

Open **Cash Register**.

The cash register tracks physical cash during an open session.

Only one open session should exist for a business at a time.

### Open the register

1. Select **Open Register**.
2. Enter the opening balance.
3. Enter the opening date/time.
4. Add opening notes when needed.
5. Confirm.

Opening balance cannot be negative, and the opening time cannot be in the future.

### Transactions recorded automatically

The cash register can receive automatic entries from:

- cash invoice payments — cash in;
- cash expenses — cash out.

### Record a manual transaction

Use manual transactions for approved cash movement not already represented by an invoice payment or expense.

Enter:

- cash in or cash out;
- amount;
- description;
- reference;
- date/time;
- notes.

Avoid duplicating a payment or expense with a manual transaction.

### Expected balance

The expected closing balance is calculated from:

```text
Opening balance + recorded cash in - recorded cash out
```

Voided transactions are excluded from active totals.

### Close the register

1. Count the actual physical cash.
2. Select **Close Register**.
3. Enter the actual closing balance.
4. Enter the closing time.
5. Add closing notes.
6. Confirm.

The system calculates the closing variance:

```text
Actual closing balance - expected closing balance
```

A positive variance means more physical cash than expected. A negative variance means less cash than expected.

### Void a cash-register transaction

Use the void action and record a reason.

Do not void an automatically linked invoice or expense transaction independently when the correct business action is to void the original payment or expense.

---

## 28. Reports

Reports access requires:

- the `advanced_reports` subscription feature;
- the `reports.view` permission for staff.

The Reports page may provide date-filtered summaries for:

- repair performance;
- invoices and payments;
- revenue;
- expenses;
- cash movement;
- inventory or operational totals.

### Using report filters

1. Choose a valid start date.
2. Choose an end date.
3. Apply filters.
4. Review totals and charts.

Use matching periods when comparing reports.

Report data is only as accurate as the underlying repair, invoice, payment, expense, and cash-register records.

---

# Part III — Permissions and Subscription Behavior

## 29. Permission Groups

The system includes permission groups such as:

- `dashboard.*`
- `roles.*`
- `staff.*`
- `customers.*`
- `devices.*`
- `services.*`
- `repair_jobs.*`
- `inventory.*`
- `suppliers.*`
- `purchases.*`
- `payments.*`
- `invoices.*`
- `expenses.*`
- `cash_register.*`
- `reports.*`
- `business_settings.*`
- `subscription.*`

The most common actions are:

- `view`
- `create`
- `update`
- `delete`

Some modules have special actions such as:

- `inventory.adjust`
- `cash_register.open`
- `cash_register.close`
- `cash_register.create_transaction`
- `cash_register.void_transaction`
- `reports.export`

### Owner behavior

The owner bypasses normal business permission checks but does not bypass subscription restrictions.

### Staff behavior

Staff need both:

- an active account and business;
- the required role permission.

For plan-gated modules, the business subscription must also include the feature.

---

## 30. What Happens When Access Is Denied

Access may be denied because:

- the user account is inactive;
- the business is inactive;
- the subscription is missing, expired, inactive, or not yet started;
- the subscription feature is disabled;
- a plan limit has been reached;
- the staff role lacks permission;
- the selected record belongs to another business;
- the requested operation is not valid for the record's current status.

Owners should check the Dashboard and Business Settings first, then contact the platform administrator about subscription problems.

Staff should ask the business owner to review their assigned role.

---

# Part IV — Daily Operating Workflows

## 31. Recommended Daily Opening Routine

1. Log in.
2. Review the Dashboard.
3. Open the Cash Register with the counted opening balance.
4. Review pending and urgent repair jobs.
5. Check jobs waiting for parts.
6. Review low-stock and out-of-stock inventory.
7. Review purchases expected for receiving.
8. Begin normal repair operations.

---

## 32. Recommended Repair Intake Workflow

1. Search for the customer.
2. Create the customer if not found.
3. Select or create the customer's device.
4. Create a repair job.
5. Record the reported issue accurately.
6. Assign a technician when appropriate.
7. Set priority.
8. Diagnose the device.
9. Update status to waiting for approval when an estimate must be approved.
10. Add approved services and parts.
11. Update status during work.
12. Mark completed when finished.
13. Create and issue an invoice.
14. Record payment.
15. Mark the repair job delivered when the customer receives the device.

---

## 33. Recommended Inventory Replenishment Workflow

1. Review low-stock items.
2. Confirm or add the supplier.
3. Create a draft purchase.
4. Add all ordered items and quantities.
5. Change or maintain the appropriate purchase status.
6. When stock arrives, open the receiving section.
7. Record only the quantity actually received.
8. Confirm inventory quantities and movement history.
9. Keep partially received purchases open until remaining stock arrives.

---

## 34. Recommended End-of-Day Routine

1. Confirm all cash invoice payments were recorded.
2. Confirm all cash expenses were recorded.
3. Review manual cash transactions.
4. Count physical cash.
5. Close the cash register with the actual balance.
6. Investigate any closing variance.
7. Review completed but undelivered repair jobs.
8. Review unpaid or partially paid invoices.
9. Review the Dashboard or Reports.
10. Log out.

---

# Part V — Data Quality and Safety

## 35. Important Operating Rules

- Never share passwords between users.
- Give each staff member their own account.
- Deactivate departed staff immediately.
- Use roles based on job responsibility.
- Do not grant unnecessary delete or void permissions.
- Search before creating duplicate customers, devices, suppliers, or inventory items.
- Use serial number or IMEI when available.
- Use stock adjustments instead of editing database quantities.
- Receive only stock that physically arrived.
- Use void actions instead of deleting financial history.
- Open the cash register before cash payments or cash expenses.
- Record clear reasons for adjustments, cancellation, and voiding.
- Close the register after counting actual cash.
- Keep receipt files readable.
- Confirm dates, totals, and customer details before issuing an invoice.
- Do not edit application database records manually during normal operations.

---

## 36. Search and Filters

Most list pages include filters such as:

- search text;
- status;
- date range;
- customer;
- assigned staff;
- priority;
- category;
- stock condition;
- results per page.

Use filters instead of creating duplicate records when an item seems missing.

Clear filters when a record does not appear as expected.

---

## 37. Common Problems and Solutions

### Cannot log in

Check:

- correct Admin or Business login URL;
- email and password;
- user account status;
- business status;
- assigned business.

### Dashboard works but modules are blocked

The subscription is likely missing, inactive, not started, or expired.

The Dashboard, Settings, and Logout remain accessible intentionally.

### A menu is missing for staff

The staff role probably lacks the required permission.

The owner should edit the role and confirm the exact permission.

### Inventory, Suppliers, Purchases, or Reports are blocked

The current subscription plan may not include the required feature.

### Cannot create more staff

The plan's maximum staff limit has been reached.

### Cannot create another repair job

The plan's monthly repair limit has been reached.

### Cannot create another inventory item

The plan's inventory-item limit has been reached.

### Cannot record a cash payment

Open the cash register first. Also ensure the payment time is not before the register opening time.

### Cannot record a cash expense

Open the cash register first.

### Cannot cancel a purchase

The purchase may already contain received stock or may be in a non-cancellable status.

### Cannot use a repair part

The selected inventory item may not have enough stock or may be inactive.

### Cannot edit an invoice

The invoice may already be issued, paid, or voided. Draft invoices are the normal editable state.

### Totals look wrong

Review:

- quantities;
- unit prices;
- discounts;
- taxes;
- voided payments;
- voided expenses;
- cash-register transaction status.

Do not correct totals directly in the database. Correct the source transaction through the interface.

---

## 38. When to Contact the Platform Administrator

Contact the platform administrator when:

- the business account is inactive;
- the subscription is missing or expired;
- a plan feature is unavailable;
- a plan limit needs increasing;
- the owner account is locked or incorrectly assigned;
- a global permission is missing from the catalogue;
- the application shows a server error;
- file uploads or storage links do not work;
- background processing or email delivery is unavailable.

---

# Part VI — Quick Reference

## 39. Admin Quick Checklist

- Business created
- Owner assigned
- Plan active
- Subscription active
- Start/end dates correct
- Plan features correct
- Plan limits correct

## 40. Business Owner Quick Checklist

- Business settings completed
- Roles created
- Staff accounts assigned
- Service catalogue ready
- Expense categories ready
- Suppliers ready when needed
- Inventory loaded when enabled
- Cash register opened for cash operations

## 41. Repair Job Quick Checklist

- Correct customer
- Correct device
- Reported issue recorded
- Priority selected
- Technician assigned when needed
- Diagnosis updated
- Approval status updated
- Services added
- Parts added
- Job completed
- Invoice issued
- Payment recorded
- Device delivered

## 42. Cash Register Quick Checklist

- Opening cash counted
- Register opened
- Cash payments recorded
- Cash expenses recorded
- Manual entries explained
- Physical closing cash counted
- Register closed
- Variance reviewed

---

# Part VII — AI Handoff Summary

The following summary can be pasted with this guide into a new ChatGPT conversation:

```text
This is a multi-tenant Repair Shop SaaS application with an Admin Panel and a Business Console.

Admin users manage businesses, business owners, permissions, subscription plans, and business subscriptions.

Business owners and staff manage roles, staff, customers, devices, services, repair jobs, repair-job services, inventory, stock movements, repair parts, suppliers, purchases, purchase receiving, invoices, payments, expenses, cash register, reports, and settings.

Owners bypass staff permissions. Staff access depends on their Spatie role permissions. Each business-owned record is isolated by business_id.

Operational business routes require an active subscription. Dashboard, Business Settings, and Logout remain accessible without an active subscription. Subscription feature middleware currently gates inventory, suppliers, purchases, and advanced reports. Plan limits currently enforce maximum staff, monthly repair jobs, and inventory items.

Cash invoice payments and cash expenses require an open cash-register session. Financial history should be voided rather than deleted. Purchase receiving increases inventory and creates movement records. Repair parts deduct stock and return it when removed.

Use the accompanying REPAIR_SHOP_DEVELOPER_GUIDE.md for technical architecture and coding rules. Use this file for user-facing workflows and expected system behavior.
```

---

## 43. Scope Notes

This guide describes the current first-version application.

The following are not complete end-user modules in this version:

- branch management;
- customer login or public repair tracking;
- estimates/quotations as a separate module;
- warranty management;
- SMS notifications;
- automatic subscription billing;
- support tickets;
- audit log UI;
- third-party API access;
- general data-export UI.

Some of these names may appear as subscription metadata for future development.

---

**End of user guide.**
