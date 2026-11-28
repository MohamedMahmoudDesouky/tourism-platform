#!/usr/bin/env bash
# Non-destructive backup: DB dump + uploads archive into ./backups/<timestamp>/.
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f .env ]] && { set -a; source .env; set +a; }

STAMP=$(date -u +%Y%m%d-%H%M%S)
DIR="${BACKUP_DIR:-./backups}/${COMPOSE_PROJECT_NAME:-tourism}-${STAMP}"
mkdir -p "$DIR"

echo "==> Dumping database (consistent snapshot, no downtime)..."
docker compose exec -T db mariadb-dump \
  --single-transaction --quick \
  -u root -p"${DB_ROOT_PASSWORD}" "${DB_NAME:-wordpress}" | gzip > "${DIR}/db.sql.gz"

echo "==> Archiving uploads..."
if docker compose exec -T wordpress test -d /var/www/html/wp-content/uploads; then
  docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content uploads > "${DIR}/uploads.tar.gz"
else
  echo "    (no uploads directory yet — skipped)"
fi

echo "==> Backup complete: ${DIR}"
echo "Retention is manual. To prune old backups, review then delete, e.g.:"
echo "  find ./backups -maxdepth 1 -type d -mtime +30   # review first"
