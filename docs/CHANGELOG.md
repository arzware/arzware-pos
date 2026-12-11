# Changelog

## 2026-12-11 — Upgrade groundwork (branch `upgrade/laravel-13`)

Laravel 10 → 13 is planned and protected by tests; the Composer phases wait for Packagist access and the host's PHP version. Details: [`UPGRADE.md`](UPGRADE.md).

- **Baseline** recorded: versions, routes, views, test results, npm audit, 40 screenshots with sample data (`docs/upgrade/baseline/`).
- **Safety net:** money regression tests (9 scenarios, golden files), permission matrix (every route × 5 actors), route snapshot, query budget, migration check script, browser crawler of 124 pages, PDF renderer, demo-data tool. Whole suite: 72 tests, green (was 20 failing out of 42).
- **Fixed:** the factory and legacy Breeze tests (F-23); three views declaring the same global function (fatal in long-running processes); the close-cash PDF moved from DomPDF (unreadable Arabic) to mPDF; trial balance and balance sheet no longer load libraries from CDNs.
- **Front end:** 20 unused libraries and 4 dead template scripts removed (`public/assets/plugins` 11.4 MB → 4.8 MB); jVectorMap and perfect-scrollbar no longer loaded on every page; Vite 8; npm advisories 19 → 0.
- **CI** (GitHub Actions) and **Dependabot** added; Larastan configuration ready.
- **Recorded:** F-29 refined, F-33 (data endpoints without permission checks), F-34 (pages answering 500), F-35 (invoice numbers restart after a cash close), F-32 (11th back-office invoice refused).

## 2026-12-11 — Security: permission checks on user and role management

- **Critical (F-27):** the save endpoints for users, roles, permissions and permission groups had no server-side permission check, so any signed-in user could give themselves the Admin role (`PUT /users/update`) or grant their own role any permission (`PUT /role-and-permission/role/update`). Both were reproduced (HTTP 200). The 8 endpoints now require the permission of their page: `user.create`, `user.edit`, `role.create`, `role.edit`, `permission.create`, `permission.edit`, `permission.group.create`, `permission.group.edit`. The `permission.*` permissions are not seeded, so permission management stays with the Admin role, as its pages already did.
- **High (F-28):** the installer's web updater is off by default (`INSTALLER_UPDATER_ENABLED=false`). When on, anyone could run `migrate` and the full seeder through `GET /update/database` while migrations were pending.
- Recorded, not yet fixed: 120 other write endpoints without a permission check (F-29); payments deletable through GET links (F-30); two dead auth routes answering 500 (F-31). See `docs/AUDIT.md`.
- Tests: `tests/Arzware/AccessControlTest.php` (every endpoint refuses users without the permission, accepts users with it, Admin still works, the escalation requests fail, the updater is off). The shared test helpers `arzUser()` / `arzAdmin()` moved to `tests/Pest.php`.

## 2026-12-11 — Languages: English and Arabic only

- Hindi removed: `lang/hi/` and `lang/vendor/backup/hi/` deleted; `LanguageSeeder` and `database/arzware-pos-install.sql` now ship English (id 1) and Arabic (id 3), matching `App\Enums\Language`.
- Migration `2026_12_11_000001_remove_hindi_language` removes Hindi from **existing** installations. Anything set to Hindi (`app_settings.language_id`, the only foreign key to `languages`) is moved to English first. Rollback re-adds the Hindi row; it does not restore the deleted translation files.
- `LocaleMiddleware` uses a saved language only while `lang/<code>` exists. A saved choice of a removed language (or a damaged cookie) falls back to the default, replaces the cookie, and no longer shows the old flag or direction on the first page after the upgrade.
- The default-language cookie read `config('app.locales')`, a key that does not exist, so first-time visitors got a null locale code in their cookie; it now uses `config('app.locale')`.
- Tests: English and Arabic only; the migration on an existing database; the stale-cookie fallback (checked to fail against the previous middleware); a saved Arabic choice is kept.

## 2026-12-11 — Arzware POS 1.0 (rebrand, design system, hardening)

First commit of the Arzware POS repository, built from the IMAA production folder. Finding IDs (F-xx) refer to [`AUDIT.md`](AUDIT.md).

### Repository
- Committed source only. Excluded: `.env`, logs, backups, business uploads, `vendor/`, `node_modules/`, stale application copies, the separate PlayLand reservations app, the production route cache, certificate tokens (full list in AUDIT §4).
- `.gitignore` hardened; `storage/app/public/.gitignore` keeps only the built-in placeholders (`noimages/*`, `avatar/noimage/*`).
- `database/deltapos.sql` → `database/arzware-pos-install.sql`: product row "Arzware POS", neutral business placeholder ("My Business", `Asia/Beirut`), neutral colour seeds, header warning about the default admin password.

