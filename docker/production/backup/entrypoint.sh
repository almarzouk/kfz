#!/bin/sh
set -eu

apk add --no-cache postgresql-client rclone age dcron

chmod +x /backup/run-backup.sh /backup/restore.sh

echo "0 2 * * * /backup/run-backup.sh >> /var/log/backup.log 2>&1" > /etc/crontabs/root

echo "[backup] scheduler started (02:00 UTC daily)"
crond -f -l 8
