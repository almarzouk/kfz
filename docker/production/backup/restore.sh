#!/bin/sh
# Restore Postgres from latest logical backup (target: staging drill < 30 min)
set -eu

BACKUP_ROOT="${1:-/backups/pg}"
LATEST="$(ls -1dt "${BACKUP_ROOT}"/*/ 2>/dev/null | head -n1 || true)"

if [ -z "${LATEST}" ]; then
  echo "No backup directory found under ${BACKUP_ROOT}" >&2
  exit 1
fi

echo "Restoring from ${LATEST}"

if [ -f "${LATEST}/dump.pgcustom.age" ]; then
  if [ -z "${BACKUP_ENCRYPTION_AGE_PRIVATE_KEY:-}" ]; then
    echo "Age-encrypted backup requires BACKUP_ENCRYPTION_AGE_PRIVATE_KEY" >&2
    exit 1
  fi
  echo "${BACKUP_ENCRYPTION_AGE_PRIVATE_KEY}" | age -d -i - -o /tmp/restore.pgcustom "${LATEST}/dump.pgcustom.age"
  DUMP=/tmp/restore.pgcustom
else
  DUMP="${LATEST}/dump.pgcustom"
fi

PGPASSWORD="${POSTGRES_PASSWORD}" pg_restore \
  -h "${POSTGRES_HOST:-postgres}" \
  -U "${POSTGRES_USER}" \
  -d "${POSTGRES_DB}" \
  --clean \
  --if-exists \
  --no-owner \
  "${DUMP}"

echo "Restore completed from ${LATEST}"