### Branding (IMAA, Delta and Laravel defaults → Arzware POS)
- `README.md` rewritten; root `.htaccess` no longer references IMAA.
- `config/arzware.php` (new): product name, positioning, slogans, URL, asset paths, colour-override switch.
- `config/app.php`, `config/backup.php`, `.env.example`, `package.json`, `composer.json` (description, keywords, licence) → Arzware POS.
- Seeders: `SettingsSeeder` (Arzware POS), `CompanySeeder` (neutral placeholder, `Asia/Beirut`).
- Installer copy (`lang/en/installer_messages.php`) and the mail header no longer say "Laravel".
- Sign-in page: vendor illustration and CodeCanyon "Buy Now" link removed; vendor documentation link removed from the menu.
- `php artisan arzware:brand` (new, `app/Console/Commands/ArzwareBrand.php`): dry run by default; `--apply` replaces legacy product branding stored in `app_settings`, saves a JSON backup, never touches the business identity in `company`.

### Brand assets (`public/arzware/brand`)
- Transparent mark, wordmark, full logo and horizontal lockups derived from the master logo, plus **on-dark variants** (the navy shape becomes white); `favicon.ico` (16–64), 16/32 px PNGs, Apple touch icon, 192/512 icons. `public/favicon.ico` was an empty file and is now the Arzware icon.
- `tools/brand/make_brand_assets.py` regenerates them from the master.
- Routes `/fevicon` and `/app/getimage` fall back to the bundled assets (the favicon route used to return 500, F-19) and only read plain file names.

### Design system (`public/arzware`)
- `arzware-tokens.css`, `arzware-theme.css`, `arzware-fonts.css`; DM Sans, Sora and IBM Plex Sans Arabic self-hosted; "Arzware Numerals" for tabular figures; Boxicons self-hosted (Google Fonts and unpkg removed, F-18).
- Every Bootstrap / Rocker / plugin surface mapped to tokens, light and dark; Rocker's hardcoded button colours overridden; gradient tiles flattened; POS gradients, scaling and the pulsing "Close cash" removed.
- `tailwind.config.js` bridged to the same tokens.
- Dashboard charts: flat brand colours (violet = sales, saffron = purchases).
- Full reference: [`DESIGN-SYSTEM.md`](DESIGN-SYSTEM.md).

### Application shell and screens
- `layouts/head.blade.php`: brand meta, self-hosted assets, design system loaded last, page titles "Page · Arzware POS".
- `layouts/app`, `app-pos`, `guest`: correct `lang` attribute (was hardcoded `en`); POS body class.
- `layouts/navigation.blade.php`: grouped by business function — Workspace, Commercial (+ CRM when enabled), Supply chain, Finance, Intelligence, Administration, System. Every permission guard moved unchanged (36 `@canany` blocks, 89 routes before and after); section labels shown only when the role can see something in them; Point of Sale shortcut; "Backup database" shown only with `app.settings.edit`.
- `layouts/header.blade.php`: command-palette trigger, calmer quick actions (POS = the saffron action), accessible labels, icon-only actions on phones.
- Command palette (`Ctrl/Cmd + K`, `public/arzware/js/arzware-ui.js`): indexes only the links the role can see.
- Sign-in page redesigned (brand panel, POST form, proper `autocomplete`, language links, version check kept).
- POS terminal: Arzware mark, flat navigation, one saffron checkout button ("Save & Print"), "Hold" demoted, quiet calculator, readable dark mode.
- Footer: no "(v)" when the version is empty.
- Customize page: explains that colour overrides are switched off and how to re-enable them.
- Customer columns no longer labelled "Supplier" on sales lists, the sale-return form and three sale reports (F-20).
- Language switcher link typo (`avascript:`) fixed.

### Security, integrity and performance
- `/migrate/db` requires sign-in and `app.settings.edit` (F-03).
- Stored XSS in the low-stock dropdown fixed (`public/custom/js/header.js`, F-05).
- Database backup rebuilt on `spatie/db-dumper` for MySQL, with an audit log line (F-02).
- Runtime `env()` calls moved to `config()` — `config:cache` now works (F-08).
- Wildcard view composer no longer queries per view; POS 170 → 28 queries (F-09).
- Legacy colour overrides behind `ARZWARE_ALLOW_COLOR_OVERRIDES`, hex-validated, light theme only (F-10).
- Telescope provider registered only when installed — `composer install --no-dev` boots (F-11).
- Root `.htaccess` denies dotfiles even without `mod_rewrite` (F-15).
- Sign-in form posts (F-16); POS sorting preference requires sign-in (F-17).
- `@json` for values injected into JavaScript in `layouts/script.blade.php`.
- Migration `2024_11_23_151907_update_orders_table` can now be rolled back (F-14, partial); `SettingsSeeder` no longer assumes `language_id = 1` (F-21).

### Tests
- **The suite can no longer erase a real database** (F-01): `phpunit.xml` forces `arzware_pos_testing`; `tests/TestCase.php` refuses any database not ending in `_testing`, before `RefreshDatabase` runs.
- New suite `tests/Arzware` (14 tests, 54 assertions): branding, POST sign-in, `/migrate/db` and backup authorisation, asset fallbacks, path handling, role-scoped navigation, single checkout action, colour-override gating, `arzware:brand` (dry run, apply, idempotence, custom names, business identity untouched), POS preference auth. Run: `php artisan test --testsuite=Arzware`.

### Documentation
- `docs/AUDIT.md`, `docs/DESIGN-SYSTEM.md`, `docs/DEPLOYMENT.md`, `docs/ROADMAP.md`, `docs/LICENSING.md`, this changelog.
