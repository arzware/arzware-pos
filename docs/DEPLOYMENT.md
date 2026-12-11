# Deployment, verification & rollback

Applies to the existing production installation (cPanel-style hosting, code in `public_html`) and to new installations.

## Before you start — non-negotiable

1. **Never run `php artisan test` on a server that holds real data.** The suite now refuses any database whose name does not end in `_testing`, but treat production as off-limits anyway.
2. **Take backups first — from the command line**, because the old web backup button never worked:
   ```bash
   mysqldump --single-transaction --routines -u <user> -p <database> > arzware-pos-$(date +%F-%H%M).sql
   tar -czf storage-$(date +%F-%H%M).tar.gz storage/app/public
   cp .env .env.backup-$(date +%F-%H%M)
   ```
3. Do the upgrade on a **staging copy** of the database first, and ring up a test sale there.
4. Schedule a quiet window: the POS is unavailable while the site is in maintenance mode.

## Upgrade the existing installation

```bash
php artisan down --render="errors::503"

# 1. Code — keep the previous release folder for rollback
#    (git pull, or upload the repository contents over the old ones;
#     do NOT delete .env, storage/app/public or public/storage)

# 2. Dependencies (dev packages are no longer needed in production)
composer install --no-dev --optimize-autoloader

# 3. Database
php artisan migrate --force

# 4. Caches — route:clear is REQUIRED (see below)
php artisan route:clear
php artisan config:clear
php artisan view:clear
php artisan cache:clear

# 5. Product branding stored in the database (DeltaApp / IMAA → Arzware POS)
php artisan arzware:brand            # dry run: shows what will change
php artisan arzware:brand --apply    # writes; previous values saved to storage/app/arzware-brand-backup-*.json

# 6. Optional, now safe: production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan up
```

**Why `route:clear` is mandatory.** The server has a route cache (`bootstrap/cache/routes-v7.php`, built around 3 December 2025). While it exists, Laravel ignores `routes/web.php` — so the old routes, including the unauthenticated `/migrate/db`, stay live. Clear it on every deployment (or rebuild it with `route:cache`).

### `.env` changes

```ini
APP_NAME="Arzware POS"          # used by e-mails
APP_ENV=production
APP_DEBUG=false
INSTALLATION_STATUS=true        # the current file says "ture": it works by accident — fix the spelling
APP_VERSION=                    # set it so the footer and the sign-in version check are meaningful
DEMO_MODE=false
ARZWARE_ALLOW_COLOR_OVERRIDES=false
INSTALLER_UPDATER_ENABLED=false  # never run updates from the browser: anyone could trigger them
```

### The IMAA PlayLand reservations app

The old root `.htaccess` kept `/IMAA-PlayLand-reservations` out of Laravel's routing. That exception is gone (the folder is not part of Arzware POS). If that app must keep running, move it to its own subdomain **before** deploying, or its URLs will return 404.

### Business identity

`arzware:brand` changes product branding only. If the **company** record (Settings → Company: name, logo, tax number, address printed on invoices) still belongs to IMAA, update it in the interface — the command reports it but never changes it.

## Fresh installation

See the README. In short: `composer install --no-dev`, `.env` from `.env.example`, `php artisan key:generate`, `php artisan storage:link`, then the web installer or `database/arzware-pos-install.sql` + `php artisan migrate --force`. The bundled data creates `admin` / `12345678` — **change it at first login.**

## Verify (10 minutes, after every deployment)

| Check | Expected |
|---|---|
| Open `/login` | Arzware POS sign-in, Arzware favicon in the tab, no console errors |
| Open `/migrate/db` in a private window | Redirects to the sign-in page |
| Sign in as an administrator | Sidebar grouped as Workspace / Commercial / Supply chain / Finance / Intelligence / Administration; product name "Arzware POS" |
| `Ctrl + K` | Command palette lists pages |
| POS: ring up a test item, Save & Print | Invoice created, receipt prints, stock moves — then delete or return the test sale |
| Sidebar → System → Backup Database (administrator) | A `.sql` file downloads; `storage/logs/laravel.log` has a "Database backup downloaded" line |
| Switch to Arabic | Layout mirrors, Arabic labels |
| Language menu | English and Arabic only (Hindi removed by migration) |
| Sign in as a cashier-level user | Finance / Intelligence sections hidden; Settings pages return 403 |
| `php artisan about` | Laravel 10.48.x, production, debug off |

Automated (on a staging machine with a disposable `*_testing` database only):

```bash
php artisan test --testsuite=Arzware
```

## Roll back

`php artisan migrate:rollback` is **not** a reliable rollback: some legacy migrations cannot be reversed. Roll back by restoring:

1. `php artisan down`
2. Restore the previous code folder.
3. Restore the database from the backup taken before the upgrade:
   `mysql -u <user> -p <database> < arzware-pos-YYYY-MM-DD-HHMM.sql`
4. Restore `.env` from `.env.backup-…`.
5. `php artisan route:clear && php artisan config:clear && php artisan view:clear && php artisan cache:clear`
6. `php artisan up`

To undo only the branding change, the values written by `arzware:brand` are in `storage/app/arzware-brand-backup-*.json`.

**Restore note:** a dump made with MariaDB's `mysqldump` starts with a MariaDB-only sandbox line. Restore it onto MariaDB, or remove that first line before restoring onto MySQL.
