#!/usr/bin/env bash
# LaraMart Guvenli Guncelleyici (Yedek + Rollback + Doctor) — Linux & macOS

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$SCRIPT_DIR/lib/common.sh"

parse_common_flags "$@"
load_language
init_colors
init_logging
acquire_lock

print_header "LaraMart Guncelleme Araci — v${APP_VERSION}"
cd "$PROJECT_ROOT"

if ! command -v git >/dev/null 2>&1; then
    print_human_error "E301" "Git bulunamadi." \
        "Guncelleme yeni surumu Git deposundan kontrol eder." \
        "Paket yoneticinizle git kurun."
    exit 1
fi

CURRENT_COMMIT="$(git rev-parse --short HEAD)"
print_info "Mevcut surum: v${APP_VERSION} (commit ${CURRENT_COMMIT})"

if [ "$DRY_RUN" -eq 1 ]; then
    print_warn "$MSG_DRY_RUN_BANNER"
    print_info "  1. backups/ altina .env ve database.sqlite yedegi alinir."
    print_info "  2. git pull --ff-only ile son surum cekilir."
    print_info "  3. Bagimliliklar, arayuz ve migration guncellenir."
    print_info "  4. Otomatik doctor kontrolu calistirilir."
    print_ok "Dry-Run tamamlandi."
    exit 0
fi

if ! confirm_action "Otomatik yedek alip son surume guncellemek istiyor musunuz?"; then
    print_warn "$MSG_CANCELLED"
    exit 0
fi

STAMP="$(date '+%Y%m%d-%H%M%S')"
BACKUP_DIR="$PROJECT_ROOT/backups/$STAMP"
mkdir -p "$BACKUP_DIR"
[ -f ".env" ] && cp ".env" "$BACKUP_DIR/.env"
[ -f "database/database.sqlite" ] && cp "database/database.sqlite" "$BACKUP_DIR/database.sqlite"
printf '%s\n' "$CURRENT_COMMIT" > "$BACKUP_DIR/commit.txt"
print_ok "Otomatik yedek alindi: backups/${STAMP}"

rollback_update() {
    print_human_error "E302" "Guncelleme tamamlanamadi, yedekten geri donuluyor." \
        "Bir adim beklenmedik sekilde hata verdi." \
        "Yedeginiz backups/${STAMP} altinda guvende; logs/last-run.log dosyasini inceleyin."
    if [ -f "$BACKUP_DIR/database.sqlite" ]; then
        cp "$BACKUP_DIR/database.sqlite" "database/database.sqlite"
    fi
    exit 1
}

print_progress 1 4 "Depo guncelleniyor"
git pull --ff-only || rollback_update

print_progress 2 4 "Bagimliliklar ve arayuz guncelleniyor"
composer install --no-interaction --prefer-dist || rollback_update
npm ci || rollback_update
npm run build || rollback_update

print_progress 3 4 "Veritabani ve onbellekler guncelleniyor"
php artisan migrate --no-interaction || rollback_update
php artisan optimize >/dev/null 2>&1 || true

print_progress 4 4 "Otomatik saglik kontrolu (doctor)"
bash "$SCRIPT_DIR/doctor.sh" --quiet || true
print_ok "Guncelleme basariyla tamamlandi!"
