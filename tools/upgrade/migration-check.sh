#!/usr/bin/env bash
# Arzware POS — migration check, run before and after every upgrade step.
#
#  1. Fresh installation: import database/arzware-pos-install.sql into a
#     scratch database, then `php artisan migrate`.
#  2. Existing installation: copy SOURCE_DB (a copy of production data, never
#     production itself) into a scratch database, then `php artisan migrate`.
#  3. Rollback: on the copy, roll back the last migration batch and migrate
#     again, proving the new migrations are reversible.
#
# Usage (from the application root, with a MySQL/MariaDB user that may create
# databases):
#   DB_USERNAME=root DB_PASSWORD=secret SOURCE_DB=pos_copy tools/upgrade/migration-check.sh
# SOURCE_DB is optional; without it, steps 2 and 3 are skipped.
# Scratch databases are named arzware_migcheck_* and dropped at the end.
set -euo pipefail

MYSQL_ARGS=(-h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "${DB_USERNAME:-root}")
[ -n "${DB_PASSWORD:-}" ] && MYSQL_ARGS+=("-p${DB_PASSWORD}")
FRESH=arzware_migcheck_fresh
COPY=arzware_migcheck_copy

sql() { mysql "${MYSQL_ARGS[@]}" "$@"; }
artisan() { DB_DATABASE="$1" php artisan "${@:2}" --no-interaction; }
pending() { artisan "$1" migrate:status | grep -c "Pending" || true; }
cleanup() { sql -e "DROP DATABASE IF EXISTS $FRESH; DROP DATABASE IF EXISTS $COPY;" || true; }
trap cleanup EXIT

php artisan config:clear >/dev/null

echo "== 1. Fresh installation"
sql -e "DROP DATABASE IF EXISTS $FRESH; CREATE DATABASE $FRESH CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sql "$FRESH" < database/arzware-pos-install.sql
artisan "$FRESH" migrate --force
echo "   pending migrations after migrate: $(pending "$FRESH")"

if [ -z "${SOURCE_DB:-}" ]; then
  echo "== 2-3 skipped (set SOURCE_DB to a copy of an existing installation)"
  exit 0
fi

echo "== 2. Existing installation (copy of $SOURCE_DB)"
sql -e "DROP DATABASE IF EXISTS $COPY; CREATE DATABASE $COPY CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysqldump "${MYSQL_ARGS[@]}" --single-transaction --routines "$SOURCE_DB" | sql "$COPY"
artisan "$COPY" migrate --force
echo "   pending migrations after migrate: $(pending "$COPY")"

echo "== 3. Roll back the last batch and migrate again"
artisan "$COPY" migrate:rollback --force
artisan "$COPY" migrate --force
echo "   pending migrations after re-migrate: $(pending "$COPY")"

echo "== Migration check passed"
