# Medical Store Management System Documentation

## 1. Project Overview

The Medical Store Management System is a PHP and MySQL web application for managing pharmacy operations. It helps a medical store owner manage store profile details, medicines, batch-wise stock, expiry tracking, sales billing, reports, password management, and database backups.

The system is designed as a basic multi-store application. Each user belongs to a store through `store_id`, and store-specific data such as medicines, batches, and sales is filtered by the logged-in user's store.

## 2. Technology Stack

- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL / MariaDB
- Server Environment: XAMPP
- Database library: MySQLi
- Authentication: PHP sessions
- Password security: `password_hash()` and `password_verify()`

## 3. Project Location

Project folder:

```text
C:\xampp\htdocs\medical_store
```

Main local URL:

```text
http://localhost/medical_store/login.php
```

Default login:

```text
Username: admin
Password: admin123
```

## 4. Main Features

The website currently includes:

- Store registration
- User login and logout
- Multi-store data separation using `store_id`
- Dashboard with stock and sales summary
- Store profile management
- Medicine add, list, search, and edit
- Batch add, list, search, stock status, and edit
- New sale / billing
- Server-side stock validation during sale
- Sale list and bill print view
- Sales report with date filter
- Low stock and out-of-stock report
- Near-expiry and expired stock report
- Change password page
- Database backup page
- CSRF protection on important forms
- Print-friendly bill layout

## 5. Folder Structure

```text
medical_store/
  auth.php
  config_master.php
  footer.php
  header.php
  index.php
  login.php
  logout.php
  register.php
  setup.sql
  WEBSITE_DOCUMENTATION.md

  db_backups/
    medical_store_master_broken_20260626_1018.zip

  modules/
    batches/
      add.php
      edit.php
      list.php

    medicines/
      add.php
      edit.php
      list.php

    reports/
      low_stock.php
      near_expiry.php
      sales.php

    sales/
      fetch_batches.php
      list.php
      new.php
      save_sale.php
      view.php

    settings/
      backup.php
      change_password.php
      store.php
```

## 6. Important Files

### `config_master.php`

Contains database connection settings.

Current database:

```text
medical_store_master
```

Default XAMPP connection:

```text
Host: localhost
User: root
Password: empty
```

### `auth.php`

Protects private pages. It checks that:

- `$_SESSION['user_id']` exists
- `$_SESSION['store_id']` exists

If the user is not logged in, it redirects to:

```text
/medical_store/login.php
```

It also creates and validates CSRF tokens.

### `header.php`

Contains the common page header, navigation menu, shared CSS, and helper function:

```php
app_url()
```

This helper creates correct links from both root pages and module pages.

### `footer.php`

Closes the common page layout.

### `setup.sql`

Creates the database schema and inserts a demo store plus default admin user.

## 7. Database Design

Database name:

```text
medical_store_master
```

### 7.1 `stores`

Stores medical store profile details.

Important columns:

- `id`
- `store_name`
- `owner_name`
- `drug_license_no`
- `gst_no`
- `address`
- `city`
- `state`
- `mobile`
- `email`
- `created_at`

Used by:

- Store Profile page
- Bill print page
- User/store relation

### 7.2 `users`

Stores login users.

Important columns:

- `id`
- `store_id`
- `username`
- `password`
- `role`
- `created_at`

Notes:

- Passwords are stored as hashes.
- `store_id` connects the user to one store.
- Current role default is `owner`.

### 7.3 `medicines`

Stores medicine master records.

Important columns:

- `id`
- `store_id`
- `name`
- `company`
- `type`
- `mrp`
- `barcode`
- `created_at`

Each medicine belongs to one store.

### 7.4 `batches`

Stores batch-wise stock.

Important columns:

- `id`
- `store_id`
- `medicine_id`
- `batch_no`
- `expiry_date`
- `quantity`
- `purchase_price`
- `selling_price`
- `mrp`
- `created_at`

This table is important because pharmacy stock must be tracked by batch and expiry date.

### 7.5 `sales`

Stores sale bill headers.

Important columns:

- `id`
- `store_id`
- `bill_no`
- `customer_name`
- `bill_date`
- `total_amount`
- `created_at`

