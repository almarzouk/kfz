#!/usr/bin/env bash
# Health-gated production deploy (doc 21.3) — zero-downtime via Traefik healthchecks + compose --wait
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="${ROOT}/production/compose.prod.yml"
ENV_FILE="${ENV_FILE:-/etc/werkstattos/production.env}"
SMOKE_SCRIPT="${ROOT}/production/smoke.sh"
IMAGE_TAG="${IMAGE_TAG:-latest}"

export API_IMAGE="${API_IMAGE:-ghcr.io/${GITHUB_REPOSITORY:-werkstattos/werkstattos}/api:${IMAGE_TAG}}"
export WEB_IMAGE="${WEB_IMAGE:-ghcr.io/${GITHUB_REPOSITORY:-werkstattos/werkstattos}/web:${IMAGE_TAG}}"
export ADMIN_IMAGE="${ADMIN_IMAGE:-ghcr.io/${GITHUB_REPOSITORY:-werkstattos/werkstattos}/admin:${IMAGE_TAG}}"

compose() {
  docker compose -f "${COMPOSE_FILE}" --env-file "${ENV_FILE}" "$@"
}

echo "==> Pulling images (${IMAGE_TAG})"
compose pull api web admin horizon scheduler

echo "==> Running migrations"
compose run --rm --no-deps --entrypoint php api artisan migrate --force --no-interaction

echo "==> Graceful Horizon restart signal"
compose exec -T horizon php artisan horizon:terminate || true

echo "==> Rolling update (wait for healthchecks)"
compose up -d --remove-orphans --wait api web admin horizon scheduler

echo "==> Post-deploy smoke"
API_BASE_URL="${API_BASE_URL:-https://${API_HOST:-api.example.test}}" \
APP_BASE_URL="${APP_BASE_URL:-https://${APP_HOST:-app.example.test}}" \
  bash "${SMOKE_SCRIPT}"

echo "==> Deploy complete (${IMAGE_TAG})"
