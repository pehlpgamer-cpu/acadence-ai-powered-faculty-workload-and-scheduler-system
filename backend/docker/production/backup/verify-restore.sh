#!/bin/sh
# Proves the latest dump restores: loads it into a scratch database, checks key tables, drops it.
# The live database is never touched. Exit code 0 means the backup is usable.
set -eu

latest="$(ls -1t /backups/acadence-*.dump 2>/dev/null | head -n 1)"
[ -n "${latest}" ] || { echo "No backups found in /backups." >&2; exit 1; }

scratch="restore_check_$(date -u +%s)"
trap 'dropdb --if-exists "${scratch}" >/dev/null 2>&1 || true' EXIT

createdb "${scratch}"
pg_restore --no-owner --single-transaction --dbname="${scratch}" "${latest}"

for table in migrations users academic_terms workload_schedules schedule_versions audit_logs; do
    count="$(psql --dbname="${scratch}" --tuples-only --no-align --command="select count(*) from ${table}")"
    echo "${table}: ${count} rows"
done

migrations="$(psql --dbname="${scratch}" --tuples-only --no-align --command='select count(*) from migrations')"
[ "${migrations}" -gt 0 ] || { echo "Restore check FAILED: no migrations recorded." >&2; exit 1; }
echo "Restore check passed for ${latest}."
