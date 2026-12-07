#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
API="$ROOT/api"
ENV_FILE="$API/.env"

if [[ ! -f "$ENV_FILE" ]]; then
  cp "$API/.env.example" "$ENV_FILE"
  (cd "$API" && php artisan key:generate --ansi)
fi

echo "→ Waiting for Postgres..."
until docker compose -f "$ROOT/docker-compose.dev.yml" exec -T postgres pg_isready -U werkstattos -d werkstattos >/dev/null 2>&1; do
  sleep 1
done

echo "→ Running migrations..."
(cd "$API" && php artisan migrate --force --ansi)

echo "→ Dev services ready."
echo "  Postgres   localhost:5432"
echo "  Redis      localhost:6379"
echo "  MinIO      http://localhost:9000 (console :9001)"
echo "  Mailpit    http://localhost:8025"
echo "  Gotenberg  http://localhost:3100"
