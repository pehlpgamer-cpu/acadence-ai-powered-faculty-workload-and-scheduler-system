#!/bin/bash
set -euo pipefail

source_dir=$(cd -- "$(dirname -- "$0")/.." && pwd)
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT
export TEST_SITE="$scratch/acadence.projectsmiledentalclinic.com"
export TEST_PHP=${PHP_WITH_ZIP:-$(command -v php)}
state="$TEST_SITE/.acadence-deploy"
app="$TEST_SITE/acadence"
public="$TEST_SITE/public_html"
mkdir -p "$state" "$app/storage" "$public/assets" "$public/.well-known" "$scratch/bin"
sed "s|^php=.*|php=$scratch/bin/fixture-php|" "$source_dir/deploy.sh" > "$state/deploy.sh"
cp "$source_dir/deploy.php" "$state/"
touch "$app/artisan" "$app/start.sh" "$public/.htaccess" "$public/index.php"
printf 'live key\n' > "$app/.env"
printf 'live storage\n' > "$app/storage/keep"
printf 'live verification\n' > "$public/.well-known/keep"
printf 'old code\n' > "$app/version"
printf 'old page\n' > "$public/index.html"

cat > "$scratch/bin/fixture-php" <<'SH'
#!/bin/bash
set -eu
case "$1" in
    -r) if [[ "$2" == *random_bytes* ]]; then echo example-bypass; fi ;;
    */artisan)
        case "$2" in
            down) touch "$TEST_SITE/maintenance" ;;
            up) rm -f "$TEST_SITE/maintenance" ;;
            *) exit 2 ;;
        esac ;;
    */deploy.php)
        case "$2" in
            check) test ! -e "$TEST_SITE/maintenance" ;;
            pending) echo "$TEST_PENDING" ;;
            backup) [[ $TEST_FAILURE != backup ]] && echo backup > "$4" ;;
            extract|assets)
                if [[ "$TEST_PHP" == *.exe ]]; then
                    set -- "$(wslpath -w "$1")" "$2" "$(wslpath -w "$3")" "${4:+$(wslpath -w "$4")}"
                    set -o pipefail
                    "$TEST_PHP" "$@" | tr -d '\r'
                    exit
                fi
                exec "$TEST_PHP" "$@" ;;
            *) exit 2 ;;
        esac ;;
    *) exit 2 ;;
esac
SH
cat > "$scratch/bin/curl" <<'SH'
#!/bin/bash
set -eu
asset=${!#}
case "$asset" in
    */up\?*|*/up) [[ $TEST_FAILURE != health ]] && echo 'Application up' ;;
    */api/example-bypass) : ;;
    */\?*) cat "$TEST_SITE/public_html/index.html" ;;
    */assets/*) cat "$TEST_SITE/public_html/assets/${asset##*/}" ;;
    *) exit 2 ;;
esac
SH
printf '#!/bin/sh\nexit 0\n' > "$scratch/bin/mysqldump"
chmod +x "$scratch/bin/"*
export PATH="$scratch/bin:$PATH"

python3 - "$scratch" <<'PY'
import sys
from pathlib import Path
from zipfile import ZipFile

path = Path(sys.argv[1])
with ZipFile(path / 'release.zip', 'w') as archive:
    for name, body in {
        'acadence/artisan': '',
        'acadence/start.sh': '',
        'acadence/release.sh': 'if [ -n "${ACADENCE_MIGRATION_MARKER:-}" ]; then touch "$ACADENCE_MIGRATION_MARKER"; fi\ntest "$TEST_FAILURE" != migration\n',
        'acadence/vendor/autoload.php': '',
        'acadence/version': 'new code\n',
        'public_html/index.html': '<script src="/assets/entry.js"></script>\n',
        'public_html/index.php': '',
        'public_html/.htaccess': '',
        'public_html/assets/entry.js': 'console.log("release")\n',
    }.items():
        archive.writestr(name, body)
with ZipFile(path / 'bad.zip', 'w') as archive:
    archive.writestr('acadence/../escape', 'invalid entry')
PY

publish() {
    local number=$1 file=$2 hash=${3:-}
    if [[ -z "$hash" ]]; then
        hash=$(sha256sum "$file")
    fi
    SSH_ORIGINAL_COMMAND="deploy $number 1111111111111111111111111111111111111111 ${hash%% *}" \
        bash "$state/deploy.sh" < "$file"
}
expect_failure() {
    local message=$1
    shift
    if "$@" > "$scratch/log" 2>&1; then
        echo "Expected failure: $message" >&2
        return 1
    fi
    grep -F "$message" "$scratch/log" || { cat "$scratch/log" >&2; return 1; }
}

export TEST_PENDING=no TEST_FAILURE=none
bash "$state/deploy.sh" cron
test -f "$state/cron-ready"
SSH_ORIGINAL_COMMAND=preflight bash "$state/deploy.sh"
expect_failure 'Unsupported deployment command.' env SSH_ORIGINAL_COMMAND=whoami bash "$state/deploy.sh"
expect_failure 'Release checksum mismatch.' publish 1 "$scratch/release.zip" "$(printf '%064d' 0)"
expect_failure 'Unexpected or duplicate ZIP entry.' publish 1 "$scratch/bad.zip"
test "$(cat "$app/version")" = 'old code'

export TEST_PENDING=yes TEST_FAILURE=backup
expect_failure 'Previous release restored.' publish 1 "$scratch/release.zip"
test "$(cat "$app/version")" = 'old code'
test ! -e "$state/recovery-required"

export TEST_PENDING=no TEST_FAILURE=health
expect_failure 'Previous release restored.' publish 1 "$scratch/release.zip"
test "$(cat "$public/index.html")" = 'old page'
test ! -e "$public/assets/entry.js"
test ! -e "$TEST_SITE/maintenance"

export TEST_PENDING=yes TEST_FAILURE=none
publish 2 "$scratch/release.zip"
test "$(cat "$app/version")" = 'new code'
test "$(cat "$app/.env")" = 'live key'
test "$(cat "$app/storage/keep")" = 'live storage'
test "$(cat "$public/.well-known/keep")" = 'live verification'
test -n "$(find "$state" -name code.tar.gz -print)"
test -n "$(find "$state" -name database.sql -print)"
test -f "$state/last-release"
expect_failure 'older than the deployed release' publish 1 "$scratch/release.zip"
publish 2 "$scratch/release.zip"

export TEST_FAILURE=migration
expect_failure 'Migration was started. Maintenance is active.' publish 3 "$scratch/release.zip"
test -f "$TEST_SITE/maintenance"
test -f "$state/recovery-required"
test -f "$(cat "$state/recovery-required")/database.sql"
expect_failure 'interrupted release needs operator recovery' publish 4 "$scratch/release.zip"
