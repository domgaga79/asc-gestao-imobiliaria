#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
asc_tmp="$(mktemp -d)"
asc_pid=''
trap 'if [ -n "$asc_pid" ]; then kill "$asc_pid" 2>/dev/null || true; fi; rm -rf "$asc_tmp"' EXIT
export APP_ENV=testing APP_DEBUG=false SESSION_SECURE_COOKIE=false
export ASC_PRIVATE_STORAGE="$asc_tmp/files"
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
export ASC_TEST_URL="${ASC_TEST_URL:-http://127.0.0.1:8924}"
export APP_URL="$ASC_TEST_URL"
export DB_CONNECTION="${ASC_SMOKE_DB_CONNECTION:-sqlite}"
if [ "$DB_CONNECTION" = sqlite ]; then
    export DB_DATABASE="$asc_tmp/db.sqlite"
    touch "$DB_DATABASE"
else
    : "${DB_DATABASE:?Informe um banco de testes vazio}"
fi
php artisan migrate --force
php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); App\Models\User::create(["name"=>"Admin teste","email"=>"admin@example.test","password"=>"SmokeTestPass123","role"=>"admin","active"=>true]);'
php artisan legaliza:demo admin@example.test
php artisan legaliza:demo admin@example.test
php -S "${ASC_TEST_URL#http://}" -t public tests/router.php > "$asc_tmp/server.log" 2>&1 &
asc_pid=$!
for attempt in {1..20}; do
    if curl --silent --fail "$ASC_TEST_URL/up" >/dev/null; then break; fi
    sleep 0.3
done
if ! (python3 tests/smoke.py && python3 tests/legaliza_smoke.py); then
    cat "$asc_tmp/server.log"
    exit 1
fi
