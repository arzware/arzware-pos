<p align="center">
  <img src="public/arzware/brand/arzware-logo.png" alt="Arzware" width="220">
</p>

<h1 align="center">Arzware POS</h1>
<p align="center"><strong>Integrated Point of Sale &amp; Business Management System</strong><br>
Manage. Automate. Optimize. Scale.</p>
<p align="center"><sub>Engineered by <a href="https://arzware.net/">Arzware</a> · Modernize. Systemize. Scale.</sub></p>

---

Arzware POS runs a business's sales counter and back office from one place: point of sale, invoices and quotations, customers and suppliers, purchasing, items and stock across warehouses, expenses, cash and bank, accounts, and reports.

> **Status (December 2026):** the product has been rebranded and the Arzware design system applies to every screen built on the application layouts (sign-in, back office, POS terminal). Printed invoices and receipts keep each business's own branding; the web installer keeps its own template. Deeper modernisation (financial integrity, tests, localisation for Lebanon / KSA / UAE tax) is planned and tracked in [`docs/ROADMAP.md`](docs/ROADMAP.md). Read [`docs/AUDIT.md`](docs/AUDIT.md) before deploying.

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.1+, Laravel 10 |
| Interface | Blade, Bootstrap 5.3, jQuery, DataTables (server-side), Select2, Chart.js |
| Design system | Arzware tokens + theme layer — plain CSS, no build step ([`docs/DESIGN-SYSTEM.md`](docs/DESIGN-SYSTEM.md)) |
| Authorisation | spatie/laravel-permission (roles and permissions) |
| Database | MySQL / MariaDB |
| Documents | mPDF, DomPDF |
| Messaging | SMTP email, Twilio / Vonage SMS |

Multi-tenancy (`stancl/tenancy`) is installed but **switched off**: one installation serves one business. See the audit.

## Requirements

- PHP 8.1 or newer with `bcmath`, `ctype`, `curl`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, `zip`
- MySQL 8 / MariaDB 10.6+
- Composer 2
- Apache with `mod_rewrite`, or Nginx — point the web root at `public/`

## Fresh installation

```bash
git clone https://github.com/arzware/arzware-pos.git
cd arzware-pos
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
# edit .env: APP_URL, DB_*, MAIL_*; keep APP_DEBUG=false in production
php artisan storage:link
```

Then either run the web installer (`/install`), or load the bundled reference data and mark the app installed:

```bash
mysql -u <user> -p <database> < database/arzware-pos-install.sql
php artisan migrate --force
# set INSTALLATION_STATUS=true in .env
```

The bundled data creates the administrator `admin` / `12345678`. **Change that password at first login.**

## Upgrading an existing deployment

Full checklist with rollback: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md). The steps that matter most:

```bash
php artisan down
# back up the database and storage/ first
git pull                      # or upload the new code
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan route:clear       # REQUIRED: a stale route cache keeps old (unsafe) routes alive
php artisan config:clear && php artisan view:clear && php artisan cache:clear
php artisan arzware:brand     # dry run: shows legacy branding stored in the database
php artisan arzware:brand --apply
php artisan up
```

Set `APP_NAME="Arzware POS"` in `.env` (e-mail templates use it).

## Documentation

| Document | What it covers |
|---|---|
| [`docs/AUDIT.md`](docs/AUDIT.md) | Discovery: architecture, module inventory, findings with evidence and severity |
| [`docs/DESIGN-SYSTEM.md`](docs/DESIGN-SYSTEM.md) | Brand sources, tokens, typography, components, accessibility checks |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Install, upgrade, verification and rollback |
| [`docs/UPGRADE.md`](docs/UPGRADE.md) | Laravel 10 → 13 plan, safety net, decisions, phase status |
| [`docs/CHANGELOG.md`](docs/CHANGELOG.md) | Every change in this modernisation, file by file |
| [`docs/ROADMAP.md`](docs/ROADMAP.md) | Completed, partial, blocked and proposed work |
| [`docs/LICENSING.md`](docs/LICENSING.md) | Third-party components and licence obligations (internal) |

## Brand assets

`public/arzware/brand/` holds the Arzware mark, wordmark, lockups (light and on-dark) and favicons, derived from the master logo. A business that uploads its own logo in **Settings → App Settings** replaces the product mark in the interface; its **company** identity (Settings → Company) is what appears on invoices and receipts.

---

© Arzware — Beirut. [arzware.net](https://arzware.net/) · team@arzware.net