Each sale belongs to one store.

### 7.6 `sales_items`

Stores medicine items inside each sale.

Important columns:

- `id`
- `sale_id`
- `medicine_id`
- `batch_id`
- `quantity`
- `mrp`
- `selling_price`
- `amount`
- `created_at`

## 8. Multi-Store Logic

The system is multi-store because important tables contain `store_id`.

Tables using `store_id`:

- `users`
- `medicines`
- `batches`
- `sales`

When a user logs in:

1. The system verifies username and password.
2. The user's `store_id` is stored in session.
3. Pages use that `store_id` to show only that store's data.

Example:

```php
$storeId = $_SESSION['store_id'];
```

Then queries filter data:

```sql
WHERE store_id = ?
```

This prevents Store A from seeing Store B's medicines, batches, and sales.

## 9. User Flow

### 9.1 Registration Flow

1. User opens `register.php`.
2. User enters store details.
3. User enters username and password.
4. System creates a store record.
5. System creates an owner user linked to that store.
6. Password is saved using PHP password hashing.

### 9.2 Login Flow

1. User opens `login.php`.
2. User enters username and password.
3. System checks the `users` table.
4. System verifies password using `password_verify()`.
5. On success, session values are saved:

```php
$_SESSION['user_id']
$_SESSION['username']
$_SESSION['store_id']
```

6. User is redirected to the dashboard.

### 9.3 Medicine Flow

1. User goes to Medicines.
2. User adds a medicine.
3. Medicine is saved with current `store_id`.
4. User can search medicines.
5. User can edit medicine details.

### 9.4 Batch / Stock Flow

1. User goes to Batches.
2. User selects a medicine and adds batch details.
3. Batch includes quantity, expiry date, purchase price, selling price, and MRP.
4. User can search by medicine or batch number.
5. User can edit batch and stock quantity.

### 9.5 Sales / Billing Flow

1. User opens New Sale.
2. User selects medicine.
3. System fetches available batches using AJAX.
4. User selects batch and quantity.
5. System calculates item amount and bill total.
6. On save, server validates:
   - CSRF token
   - bill date
   - selected batch
   - store ownership
   - available stock
   - selling price
7. System inserts sale record.
8. System inserts sale item records.
9. System reduces batch stock.
10. User can view or print the bill.

## 10. Module Details

## 10.1 Dashboard

File:

```text
index.php
```

Shows:

- Total medicines
- Total batches
- Total stock quantity
- Today's sales
- Today's estimated profit
- This month's sales
- Expired stock count
- Near-expiry count
- Low-stock count
- Out-of-stock count

## 10.2 Store Profile

File:

```text
modules/settings/store.php
```

Used to update:

- Store name
- Owner name
- Drug license number
- GST number
- Mobile
- Email
- City
- State
- Address

These details are printed on the bill.

## 10.3 Medicines

Files:

```text
modules/medicines/add.php
modules/medicines/list.php
modules/medicines/edit.php
```

Features:

- Add medicine
- Search medicine
- View medicine list
- Edit medicine
- Store-specific filtering

Medicine fields:

- Name
- Company
- Type
- MRP
- Barcode

## 10.4 Batches / Stock

Files:

```text
modules/batches/add.php
modules/batches/list.php
modules/batches/edit.php
```

Features:

- Add batch
- Search batch
- View stock
- Edit batch and quantity
- Show status:
  - OK
  - Low stock
  - Out of stock
  - Near expiry
  - Expired

Batch fields:

- Medicine
- Batch number
- Expiry date
- Quantity
- Purchase price
- Selling price
- MRP

## 10.5 Sales

Files:

```text
modules/sales/new.php
modules/sales/fetch_batches.php
modules/sales/save_sale.php
modules/sales/list.php
modules/sales/view.php
```

Features:

- Create new sale
- Add multiple items in one bill
- Fetch available batches by medicine
- Auto calculate amount
- Save sale
- Reduce stock after sale
- View sale list
- Print bill

Important safety:

`save_sale.php` validates sale data on the server. This is important because browser-side totals can be changed by a user. The server checks the actual batch, stock, price, and total before saving.

