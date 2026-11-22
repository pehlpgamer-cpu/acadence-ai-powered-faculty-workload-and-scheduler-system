#!/bin/sh
# Dumps the database every BACKUP_INTERVAL_SECONDS (custom format, compressed) and
# deletes dumps older than BACKUP_RETENTION_DAYS. Uses the PG* environment variables.
set -eu

mkdir -p /backups
while true; do
    file="/backups/acadence-$(date -u +%Y%m%dT%H%M%SZ).dump"
    if pg_dump --format=custom --no-owner --file="${file}.partial"; then
        mv "${file}.partial" "${file}"
        echo "Backup written: ${file}"
    else
        rm -f "${file}.partial"
        echo "Backup FAILED at $(date -u)" >&2
    fi
    find /backups -name 'acadence-*.dump' -mtime +"${BACKUP_RETENTION_DAYS:-14}" -delete
    sleep "${BACKUP_INTERVAL_SECONDS:-86400}"
done
