#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
API="$ROOT/api"

echo "→ Health check..."
curl -sf "http://127.0.0.1:8000/api/v1/health" | grep -q '"status"'

echo "→ Mailpit reachable..."
curl -sf "http://127.0.0.1:8025/api/v1/info" >/dev/null

echo "→ Gotenberg health..."
curl -sf "http://127.0.0.1:3100/health" >/dev/null

echo "→ MinIO upload probe..."
(cd "$API" && php artisan dev:probe-storage)

echo "→ Gotenberg PDF probe..."
(cd "$API" && php artisan dev:probe-pdf)

echo "✓ All dev probes passed."
