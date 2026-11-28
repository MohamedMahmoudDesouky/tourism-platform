#!/usr/bin/env bash
# DESTRUCTIVE: overwrites the current database and uploads with a backup.
# Requires explicit typed confirmation. Usage: restore.sh <backup-dir> [new-site-url]
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f .env ]] && { set -a; source .env; set +a; }

DIR="${1:?Usage: restore.sh <backup-dir> [new-site-url]}"
NEW_URL="${2:-}"
[[ -f "${DIR}/db.sql.gz" ]] || { echo "Missing ${DIR}/db.sql.gz" >&2; exit 1; }

echo "WARNING: This will OVERWRITE database '${DB_NAME:-wordpress}' and the uploads directory."
echo "Backup source: ${DIR}"
read -r -p "Type RESTORE to continue: " CONFIRM
[[ "$CONFIRM" == "RESTORE" ]] || { echo "Aborted."; exit 1; }

echo "==> Importing database..."
gunzip -c "${DIR}/db.sql.gz" | docker compose exec -T db mariadb -u root -p"${DB_ROOT_PASSWORD}" "${DB_NAME:-wordpress}"

if [[ -f "${DIR}/uploads.tar.gz" ]]; then
  echo "==> Restoring uploads..."
  docker compose exec -T wordpress tar -xzf - -C /var/www/html/wp-content < "${DIR}/uploads.tar.gz"
fi

if [[ -n "$NEW_URL" ]]; then
  echo "==> Rewriting site URL to ${NEW_URL}..."
  docker compose run --rm wpcli wp search-replace --all-tables --precise "$(docker compose run --rm wpcli wp option get siteurl)" "$NEW_URL"
fi

docker compose run --rm wpcli wp cache flush
echo "==> Restore complete. Verify the site and log in again."
