#!/bin/sh
set -eu

ROOT=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
cd "$ROOT"

MODE=demo
for arg in "$@"; do
  case "$arg" in
    --demo) MODE=demo ;;
    --no-demo|--empty) MODE=empty ;;
    -h|--help)
      echo "Usage: ./scripts/install.sh [--demo|--no-demo]"
      echo "  --demo      Start the stack and load synthetic demo data (default)."
      echo "  --no-demo   Start the stack with an empty dataset and create one administrator."
      exit 0
      ;;
    *)
      echo "Unknown option: $arg" >&2
      exit 1
      ;;
  esac
done

if [ ! -f .env ]; then
  cp .env.example .env
fi

docker compose up -d --build
docker compose exec -T php composer install --no-interaction
docker compose exec -T php sh -c 'mkdir -p /var/www/html/web/sites/default/files /var/www/html/private/rental && printf "Require all denied\nDeny from all\nOptions -Indexes\n" > /var/www/html/private/.htaccess && chown -R www-data:www-data /var/www/html/web/sites/default/files /var/www/html/private && chmod -R ug+rwX /var/www/html/web/sites/default/files /var/www/html/private'

if ! docker compose exec -T php vendor/bin/drush status --field=bootstrap | grep -q successful; then
  docker compose exec -T php vendor/bin/drush site:install standard \
    --db-url="mysql://app:app@database/rental" \
    --account-name="admin@example.test" \
    --account-pass="DemoAdmin!2026" \
    --account-mail="admin@example.test" \
    --site-name="Rental Manager" \
    --locale=en \
    -y
fi

docker compose exec -T php php scripts/configure-settings.php
docker compose exec -T php vendor/bin/drush en rental_manager -y
docker compose exec -T php vendor/bin/drush cr

PORT=${APP_PORT:-8088}
if [ "$MODE" = demo ]; then
  docker compose exec -T php vendor/bin/drush rental:demo-reset
  docker compose exec -T php sh -c 'chown -R www-data:www-data /var/www/html/web/sites/default/files /var/www/html/private && chmod -R ug+rwX /var/www/html/web/sites/default/files /var/www/html/private'
  echo
  echo "Open http://127.0.0.1:${PORT} or http://<lan-ip>:${PORT}"
  echo "Demo login: admin@example.test / DemoAdmin!2026"
  exit 0
fi

if [ -z "${ADMIN_EMAIL:-}" ] || [ -z "${ADMIN_PASSWORD:-}" ]; then
  echo "Empty install requires ADMIN_EMAIL and ADMIN_PASSWORD." >&2
  echo "Example:" >&2
  echo "  ADMIN_EMAIL=admin@example.test ADMIN_PASSWORD='choose-a-password' ./scripts/install.sh --no-demo" >&2
  exit 1
fi

docker compose exec -T \
  -e ADMIN_EMAIL="$ADMIN_EMAIL" \
  -e ADMIN_PASSWORD="$ADMIN_PASSWORD" \
  php vendor/bin/drush rental:ensure-admin --email="$ADMIN_EMAIL" --password="$ADMIN_PASSWORD"

echo
echo "Open http://127.0.0.1:${PORT} or http://<lan-ip>:${PORT}"
echo "Sign in as ${ADMIN_EMAIL}"
