#!/usr/bin/env bash
set -euo pipefail

API_BASE_URL="${API_BASE_URL:?set API_BASE_URL}"
APP_BASE_URL="${APP_BASE_URL:?set APP_BASE_URL}"

echo "Smoke: GET ${API_BASE_URL}/api/v1/health"
HEALTH="$(curl -fsS "${API_BASE_URL}/api/v1/health")"
echo "${HEALTH}" | grep -q '"status":"ok"'
echo "${HEALTH}" | grep -q '"queue":true'

echo "Smoke: GET ${APP_BASE_URL}/login"
curl -fsS "${APP_BASE_URL}/login" | grep -qi '<html'

echo "Smoke checks passed"
