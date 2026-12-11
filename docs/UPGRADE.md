# Upgrade: Laravel 10 → 13, PHP 8.3+, front-end clean-up

Branch `upgrade/laravel-13`. Nothing here is merged into `main`.

## Status (2026-12-11)

| Phase | State |
|---|---|
| A. Baseline | **Done** — `docs/upgrade/baseline/` (versions, routes, views, tests, audits, 40 screenshots) |
| Safety net | **Done** — money regression, permission matrix, route snapshot, query budget, migration check, page crawler |
| Security fixes found on the way | **Done** for the critical one (F-27, also on branch `security/permission-checks`) and the web updater (F-28); others recorded (F-29 → F-35) |
| PDF: one engine | **Done** in code (mPDF); removing `barryvdh/laravel-dompdf` from Composer waits for the Composer phase |
| Front-end clean-up | **Done**: 20 unused libraries and 4 dead scripts removed, CDN links removed from the reports, npm advisories 19 → 0, Vite 8 |
| CI and Dependabot | **Done** (`.github/`) |
| 0. Laravel 10 security patch | **Blocked: Packagist** |
| B. Laravel 10 → 11 | **Blocked: Packagist** |
| C. Laravel 11 → 12 | **Blocked: Packagist** |
| D. Laravel 12 → 13 | **Blocked: Packagist** and the host's PHP version |

### What blocks the rest

1. **Packagist.** The session that prepared this branch could not reach `packagist.org` / `repo.packagist.org` (HTTP 403 from its network allowlist), so Composer could not download or resolve a single package. Every phase below starts with `composer update`. Run them where Packagist is reachable: a developer machine, or this environment once the hosts are allowed.
2. **The host's PHP version.** Laravel 13 requires PHP 8.3 or newer (8.3–8.5 supported). Laravel 12's security support ends on 24 February 2027, so a host stuck on PHP 8.2 is not a reason to stop at 12: it is a reason to change PHP version or host. Confirm what the production host offers before Phase D.
3. **The mPDF licence** (decision for the owner, see §4).

## 1. Versions

Before = `composer.lock` / `package-lock.json` at the start of this branch. Targets are constraints; the exact version Composer resolves must be written into this table with its Packagist URL when each phase runs.

| Package | Before | Target | Note |
|---|---|---|---|
| PHP | ^8.1 (local runtime 8.3.6) | 8.4, fallback 8.3 | Laravel 13 requires ≥ 8.3 |
| laravel/framework | 10.48.16 | ^13 (via 11, 12) | 10.48.16 is older than the fix for CVE-2024-52301 (10.48.23): patch first (Phase 0) |
| laravel/sanctum | 3.3.3 | major supporting 13 | publish its migration in Phase B |
| laravel/tinker | 2.9.0 | latest | |
| laravel/telescope (dev) | 4.17.6 | major supporting 13 | dev only; provider already registered only when installed |
| spatie/laravel-permission | 5.11.1 | latest major (7.x supports Laravel 12/13, PHP ≥ 8.3) | follow its UPGRADE guide for 5 → 6 → 7: migration, config keys, cache; the permission matrix must not change |
| yajra/laravel-datatables(-oracle) | 10.0.0 / 10.3.1 (exact pins) | major supporting 13, `^` constraint | 55 data endpoints depend on it |
| stancl/tenancy | 3.8.4 (installed, disabled) | **remove** | multi-tenancy is P3 and undecided (ROADMAP §15); its `tenancy/assets` route answers 500 today |
| rachidlaasri/laravel-installer | dev-master (personal fork) | **replace** | see §4 |
| barryvdh/laravel-dompdf | 3.1.1 | **remove** | no longer used (§4) |
| mpdf/mpdf | 8.2.4 | latest 8.x | the only PDF engine |
| phpoffice/phpspreadsheet | 2.1.0 | release without open advisories | re-test item and party imports |
| spatie/image | 2.2.7 | current major | API changed: update call sites |
| spatie/laravel-backup | 9.3.2 (`*`) | pinned `^` | |
| spatie/db-dumper | 3.8.0 | latest | the backup download uses it |
| jackiedo/timezonelist | 5.1.3 | remove if unmaintained | `DateTimeZone::listIdentifiers()` |
| twilio/sdk, vonage/client | 7.16.2 / 4.0.0 | newest compatible | majors only if the SMS paths can be tested |
| laravel/breeze, laravel/sail (dev) | 1.29.1 / 1.30.2 | remove | Breeze scaffold already published; Sail unused |
| pestphp/pest (+ laravel plugin) | 2.34.9 / 2.4.0 | major supporting 13 | |
| larastan/larastan (dev) | — | add | `phpstan.neon.dist` is ready (level 5 + baseline) |
| vite | 4.x | **8.x — done** | |
| laravel-vite-plugin | 0.7.8 | **3.x — done** | |

