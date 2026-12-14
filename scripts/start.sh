#!/usr/bin/env bash
# LaraMart Hizli Sunucu Baslatici — Linux & macOS

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$SCRIPT_DIR/lib/common.sh"

parse_common_flags "$@"
load_language
init_colors
init_logging

PORT="${LARAMART_PORT:-8000}"

print_header "LaraMart Sunucu Baslatiliyor — v${APP_VERSION}"

if [ ! -f "$PROJECT_ROOT/vendor/autoload.php" ] || [ ! -f "$PROJECT_ROOT/.env" ]; then
    print_human_error "E202" "Kurulum henuz tamamlanmamis." \
        "vendor/ veya .env dosyasi bulunamadi." \
        "Once kurulum scriptini (install.command veya scripts/install.sh) calistirin."
    exit 1
fi

cd "$PROJECT_ROOT"

if [ ! -f "public/build/manifest.json" ]; then
    print_info "Arayuz derleniyor (npm run build)..."
    npm run build
fi

php artisan optimize >/dev/null 2>&1 || true

WORKER_PID=""
cleanup_server() {
    if [ -n "$WORKER_PID" ] && kill -0 "$WORKER_PID" 2>/dev/null; then
        kill "$WORKER_PID" 2>/dev/null || true
    fi
    print_info "Sunucu ve kuyruk sureci temiz sekilde kapatildi."
}
trap cleanup_server EXIT INT TERM

php artisan queue:work --sleep=3 --tries=1 >/dev/null 2>&1 &
WORKER_PID="$!"

print_ok "Site adresi : http://127.0.0.1:${PORT}"
print_ok "Performans  : WebP + Gzip + Cache-Control + SQLite WAL"
print_info "Kapatmak icin Ctrl+C yapin."
printf '\n'

if command -v open >/dev/null 2>&1; then
    (sleep 2 && open "http://127.0.0.1:${PORT}") >/dev/null 2>&1 &
elif command -v xdg-open >/dev/null 2>&1; then
    (sleep 2 && xdg-open "http://127.0.0.1:${PORT}") >/dev/null 2>&1 &
fi

export PHP_CLI_SERVER_WORKERS=4
php -S "127.0.0.1:${PORT}" -t public public/router-fast.php
