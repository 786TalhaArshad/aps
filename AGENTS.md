# AGENTS.md — Petrol Pump Management System (APS)

## What this is

PHP/MySQL fuel station management app (no framework, vanilla PHP). XAMPP at `C:\xampp\htdocs\aps`.

## Project structure

```
aps/
├── index.php            # Dashboard + Quick Action buttons
├── login.php            # bcrypt login, legacy plaintext upgrade
├── logout.php           # session_destroy() + redirect
├── includes/
│   ├── db.php           # mysqli(host=localhost, user=aps, pass="", db=aps) + getShiftDate()
│   ├── log.php          # <html>, <head>, <body> open, global CSS
│   ├── sd.php           # Desktop sidebar + mobile bottom nav + #content + .content-wrapper open
│   ├── ft.php           # Close .content-wrapper + #content, Bootstrap/JS, </body></html>
│   ├── tx.php           # Empty (unused)
│   └── dip_callibration.php  # Dip→volume functions (chart + linear fallback)
├── atrmarke_New_aps.sql # DB dump (MySQL import, database name: aps)
├── pages/               # 66 feature pages (all business logic)
└── assets/images/       # logo.jpeg, shell.png
```

## Rendering pattern

Every page:
```php
session_start();
if(!isset($_SESSION['username'])) { header("Location: ../login.php"); exit(); }
include('../includes/db.php');
// PHP logic
include('../includes/log.php');   // opens <html>, <head>, <body>
include('../includes/sd.php');    // sidebar + #content + .content-wrapper
// HTML content
include('../includes/ft.php');    // closes .content-wrapper, #content, </body>, </html>
```

- `log.php`, `sd.php`, `ft.php` are HTML template fragments, not PHP classes.
- 59 of 66 pages follow the full pattern. Exceptions: 4 action-only pages (`gp_paid_delete.php`, `gp_received_delete.php`, `gp_receivable_delete.php`, `manual_entry_delete.php`) that just redirect, `lube_sale_invoice.php` (standalone print layout), `get_volume_from_dip.php` (utility function file), `general_party_ledger.php` (empty).
- `sd.php` uses `strpos($_SERVER['PHP_SELF'], '/pages/')` for path-aware links — all sidebar links have two variants (root vs pages/).
- **Sidebar link mismatch**: "Daily Cash" in the desktop sidebar resolves to `shift_cashbook.php` from pages/ but `pages/cash_book.php` from root — these are different files (853 lines vs 1864 lines) with different content. The mobile nav "Cash" link always goes to `cash_book.php` from both contexts, adding a third behavioral difference.

## Shift logic (critical)

**Single open shift at a time.** Only one `shift_entries` row may have `status='OPEN'`. `shift_open.php` rejects opening if one already exists (line 24-28).

**Shift date is the authoritative date.** Pages that need the current business date get it from the open shift's `date_time` column, NOT from `date('Y-m-d')`:
- `purchases.php:52` — `SELECT date_time FROM shift_entries WHERE status='OPEN'` → used as `$date_time`
- `nozzle_readings.php:14` — Same pattern → `$shift_date`; opening readings default to last closed shift's closing per nozzle (line 20-31)
- `credit_sales.php:27` — Gets open shifts but uses `shift_id` from form POST, not the date directly

`getShiftDate()` in `db.php:15-21` still exists for legacy pages (GP, lube, dip) but is no longer the authoritative source. It assumes shift rolls over at 9am.

## Quick Actions (dashboard)

Circle buttons in `index.php:204-271` linking to:
- Open Shift, Purchase (green), Nozzle Readings (teal), Lube Purchase (orange), Lube Sale (pink), Credit Sale (purple), Expense (red), Payment Receiving (cyan), Payments Paid (violet), Dip Readings (teal), Shift Close (red)

## Auth & DB

- MySQL `aps` / user `aps` / no password. Session-based. No CSRF.
- Passwords: bcrypt hashes. Legacy plaintext upgraded on first successful login (`login.php:35-41`).
- Username interpolated in SQL (`login.php:20`) with `mysqli_real_escape_string` — pattern is suboptimal (not parameterized) but not trivially exploitable.
- No `mysqli_set_charset()` call in `db.php` — charset may be unset on the connection.

## Key tables

Core fuel: `fuel_types`, `tanks`, `nozzles`, `nozzle_readings`, `purchases`, `tank_calibration`, `stock_movements`
Financial: `credit_sales`, `customers`, `customer_payments`, `expenses`, `suppliers`, `supplier_payments`
Shift: `shift_entries`, `shift_cashbook`, `shift_opening_balance`, `cashbook_opening_balance`
Lube: `lube_products`, `lube_purchases`, `lube_purchase_items`, `lube_sales`, `lube_sale_items`
Bank: `bank_accounts`, `bank_book`
Employees: `employees`, `employee_ledger`
General parties: `general_parties`, `gp_openings`, `gp_paid`, `gp_received`, `gp_payable`
Other: `manual_entries`, `rate_revisions`, `sales`, `users`

## Dashboard financial formula (`index.php`)

```
Total Sales  = Σ(nozzle_readings.sale_liters × fuel_types.sale_price)
Cash Sales   = Total Sales − Credit Sales
Net Cash     = Cash Sales − Expenses − Supplier Payments + Customer Recovery
```

Expenses query tries `amount` column first, falls back to `expense_amount` (`index.php:37-48`) — both exist in the `expenses` table.

## Calibration (`includes/dip_callibration.php`)

`getVolumeFromDip()` → `tank_calibration` table (linear interpolation between calibration points). Falls back to `getVolumeFromDipLinear()` (horizontal cylindrical tank formula with acos). Full fallback: `capacity × (dip / 2.5)`.

## Notable pages beyond basic CRUD

- `shift_close.php` — closes a shift, linked from `shift_open.php`
- `shift_reopen.php` — reopens a closed shift with new nozzle readings (1184 lines, complex)
- `shift_cashbook.php` — per-shift cashbook (entries auto-populated on transactions)
- `rate_revision.php` / `rate_revision_report.php` — fuel price change gain/loss calculation
- `manual_entry.php` / `manual_entries_list.php` — manual fuel delivery entries
- `dip_readings.php` — dip meter reading entry and tank stock comparison
- `cashbook_closing_report.php` — daily cashbook closing
- `tank_closing_report.php` — tank stock reconciliation

## No build system

Plain PHP. No npm, Composer, bundler, tests, or CI. XAMPP Apache serves directly.

- No `.gitignore` file — all files tracked include IDE artifacts if committed.
- `pages/get_volume_from_dip.php` is an older duplicate of `includes/dip_callibration.php` — prefer the includes version.