## 2. Safety net (run it after every step)

| Check | Command | What it proves |
|---|---|---|
| Whole suite | `php artisan test` | 72 tests, all green |
| Money regression | `--filter=MoneyRegression` | purchases, sales, POS, edits, returns: totals, lines, payments, stock, balances equal the golden files string for string |
| Permission matrix | `--filter=PermissionMatrix` | every safe GET route × guest / admin / cashier / clerk / no-permission role, and every write endpoint × guest / no-permission role, answer exactly as before |
| Route snapshot | `--filter=RouteSnapshot` | no route, name, action or middleware changed silently |
| Query budget | `--filter=QueryBudget` | sign-in ≤ 2, dashboard ≤ 36, POS ≤ 25 queries |
| Access control | `--filter=AccessControl` | the F-27 escalation stays closed |
| Migrations | `tools/upgrade/migration-check.sh` | fresh install from the dump, a copy of an existing database, rollback and re-migrate |
| Pages in a browser | `tools/upgrade/crawl.py` (before and after, then `--compare`) | 124 back-office pages: no new console error, missing file or status change |
| Screens | `docs/upgrade/baseline/screens` | compare 8 screens in LTR, RTL, dark, 390 px, 1024 px |
| PDFs | `tools/upgrade/pdf-render.php SL/2 ar format-1 out/` | same invoice before and after, English and Arabic |
| Sample data | `tools/upgrade/demo-data.py` | fills a development database through the real forms |

A golden file is re-recorded only on purpose, with the reason written here: `UPDATE_GOLDEN=1 php artisan test --filter=…`.

## 3. Phases (run where Packagist is reachable)

Every phase: one commit per logical change; then the gate: `composer validate`, `composer audit`, `php artisan about`, `optimize:clear`, `config:cache`, `route:cache`, `view:cache` (then clear them), `tools/verify_views`-style lint of compiled views, the whole suite, the migration check, the crawl and the screens. Never carry red into the next phase.

**Phase 0 — security patch inside Laravel 10 (do this first, even if the rest waits).**
`composer update laravel/framework --with-dependencies` → latest 10.48.x (≥ 10.48.23). Gate. This alone closes CVE-2024-52301.

**Phase B — Laravel 10 → 11 (PHP ≥ 8.2).** Follow the official 11.x upgrade guide line by line. Keep the current structure (`app/Http/Kernel.php`, providers): no slim skeleton. Check explicitly: password rehashing, column modification now needs every attribute (each migration with `->change()`), float/double types, per-second rate limiting, Carbon 3, Sanctum 4 migration, Telescope 5, Doctrine DBAL removal. Also in this phase: `composer remove stancl/tenancy barryvdh/laravel-dompdf laravel/breeze laravel/sail` with their config, routes (`routes/tenant.php`, `config/tenancy.php`) and providers; permission package 5 → 6.

**Phase C — Laravel 11 → 12.** Official guide; for each item (Carbon, UUIDv7 for `HasUuids`, image validation excluding SVG, nested array merge), record whether it applies. Permission package 6 → 7 when its requirements are met.

**Phase D — Laravel 12 → 13 (PHP ≥ 8.3).** Official guide. Then the remaining packages to their current majors, Larastan with a baseline, and make the CI `composer audit` step blocking (delete `continue-on-error`).

