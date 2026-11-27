#!/bin/bash
set -euo pipefail
umask 077

state=$(cd -- "$(dirname -- "$0")" && pwd -P)
site=$(dirname -- "$state")
domain=$(basename -- "$site")
app="$site/acadence"
public="$site/public_html"
php=/opt/alt/php84/usr/bin/php
lock="$state/deploy.lock"
recovery="$state/recovery-required"

fail() {
    echo "$*" >&2
    exit 1
}

[[ $(basename -- "$state") == .acadence-deploy && "$domain" == acadence.projectsmiledentalclinic.com ]] || fail 'Unexpected deployment target.'

artisan() { "$php" "$app/artisan" "$@" --no-interaction; }
helper() { "$php" "$state/deploy.php" "$@"; }

preflight() {
    local tool
    for tool in curl flock mktemp mysqldump rsync sha256sum tar; do
        command -v "$tool" >/dev/null || fail "Missing server tool: $tool"
    done
    [[ -x "$php" && -s "$app/.env" && -f "$app/artisan" && -f "$app/start.sh" ]] || fail 'Acadence is not installed at the expected path.'
    [[ -d "$app/storage" && -d "$public/assets" && -f "$public/index.html" && -f "$public/index.php" && -f "$public/.htaccess" ]] || fail 'The live release layout is incomplete.'
    [[ ! -L "$app" && ! -L "$public" && ! -L "$public/assets" ]] || fail 'Unexpected symbolic link in the live release layout.'
    [[ ! -e "$recovery" ]] || fail 'An interrupted release needs operator recovery.'
    [[ -n $(find "$state" -maxdepth 1 -name cron-ready -mmin -5 -print) ]] || fail 'The coordinated hPanel cron has not run in the past five minutes.'
    "$php" -r 'exit(class_exists(ZipArchive::class) ? 0 : 1);' || fail 'PHP ZipArchive is unavailable.'
    helper check "$app"
    echo "Hostinger preflight passed for $domain."
}

fetch() {
    curl --fail --silent --show-error --compressed --connect-timeout 10 --max-time 30 \
        -H 'Cache-Control: no-cache' "$@"
}

sync_app() {
    rsync -ac --delete --chmod=D755,F644 --exclude='/.env' --exclude='/.env.*' --exclude='/storage/' "$1/" "$2/"
}

sync_public() {
    local from=$1 to=$2
    mkdir -p -- "$to/assets"
    chmod 755 -- "$to/assets"
    rsync -ac --delete --chmod=D755,F644 "$from/assets/" "$to/assets/" || return
    rsync -ac --chmod=F644 "$from/.htaccess" "$from/index.php" "$from/index.html" "$to/"
}

if [[ ${1:-} == cron && -z ${SSH_ORIGINAL_COMMAND+x} ]]; then
    exec 9>"$lock"
    flock -s -n -E 75 9 || { result=$?; [[ $result == 75 ]] && exit 0; exit "$result"; }
    [[ ! -e "$recovery" ]] || exit 0
    touch "$state/cron-ready"
    exec /bin/sh "$app/start.sh"
fi