## 10.6 Reports

### Low Stock Report

File:

```text
modules/reports/low_stock.php
```

Shows batches where quantity is less than or equal to selected threshold.

Also supports out-of-stock view using:

```text
q=0
```

### Near Expiry / Expired Report

File:

```text
modules/reports/near_expiry.php
```

Shows:

- Batches expiring in next selected days
- Expired stock

Expired view:

```text
near_expiry.php?show=expired
```

### Sales Report

File:

```text
modules/reports/sales.php
```

Shows sales by date range.

Includes:

- Total sales
- Bill count
- Profit estimate
- Sale list
- Link to bill view

## 10.7 Settings

### Change Password

File:

```text
modules/settings/change_password.php
```

Allows logged-in user to change password.

Validates:

- Current password
- New password length
- Confirm password match

### Database Backup

File:

```text
modules/settings/backup.php
```

Creates a `.sql` database backup using XAMPP `mysqldump`.

Backup folder:

```text
db_backups/
```

## 11. Bill Print Details

Bill view file:

```text
modules/sales/view.php
```

Bill includes:

- Store name
- Store address
- Mobile number
- Email
- Drug license number
- GST number
- Customer name
- Bill number
- Bill date
- Medicine name
- Batch number
- Expiry date
- Quantity
- MRP
- Selling price
- Amount
- Grand total

Print styling hides navigation and header using CSS:

```css
@media print {
    header, nav, .no-print { display: none !important; }
}
```

## 12. Security Features

Current security features:

- Login required for private pages
- Session-based authentication
- Password hashing
- CSRF token validation
- Store-specific data filtering
- Server-side stock validation
- Server-side sale total calculation
- Session regeneration after login

Important security files:

```text
auth.php
login.php
modules/sales/save_sale.php
```

## 13. Backup History

One damaged database folder backup exists:

```text
db_backups/medical_store_master_broken_20260626_1018.zip
```

This was created when the previous MariaDB/InnoDB database tables were broken. The active database was recreated using `setup.sql`.

## 14. How To Install / Reset Database

1. Start XAMPP Apache and MySQL.
2. Open phpMyAdmin or MySQL command line.
3. Import:

```text
setup.sql
```

Or from command line:

```text
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\medical_store\setup.sql
```

Then open:

```text
http://localhost/medical_store/login.php
```

Default login:

```text
admin / admin123
```

## 15. Recommended Daily Usage

For a store owner:

1. Login.
2. Update Store Profile.
3. Add medicines.
4. Add batches for medicines.
5. Use New Sale for billing.
6. Print bill if needed.
7. Check Dashboard alerts daily.
8. Check expired and near-expiry stock.
9. Check low stock before ordering.
10. Create database backup regularly.

## 16. Current Limitations

The system is useful, but it is still a growing project.

Current limitations:

- No staff/cashier account management page yet
- No role permission enforcement beyond basic `role` column
- No supplier management
- No purchase entry
- No sale return/cancel feature
- No stock adjustment history
- No audit logs
- No GST/discount fields in billing
- No pagination for large records
- No forgot password feature
- No barcode scanner workflow in billing yet
- No production deployment hardening

## 17. Future Improvement Roadmap

Recommended next updates:

1. Supplier management
2. Purchase invoice entry
3. Sale return / cancel with stock restore
4. Staff users under one store
5. Role permissions for owner and cashier
6. GST and discount in billing
7. Barcode search in billing
8. Stock adjustment history
9. Audit log for important actions
10. Pagination and sorting in all lists
11. Better UI with sidebar layout
12. Export reports to PDF/Excel
13. Email or WhatsApp bill sharing
14. Automatic daily backup
15. Deployment-ready security configuration

## 18. Testing Checklist

After any update, test:

- Login works
- Logout works
- Dashboard loads
- Store profile saves
- Medicine add works
- Medicine edit works
- Batch add works
- Batch edit works
- New sale saves
- Stock reduces after sale
- Sale bill opens
- Bill print works
- Low stock report opens
- Near-expiry report opens
- Expired stock report opens
- Sales report opens
- Change password works
- Backup page creates SQL file

