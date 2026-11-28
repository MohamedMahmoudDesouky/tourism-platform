#!/usr/bin/env bash
# First-time setup. Idempotent: never overwrites an existing installation.
set -euo pipefail
cd "$(dirname "$0")/../.."

if [[ ! -f .env ]]; then
  echo "ERROR: .env not found. Run: cp .env.example .env  (then edit credentials)." >&2
  exit 1
fi
set -a; source .env; set +a

WP="docker compose run --rm wpcli wp"

echo "==> Waiting for WordPress container..."
for i in $(seq 1 30); do
  if docker compose exec -T wordpress curl -fsS http://localhost/ >/dev/null 2>&1; then break; fi
  sleep 2
done

if $WP core is-installed >/dev/null 2>&1; then
  echo "==> WordPress already installed — skipping install (no data overwritten)."
else
  echo "==> Installing WordPress..."
  $WP core install \
    --url="${WP_SITE_URL}" --title="${WP_SITE_TITLE}" \
    --admin_user="${WP_ADMIN_USER}" --admin_password="${WP_ADMIN_PASSWORD}" \
    --admin_email="${WP_ADMIN_EMAIL}" --skip-email
fi

echo "==> Activating theme and plugin..."
$WP theme activate travel-starter
$WP plugin activate tourism-core
$WP rewrite structure '/%postname%/' --hard

echo "==> Seeding demo content (idempotent)..."
$WP eval-file /scripts/seed-demo.php

echo ""
echo "Done. Site:  ${WP_SITE_URL}"
echo "Admin: ${WP_SITE_URL}/wp-admin  (user: ${WP_ADMIN_USER})"
echo "Mailpit UI: http://localhost:${MAILPIT_PORT:-8025}"
echo "phpMyAdmin (optional): docker compose --profile tools up -d phpmyadmin"
