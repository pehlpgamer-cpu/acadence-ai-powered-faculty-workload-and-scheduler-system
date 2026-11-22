#!/bin/sh
# Restores a dump over the live database: restore.sh /backups/acadence-<stamp>.dump
# Stop web, php-fpm, queue-worker and scheduler first so nothing writes during the restore.
set -eu

file="${1:?Usage: restore.sh /backups/acadence-<stamp>.dump}"
[ -f "${file}" ] || { echo "No such dump: ${file}" >&2; exit 1; }

pg_restore --clean --if-exists --no-owner --single-transaction --dbname="${PGDATABASE}" "${file}"
echo "Restored ${file} into ${PGDATABASE}."