## 4. Decisions

| Item | Decision | Reason |
|---|---|---|
| Installer (`rachidlaasri/laravel-installer`, dev-master fork) | Replace with `php artisan arzware:install` (environment check, key, import of `database/arzware-pos-install.sql`, migrate, admin user); keep the web installer until the command passes tests | a personal fork can disappear; its web updater let anyone run migrations and the seeder (F-28, now off by default with `INSTALLER_UPDATER_ENABLED=false`) |
| Multi-tenancy (`stancl/tenancy`) | Remove | not active, not scheduled (ROADMAP P3, blocked) |
| PDF | **mPDF only** | Same Arabic invoice rendered with both engines: DomPDF reverses and disjoins Arabic letters and overflows the page; mPDF shapes it correctly (`docs/upgrade/pdf/`). The close-cash report, DomPDF's only use, now uses mPDF |
| mPDF licence | **Owner decision** | mPDF is GPL-2.0-only. Hosting it for clients (SaaS) is different from shipping copies to them; for shipped installations, take legal advice, or plan a switch to a permissively licensed renderer with proper Arabic shaping (headless Chromium, e.g. a Gotenberg service, needs a server where it can run) |
| Charts | Chart.js only | ApexCharts, Highcharts (commercial licence), Morris, Sparkline removed: unused |
| Front-end libraries | 7 kept (datetimepicker for close cash, Chart.js, DataTables, treegrid, jQuery UI, metisMenu, SimpleBar) | every other plugin folder had no page loading it |
| Bootstrap 5.3.0-alpha1 → 5.3.x, jQuery → latest 3.x | **Next**, one commit each, with the crawl and the screens | the alpha is in production; theme overrides must be re-checked after each bump |
| Vite / Tailwind | Vite 8 kept for future bundles; Tailwind left untouched (unused, no advisories) | moving layouts to `@vite` is a separate, page-by-page change with the crawl as the gate |
| Legacy Breeze tests (F-23) | Fixed or removed with reasons | suite fully green (§2) |

## 5. Behaviour changes made on this branch

| Change | Who notices |
|---|---|
| User, role, permission and permission-group save endpoints require the permission of their page (F-27) | only someone who used to save without that permission |
| Installer web updater off unless `INSTALLER_UPDATER_ENABLED=true` (F-28) | nobody in normal use; deploy with `php artisan migrate --force` |
| Close-cash PDF made by mPDF instead of DomPDF | Arabic now readable; layout as before |
| Trial balance and balance sheet load their libraries locally | they work without internet; CDNs no longer see the traffic |
| jVectorMap and perfect-scrollbar no longer loaded on every page | nobody (never used); pages load less code |
| Three account views no longer declare the same global PHP function | nobody (a crash in long-running processes is gone) |

Removed files: 20 folders in `public/assets/plugins` and `public/assets/js/{index,index2,index3,widgets}.js` (list in the commit "Frontend: remove 20 unused libraries…"); test files for features the product does not have (e-mail verification, password confirmation, account deletion).

## 6. Open findings that touch this upgrade

Full detail in [`AUDIT.md`](AUDIT.md). Out of scope here, but the matrix and the money tests pin them so the upgrade cannot hide or worsen them:

- **F-29 / F-33 (High):** 121 write endpoints and 55 data endpoints check sign-in but no permission.
- **F-30 (High):** payments deleted through GET links (no CSRF protection).
- **F-32 (High):** back-office invoices are saved as pending and the 11th is refused.
- **F-34, F-35:** pages answering 500; invoice numbers restarting after a cash close.
- **F-06 (High):** totals taken from the browser.

## 7. Rollback

Each phase is its own set of commits on this branch, and production moves only through a reviewed merge. To roll back a deployed phase: restore the previous release folder and the database backup taken before `migrate` (DEPLOYMENT.md), or `php artisan migrate:rollback` for the migrations of that release (the migration check proves they roll back), then `route:clear`, `config:clear`, `view:clear`.