[[ $# == 0 ]] || fail 'Unexpected deployment arguments.'
if [[ ${SSH_ORIGINAL_COMMAND:-} == preflight ]]; then
    [[ -f "$lock" ]] || fail 'The coordinated hPanel cron has not initialized the lock.'
    exec 9<"$lock"
    flock -s -n 9 || fail 'A deployment is already in progress.'
    preflight
    health=$(fetch "https://$domain/up")
    [[ "$health" == *'Application up'* ]] || fail 'Unexpected response from Laravel health check.'
    exit 0
fi

[[ ${SSH_ORIGINAL_COMMAND:-} =~ ^deploy\ ([1-9][0-9]{0,8})\ ([a-f0-9]{40})\ ([a-f0-9]{64})$ ]] || fail 'Unsupported deployment command.'
run=${BASH_REMATCH[1]} commit=${BASH_REMATCH[2]} expected=${BASH_REMATCH[3]}
exec 9>"$lock"
flock -w 690 9 || fail 'Timed out waiting for release or cron work to finish.'
preflight

if [[ -f "$state/last-release" ]]; then
    read -r previous_run previous_commit < "$state/last-release"
    [[ $previous_run =~ ^[1-9][0-9]{0,8}$ && $previous_commit =~ ^[a-f0-9]{40}$ ]] || fail 'Invalid last-release record.'
    if (( run < previous_run )); then
        fail 'This workflow run is older than the deployed release.'
    elif (( run == previous_run )); then
        [[ "$commit" == "$previous_commit" ]] || fail 'Workflow run does not match the deployed commit.'
        echo "Release $commit is already deployed."
        exit 0
    fi
fi

work=$(mktemp -d "$state/incoming.XXXXXXXX")
backup=$(mktemp -d "$state/backup.$run.XXXXXXXX")
armed=0
changed=0
restore_code() {
    tar -xzf "$backup/code.tar.gz" -C "$work" || return
    sync_app "$work/acadence" "$app" && sync_public "$work/public_html" "$public"
}

rollback() {
    local result=$?
    trap - EXIT
    if (( result != 0 && armed )); then
        if [[ -e "$backup/migration-started" ]]; then
            artisan down >/dev/null 2>&1 || echo 'Could not reassert Laravel maintenance mode.' >&2
            echo "Migration was started. Maintenance is active. Recovery backup: $backup" >&2
        elif { (( ! changed )) || restore_code; } && artisan up; then
            rm -f -- "$recovery"
            echo "Previous release restored. Backup: $backup" >&2
        else
            echo "Rollback needs operator attention. Recovery backup: $backup" >&2
        fi
    fi
    rm -rf -- "$work"
    if (( result != 0 && ! armed )); then
        rm -rf -- "$backup"
    fi
    exit "$result"
}
trap rollback EXIT
trap 'exit 1' HUP INT TERM

cat > "$work/release.zip"
actual=$(sha256sum "$work/release.zip")
[[ ${actual%% *} == "$expected" ]] || fail 'Release checksum mismatch.'
mkdir -p "$work/release" "$work/previous/acadence" "$work/previous/public_html"
helper extract "$work/release.zip" "$work/release"
release="$work/release"
helper assets "$release/public_html" > "$work/assets"
sync_app "$app" "$work/previous/acadence"
sync_public "$public" "$work/previous/public_html"
tar -czf "$backup/code.tar.gz" -C "$work/previous" acadence public_html
rm -rf -- "$work/previous"
printf '%s\n' "$backup" > "$work/recovery-required"
armed=1
mv -- "$work/recovery-required" "$recovery"
bypass=api/$("$php" -r 'echo bin2hex(random_bytes(24));')
artisan down --secret="$bypass" >/dev/null
changed=1
sync_app "$release/acadence" "$app"

pending=$(helper pending "$app")
case "$pending" in
    yes)
        helper backup "$app" "$backup/database.sql"
        ACADENCE_MIGRATION_MARKER="$backup/migration-started" /bin/sh "$app/release.sh"
        ;;
    no) /bin/sh "$app/release.sh" ;;
    *) fail 'Could not determine migration status.' ;;
esac

sync_public "$release/public_html" "$public"
fetch --cookie-jar "$work/cookies" "https://$domain/$bypass" >/dev/null
fetch --cookie "$work/cookies" "https://$domain/up?release=$commit" > "$work/health"
grep -Fq 'Application up' "$work/health" || fail 'Unexpected response from Laravel health check.'
fetch "https://$domain/?release=$commit" > "$work/index.html"
cmp -s "$work/index.html" "$release/public_html/index.html" || fail 'The served entry page does not match the release.'
while IFS= read -r asset; do
    fetch "https://$domain$asset" > "$work/asset"
    cmp -s "$work/asset" "$release/public_html$asset" || fail "The served asset does not match the release: $asset"
done < "$work/assets"

printf '%s %s\n' "$run" "$commit" > "$work/last-release"
artisan up
mv -f -- "$work/last-release" "$state/last-release"
rm -f -- "$recovery"
armed=0
for older in "$state"/backup.*; do
    if [[ "$older" != "$backup" && -d "$older" && ! -L "$older" && $(basename -- "$older") =~ ^backup\.[1-9][0-9]{0,8}\.[a-zA-Z0-9]{8}$ ]]; then
        rm -rf -- "$older" || echo "Could not remove old backup: $older" >&2
    fi
done
echo "Deployed $commit to $domain. Recovery backup: $backup"
