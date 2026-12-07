#!/bin/sh
# Nightly logical backup → age encrypt → rclone to Hetzner Storage Box (doc 21.5)
set -eu

STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
TARGET="/backups/pg/${STAMP}"
mkdir -p "$TARGET" /backups/wal

echo "[backup] starting pg_dump at ${STAMP}"
PGPASSWORD="${POSTGRES_PASSWORD}" pg_dump \
  -h "${POSTGRES_HOST:-postgres}" \
  -U "${POSTGRES_USER}" \
  -d "${POSTGRES_DB}" \
  -Fc \
  -f "${TARGET}/dump.pgcustom"

echo "[backup] dump size: $(du -h "${TARGET}/dump.pgcustom" | awk '{print $1}')"

if [ -n "${BACKUP_ENCRYPTION_AGE_PUBLIC_KEY:-}" ] && command -v age >/dev/null 2>&1; then
  age -r "${BACKUP_ENCRYPTION_AGE_PUBLIC_KEY}" -o "${TARGET}/dump.pgcustom.age" "${TARGET}/dump.pgcustom"
  rm -f "${TARGET}/dump.pgcustom"
  UPLOAD_FILE="${TARGET}/dump.pgcustom.age"
else
  UPLOAD_FILE="${TARGET}/dump.pgcustom"
fi

if [ -n "${BACKUP_RCLONE_REMOTE:-}" ] && command -v rclone >/dev/null 2>&1; then
  echo "[backup] uploading to ${BACKUP_RCLONE_REMOTE}"
  rclone copy "${UPLOAD_FILE}" "${BACKUP_RCLONE_REMOTE}/postgres/${STAMP}/"
fi

find /backups/pg -mindepth 1 -maxdepth 1 -type d -mtime +"${BACKUP_RETENTION_DAYS:-30}" -exec rm -rf {} +

date -u +%Y-%m-%dT%H:%M:%SZ > /backups/LAST_SUCCESS

echo "[backup] completed ${STAMP}"
