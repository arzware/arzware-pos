# Arzware POS — Discovery & Audit

**Date:** 11 December 2026 · **Scope:** the `public_html` deployment handed over for the Arzware POS modernisation · **Method:** source review, a local runtime (PHP 8.3, MariaDB 10.11, the bundled install dump), browser screenshots in English / Arabic / dark mode, and automated tests.

---

## 1. Verdict

The application is a working, feature-rich single-business POS and back office. It is **not** the multi-tenant enterprise platform the modernisation brief assumes, its tax model is Indian, and it had several defects that could cost a business its data or money. The visual layer, branding and the most dangerous defects have been fixed in this change. Financial integrity (server-side recomputation of sales) and localisation are the next blockers before this can be sold as an Arzware product in Lebanon, the UAE or KSA.

## 2. What this codebase is

| Fact | Evidence |
|---|---|
| Base product: **"Delta" POS, Inventory & Accounting**, by Creatantech, sold on CodeCanyon (item 51635135) | Original `resources/views/auth/login.blade.php` (CodeCanyon "Buy Now" link), `layouts/navigation.blade.php` (`delta.creatantech.com/documentation`), `database/deltapos.sql`, seeders (`DeltaApp`) |
| Interface template: **Rocker Admin** (codervent, Bootstrap 5) | `public/assets/css/app.css` header |
| Previously deployed as **"IMAA POS PlayLand"** | Original `README.md`, root `.htaccess` |
| Framework | Laravel **10.48.16**, PHP ^8.1 (`composer.lock`) |
| Interface stack | Blade + Bootstrap **5.3.0-alpha1** + jQuery + DataTables (server-side, yajra 10.3.1) + Select2 + Chart.js. **Vite and Tailwind are present but unused** (no view calls `@vite`). |
| Authorisation | spatie/laravel-permission 5.11.1 — 163 permissions; role `Admin` bypasses every check (`AuthServiceProvider`, `Gate::before`) |
| Multi-tenancy | stancl/tenancy 3.8.4 installed **but disabled** (`TenancyServiceProvider` commented out in `config/app.php`; no tenant scoping in models). One installation = one business (`company` id 1). |
| Documents / messaging | mPDF 8.2.4, DomPDF 3.1.1; SMTP settings in the database; Twilio / Vonage SMS |
| Installer | `rachidlaasri/laravel-installer` **dev-master from a personal fork** (`github.com/askaralimkndr/LaravelInstaller`), asks for an Envato purchase code |

> Licensing implications are covered in [`LICENSING.md`](LICENSING.md).

## 3. Inventory

| Item | Count |
|---|---|
| Routes | 535 (10 without authentication, see F-16) |
| Controllers / models | 80 / 65 |
| Migrations | 137 |
| Blade views | 325 (314 compile to PHP) |
| Languages | English, Hindi, Arabic (RTL). Hindi removed 2026-12-11; Arzware POS ships English and Arabic |

**Modules** (as now grouped in the navigation): Workspace (dashboard, POS) · Commercial (sales: invoices, quotations, orders, returns, payments in; contacts: customers, suppliers, carriers; CRM orders and scheduling behind a company flag) · Supply chain (items, categories, brands; purchase bills, orders, returns; warehouses, stock transfer) · Finance (cash, cheque, bank; chart of accounts; expenses) · Intelligence (profit & loss, balance sheet, trial balance, item / sale / purchase / expense / stock / cash-flow / due-payment / GST reports) · Administration (users, roles, permissions; settings; SMS and e-mail templates; import, barcodes).

**Business-critical workflows:** POS checkout (`sale/invoice/pos/create.blade.php`, `public/custom/js/sale/pos.js`, `SaleController::store`), purchase bills, stock movements (`item_transactions`), payments, accounting entries (`AccountTransactionService`), cash closing (`transaction/close-cash`).

## 4. What was in the upload, and what reached the repository

The upload was a live server folder. Only source code and built-in placeholders were committed.