## 19. Known Good Local Environment

The project was checked with:

- XAMPP Apache
- PHP 8.2.x
- MariaDB 10.4.x
- Database: `medical_store_master`

PHP syntax check command:

```text
C:\xampp\php\php.exe -l path\to\file.php
```

MySQL connection check:

```text
C:\xampp\mysql\bin\mysql.exe -u root -e "SELECT 1 AS ok"
```

## 20. Summary

This website is a multi-store medical store management system. It supports store-specific medicines, batch-wise stock, expiry tracking, sales billing, reports, store profile, password change, and backups.

The project is now a strong base for real pharmacy software. The next biggest improvements should be supplier/purchase management, staff roles, sale returns, GST/discount support, and barcode-based billing.

## Commercial Pharmacy ERP Upgrade Addendum

Update date: 03 July 2026

The application has been upgraded from a basic medical store system into a broader pharmacy ERP while preserving existing authentication, sessions, CSRF protection, sidebar, navbar, dashboard, reports, dark mode, and DataTables behavior.

### Implemented ERP Modules

- Supplier Management: list, add, edit, profile view, soft delete, duplicate checking, purchase history, outstanding balance, last purchase date, status filters, DataTables export, print, and store ownership validation.
- Purchase Management: list, new purchase, transactional save, view, metadata edit, soft delete with stock reversal, print, purchase return placeholder, purchase reports, medicine auto-create, batch create/update, stock increase, GST, discount, taxable amount, tax amount, round off, and grand total.
- Customer Management: list, add, edit, profile view, soft delete, search, sales history, outstanding balance, credit fields, responsive UI, and credit sales placeholder.
- GST Billing: customer selection, GST number, HSN, GST %, discount %, taxable amount, tax amount, CGST, SGST, IGST, round off, and grand total.
- Medicine Master: HSN code and GST percentage fields added to add, edit, and list screens.

### Files Added

- `modules/suppliers/list.php`, `add.php`, `edit.php`, `view.php`, `delete.php`, `_form.php`
- `modules/customers/list.php`, `add.php`, `edit.php`, `view.php`, `delete.php`, `_form.php`
- `modules/purchases/list.php`, `new.php`, `save.php`, `view.php`, `edit.php`, `delete.php`, `print.php`, `return.php`, `reports.php`
- `modules/erp_helpers.php`
- `migrations/20260703_commercial_pharmacy_erp.sql`

### Files Modified

- `sidebar.php`
- `modules/sales/new.php`
- `modules/sales/save_sale.php`
- `modules/sales/view.php`
- `modules/sales/fetch_batches.php`
- `modules/medicines/add.php`
- `modules/medicines/edit.php`
- `modules/medicines/list.php`

### Database Changes

- New tables: `suppliers`, `customers`, `purchases`, `purchase_items`
- Medicine GST fields: `hsn_code`, `gst_percent`
- Sales GST fields: `customer_id`, `gst_number`, `subtotal`, `discount_amount`, `taxable_amount`, `tax_amount`, `round_off`, `grand_total`
- Sales item GST fields: `hsn_code`, `gst_percent`, `discount_percent`, `taxable_amount`, `tax_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`
- Added store-scoped indexes, lookup indexes, purchase date indexes, and foreign keys.

### New Routes

- Supplier List: `modules/suppliers/list.php`
- Add Supplier: `modules/suppliers/add.php`
- Customer List: `modules/customers/list.php`
- Add Customer: `modules/customers/add.php`
- Purchase List: `modules/purchases/list.php`
- New Purchase: `modules/purchases/new.php`
- Purchase Reports: `modules/purchases/reports.php`
- Purchase Return Placeholder: `modules/purchases/return.php`

### Testing Completed

- PHP syntax checks passed for all PHP files.
- Migration applied successfully to `medical_store_master`.
- Verified new ERP tables and GST columns exist.
- Verified sidebar links point to real module pages instead of old planned placeholders.

### Remaining Limitations

- Purchase return is currently a placeholder screen.
- Role permission enforcement beyond the existing role column is still pending.
- Audit logs and stock adjustment history are still pending.
- Manual browser CRUD testing should be completed before production use.
