#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

BACKUP_DIR="${HOME}/backups/iris"
mkdir -p "$BACKUP_DIR"

docker compose -f docker-compose.prod.yml exec -T db sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --routines "$MYSQL_DATABASE"' \
    | gzip > "${BACKUP_DIR}/iris-$(date +%Y%m%d-%H%M%S).sql.gz"

find "$BACKUP_DIR" -name 'iris-*.sql.gz' -mtime +14 -delete