| Excluded | Why |
|---|---|
| `.env` | Live database, mail and app-key secrets |
| `storage/logs` (18 MB), `storage/app/backup*`, `storage/app/temp`, `storage/framework/*` | Production logs and caches |
| `storage/app/public/images/{items,company,app-logo,fevicon,signature,avatar}` | Business uploads, including IMAA's logos and favicons |
| `storage/app/public/images/sponsers/sponsers.png` | Vendor demo banner advertising unrelated companies |
| `IMAA POS V3.0 MySQL/`, `IMAA POS V3(1).0 MySQL/` (56 MB) | Stale copies of the application |
| `IMAA-PlayLand-reservations/` | A separate PHP app with its own SQL dump and DB credentials file |
| `bootstrap/cache/routes-v7.php` | Production route cache (see F-04) |
| `public/.well-known/pki-validation/` | Certificate validation token |
| `vendor/`, `node_modules/`, `cgi-bin/`, `public/error_log` | Dependencies and server artefacts |

## 5. Findings

Severity: **Critical** = data loss or full compromise is one mistake away · **High** = exploitable or business-breaking · **Medium** = real defect with limited blast radius · **Low** = hygiene.

| ID | Sev. | Finding | Evidence | Status |
|---|---|---|---|---|
| F-01 | **Critical** | Running the test suite **erases the application database**. Feature tests use `RefreshDatabase` and `phpunit.xml` had its test-database lines commented out, so `php artisan test` on a server wipes every table. | Reproduced locally: users 1 → 0 after `php artisan test` | **Fixed** — `phpunit.xml` forces `*_testing`; `tests/TestCase.php` refuses any other database *before* the refresh runs. Re-verified: data intact. |
| F-02 | **High** | The **Backup Database** button could never work: it ran `C:\Program Files\PostgreSQL\17\bin\pg_dump.exe` against a MySQL database on Linux, and returned stderr to the browser. The CLI `app:backup-database` command is an empty stub. The business had no working backup. | `AppSettingsController::databaseBackup()` (original), `app/Console/Commands/BackupDatabase.php` | **Fixed** — MySQL dump via `spatie/db-dumper` (already a dependency), credentials never on the command line, single-transaction, audit log line. Verified: real 158 KB dump downloaded. |
| F-03 | **High** | `GET /migrate/db` needed **no login** and runs `migrate` and `db:seed`. Only `APP_ENV=production` stopped it (non-forced migrations refuse in production); any environment slip makes it exploitable. | `routes/web.php` (original line 107) | **Fixed** — `auth` + `can:app.settings.edit`. Tested: anonymous → login, cashier → 403. |
| F-04 | **High** | A **stale route cache** from production (`bootstrap/cache/routes-v7.php`, built around 3 Dec 2025) overrides `routes/web.php`. Deploying new code without `php artisan route:clear` keeps the old routes, including F-03, alive. | Reproduced locally: route edits had no effect until the cache was removed | **Runbook** — `route:clear` is a mandatory step in [`DEPLOYMENT.md`](DEPLOYMENT.md). |
| F-05 | **High** | **Stored XSS on every page**: low-stock item names were inserted with `innerHTML` in the header dropdown (polled every 15 s). Anyone allowed to create items could run script in an administrator's session. | `public/custom/js/header.js` | **Fixed** — names escaped; endpoint built from `baseURL`. |
| F-06 | **High** | **The server trusts the browser's totals.** `grand_total` is validated only as `numeric` and stored; line `unit_price` is taken from the request; the "apply discount" permission exists only as a JavaScript variable (`allowUserToSaleDiscount`), with no server-side check. A cashier can submit any price, discount or total with a crafted request. | `app/Http/Requests/SaleRequest.php`, `SaleController::store` / `saveSaleItems`, `layouts/script.blade.php`; `grep` finds no server use of `general.permission.to.apply.discount.to.sale` | **Open** — needs a server-side pricing service and tests (see [`ROADMAP.md`](ROADMAP.md), P1). Not patched blind: an incorrect guard would block legitimate sales at the till. |
| F-07 | **High** | **Systemic XSS exposure**: 44 DataTables endpoints return HTML through `rawColumns`, and 82 jQuery `.append()` calls build HTML from template literals. | `grep rawColumns app/Http/Controllers` (44), `grep '.append(`' public/custom/js` (82) | **Open** — audit each sink; escape by default. |
| F-08 | Medium | `env()` was called at runtime (`INSTALLATION_STATUS`, `APP_VERSION`, `DB_*`). With `php artisan config:cache` — a standard production optimisation — the app would believe it was not installed. | 11 call sites in `app/` | **Fixed** — read through `config/app.php` (`app.installed`, `app.version`). Verified with `config:cache` on. |
| F-09 | Medium | A wildcard view composer queried the database **once per rendered view**. | `AppServiceProvider` (original) | **Fixed**. Measured locally, same data: POS **170 → 28** queries, dashboard 50 → 39, sign-in 19 → 2. |
| F-10 | Medium | The colour "customisation" seeded **red card headers** (`#ff0000`) and forced heading colours with `!important`, breaking dark mode. | `database/deltapos.sql`, `layouts/head.blade.php` (original) | **Fixed** — design system owns these surfaces; overrides behind `ARZWARE_ALLOW_COLOR_OVERRIDES` (default off), notice on the settings page, hex-validated. |
| F-11 | Medium | **The app cannot be installed with `composer install --no-dev`**: `TelescopeServiceProvider` (a dev dependency) was registered unconditionally → HTTP 500 on every request. Production therefore runs with all 54 dev packages. | Simulated no-dev install: original → 500 | **Fixed** — provider registered only when the package exists. Simulated no-dev install now → 200. |
| F-12 | Medium | **Multi-tenancy is not active.** The brief assumes an existing multi-tenant architecture; there is none. | `config/app.php`, models | **Open** — an architectural decision (see roadmap). |
| F-13 | Medium | **Tax and localisation are Indian**: CGST / SGST ledgers, HSN codes, GSTR-1 / GSTR-2 reports, a 28-row Indian states table, `Asia/Kolkata` defaults. No VAT model for Lebanon (11 %), UAE (5 %, FTA) or KSA (15 %, ZATCA e-invoicing). | `accounts` / `states` seed data, `report/gst`, item form (HSN) | **Open** — must not be marketed as compliant in those markets until built and validated. |
| F-14 | Medium | Some migrations **cannot be rolled back** (`down()` drops a column before its foreign key). A deployment rollback must restore a database backup. | `2024_11_23_151907_update_orders_table.php` | **Partially fixed** (that migration). Rollback procedure documented. |
| F-15 | Medium | Root `.htaccess` serves from the project root and relied on `mod_rewrite` alone; without it, `.env` would be downloadable. | Original `.htaccess` | **Fixed** — dotfiles denied regardless of `mod_rewrite`. |
| F-16 | Medium | The sign-in form had **no `method`**: if its script failed to load, the browser would submit with GET and put the password in the URL (logs, history). | Original `auth/login.blade.php` | **Fixed** — `method="post"`; test added. |
| F-17 | Low | `POST /pos/save-sorting-preference` sat outside authentication. | `routes/web.php` | **Fixed** — `auth`; test added. |
| F-18 | Low | Runtime dependencies on Google Fonts and unpkg (Boxicons): a till loses its typography and icon font when the internet drops. Two report pages still load jstree / treegrid / table-to-excel from cdnjs / jsdelivr. | `layouts/head.blade.php` (original); `report/accounts/{trial-balance,balance-sheet}.blade.php` | **Fixed** for the shell (self-hosted). **Open** for the two report pages. |
| F-19 | Low | The favicon route returned **500** whenever the default file was absent from `storage`. | `routes/web.php` (original) | **Fixed** — bundled Arzware favicon fallback. |
| F-20 | Low | Customer columns labelled **"Supplier"** on the sale list, sale-return list and form, and three sale reports. | 6 views | **Fixed**. |
| F-21 | Low | Fresh-install seeder assumed English had `language_id = 1`. | `SettingsSeeder` | **Fixed** — looked up. |
| F-22 | Low | `{!! $footerText !!}` renders administrator-entered HTML unescaped. | `layouts/footer.blade.php` | **Open** (administrator-only input). |
| F-23 | Low | 20 of the 24 bundled tests (Laravel Breeze scaffolding) fail: they test e-mail login, registration and verification flows this app does not use. | `php artisan test` | **Open** — replace with real coverage; the new `Arzware` suite (14 tests) passes. |
| F-24 | Low | Interface strings hardcoded in English on the POS ("Hold", "Scan Barcode/Search Items", "No More Data", "Add Payment Type"). | `sale/invoice/pos/*.blade.php`, `pos.js` | **Open**. |
| F-25 | **Platform** | **Laravel 10 is out of security support** (security fixes ended 4 Feb 2025); PHP 8.1 support ended 31 Dec 2025. | `composer.lock` | **Open** — plan the upgrade to a supported Laravel (11/12) and PHP 8.3+. |
| F-26 | Platform | The installer is a `dev-master` dependency from a personal GitHub fork. If that repository disappears, `composer install` fails. | `composer.json` repositories | **Open** — vendor it or replace it. |
| F-27 | **Critical** | **Any signed-in user could make themselves an administrator.** The save endpoints for users, roles, permissions and permission groups had no permission check (only their pages did). One request from a cashier to `PUT /users/update` with `role_id` = Admin returned 200 and gave them the Admin role; one request to `PUT /role-and-permission/role/update` let a user with no permissions grant their own role any permission. | Reproduced in tests before the fix (HTTP 200, role changed); `routes/web.php`, `UserController::update`, `UserRolesController::updateRole` | **Fixed 2026-12-11** — the 8 endpoints require the same permission as their page (`user.create`, `user.edit`, `role.create`, `role.edit`, `permission.*`, `permission.group.*`). `tests/Arzware/AccessControlTest.php`. |
| F-28 | **High** | **The installer's web updater was on.** While migrations are pending (every deployment that adds one), anyone, without signing in, who opens `GET /update/database` runs `migrate` and the full database seeder; `GET /update/final` needs no guard at all. | `config/installer.php` (`updaterEnabled` = `'true'`), `rachidlaasri/laravel-installer` `canUpdate`, `UpdateController::database` | **Fixed 2026-12-11** — off by default (`INSTALLER_UPDATER_ENABLED`, default false). Deploy with `php artisan migrate --force`. |
| F-29 | **High** | **120 other write endpoints check sign-in but no permission.** Sales, purchases, returns, expenses, items, parties, transactions, payments, taxes, currencies, units, warehouses, languages and report data accept requests from any signed-in role; the permission system only hides pages and buttons. A user can create or change records their role should not reach with a crafted request. | 178 signed-in write routes, 58 with a permission check (`php artisan route:list`). The permission matrix (`tests/Arzware/PermissionMatrixTest.php`) shows a role with no permissions reaching the controller of 121 of them (200/302/409/422/500 instead of 403). Among them `POST /settings/app/clear_cache`, which clears the caches and rebuilds the route and view caches from inside the request (in demo mode, also on `GET /app/clear_cache` without signing in). | **Open** — each endpoint needs the permission of its page; mapping and tests to be done route by route (see [`ROADMAP.md`](ROADMAP.md)). |
| F-30 | **High** | **Payments are deleted by plain GET links.** Nine routes (`payment/*/delete/{id}`, `party/payment-delete/{id}`, `order/payment/delete`) delete payments and `transaction/cheque/re-open/{id}` reopens cheques on GET, which CSRF protection does not cover: a link or image on another site, opened by a signed-in user who has the permission, performs the deletion. `party/payment-delete/{id}` and the cheque route need no permission at all. | `routes/web.php` | **Open** — move to POST/DELETE with the CSRF token and update the calling JavaScript. |
| F-31 | Low | `GET /verify-email` and `GET /confirm-password` answer 500 (the Breeze screens were removed, the routes kept); the product uses neither e-mail verification nor password confirmation. Public registration (`/register`) creates inactive accounts without a role, which cannot sign in. | Legacy tests; `routes/auth.php`; `RegisteredUserController` | **Open** — remove the dead routes; decide whether public registration should exist. |
| F-32 | **High** | **Back-office invoices are saved as "pending", and the 11th is refused.** The back-office sale form sends no `invoice_status`, so `SaleController::store` stores `pending`; the same method refuses any new pending invoice once 10 exist (*"You Cannot Save this Invoice, Check Pending Invoices"*), a limit meant for held POS orders. A shop invoicing from the back office is blocked after 10 invoices until someone changes statuses by hand. | `tests/Arzware/MoneyRegressionTest.php` (pending-limit scenario: ten 200s, then 422); `SaleController::store`, `sale/invoice/create.blade.php` | **Open** — not changed during the upgrade (the regression tests pin current behaviour); fix: the back-office form sends `finished`, or the limit counts POS holds only. |
| F-33 | **High** | **Lists the role may not open are readable through their data endpoints.** The list pages check a permission; the endpoints that feed them do not. A signed-in user whose role has **no permissions** gets 200 from 55 data endpoints: sales, purchases, returns, quotations and orders, customers and suppliers, items and stock, payments in and out, cash, bank and cheque transactions, cash in hand, users, roles and permissions; plus `sale/invoice/sold-items/{partyId}` and `purchase/bill/purchased-items/{partyId}` (a customer's or supplier's history). | `tests/Arzware/golden/permission-matrix.json` (`nobody` column) | **Open** — give each data endpoint the permission of its page (same work as F-29). |
| F-34 | Medium | **Pages that answer 500 for everyone, administrators included:** `/role-and-permission/permission/create` (*Undefined variable $groups*), `/settings/email/notification` (the route names a controller method that does not exist), `/tenancy/assets/{path?}` (a route of the disabled multi-tenancy package), `/verify-email` and `/confirm-password` (F-31); and every edit, print and detail page given an id that does not exist (`find()` → null → error) instead of a 404. Three views declared the same global PHP function (`renderOptions()`), so rendering two of them — or one twice — in the same PHP process was a fatal error. | Permission matrix; `tests/Arzware/HardeningAndBrandingTest.php` | The global-function views are **Fixed 2026-12-11** (renamed, declared once). The rest is **Open**. |
| F-35 | Medium | **POS invoice numbers restart at 1 after every cash close**, and nothing prevents duplicates: `SaleController::getLastCountId()` returns 0 when the last close-cash record is newer than the last sale, and `sales.sale_code` has no unique index. After a close, the next invoice is `SL/1` again. Tax invoices usually need unique, sequential numbers: check the local rules before relying on this. | `SaleController::getLastCountId`; `SHOW INDEX FROM sales` | **Open** — product decision (per-shift ticket numbers vs. legal invoice numbers); not changed during the upgrade. |

## 6. Performance baseline (local runtime, same data, same machine)

| Screen | Before | After |
|---|---|---|
| POS terminal | 170 queries, 142 views | **28 queries** |
| Dashboard | 50 queries | 39 queries |
| Sign-in | 19 queries | 2 queries |
| Console errors / failed requests per page | 3 (fonts, icons, favicon 500) | **0** |

## 7. How this was verified

- Every compiled Blade view (314) linted with `php -l`; every changed PHP file linted.
- Screens rendered in Chrome (Playwright): sign-in, dashboard, sales list, item form, sale report, settings, POS — in English (LTR), Arabic (RTL), dark mode, at 1440, 1024 and 390 px.
- Role checks with a restricted **Cashier** role: navigation sections, command palette and direct requests (403s).
- `php artisan test --testsuite=Arzware` — 14 tests, 54 assertions, against a disposable `_testing` database.
- Not executed here: a clean `composer install` from Packagist (the network was blocked in this session; a no-dev install was simulated from the shipped `vendor/` instead), and anything against the live production database.
