#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/../.."

PORT="${PORT:-8765}"
WORK_DIRECTORY="$(mktemp -d)"
export DB_DATABASE="$WORK_DIRECTORY/sample-library.sqlite"
export APP_KEY="${APP_KEY:-base64:$(openssl rand -base64 32)}"
export SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync
export BASE_URL="http://127.0.0.1:$PORT"

touch "$DB_DATABASE"
php artisan migrate --force --quiet
php artisan db:seed --class=DemoSeeder --force --quiet
php artisan tinker --execute="require base_path('docs/screenshots/fixtures.php');" > /dev/null

php artisan serve --host=127.0.0.1 --port="$PORT" > "$WORK_DIRECTORY/server.log" 2>&1 &
SERVER_PID=$!
trap 'kill "$SERVER_PID" 2>/dev/null || true; rm -rf "$WORK_DIRECTORY"' EXIT

until curl -s -o /dev/null "$BASE_URL"; do sleep 0.5; done

node docs/screenshots/capture.mjs
