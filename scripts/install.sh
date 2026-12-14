#!/usr/bin/env bash
# LaraMart Onayli, Idempotent ve Cross-Platform Kurulum — Linux & macOS

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$SCRIPT_DIR/lib/common.sh"

parse_common_flags "$@"
load_language
init_colors
init_logging
detect_platform
acquire_lock

print_header "LaraMart Kurulum Sihirbazi — v${APP_VERSION}"

if [ "$DRY_RUN" -eq 1 ]; then
    print_warn "$MSG_DRY_RUN_BANNER"
fi

print_info "Sistem: ${DISTRO_NAME} ${DISTRO_VERSION} (${OS_ARCH}) | Paket Yoneticisi: ${PKG_MANAGER}"

if ! command -v php >/dev/null 2>&1; then
    if [ "$IS_IMMUTABLE" -eq 1 ]; then
        print_human_error "E101" "PHP 8.3+ bulunamadi." \
            "Degistirilemez (immutable) sistemlerde sistem paketi yerine kullanici alani onerilir." \
            "Homebrew (brew install php) veya Distrobox icinde PHP 8.3+ kurun."
    elif [ "$PKG_MANAGER" = "apt" ]; then
        print_human_error "E101" "PHP 8.3+ bulunamadi." \
            "LaraMart calismak icin PHP 8.3+ gerektirir." \
            "sudo apt update && sudo apt install -y php8.3 php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-gd"
    elif [ "$PKG_MANAGER" = "dnf" ]; then
        print_human_error "E101" "PHP 8.3+ bulunamadi." \
            "LaraMart calismak icin PHP 8.3+ gerektirir." \
            "sudo dnf install -y php php-pdo php-mbstring php-xml php-gd"
    elif [ "$PKG_MANAGER" = "pacman" ]; then
        print_human_error "E101" "PHP 8.3+ bulunamadi." \
            "LaraMart calismak icin PHP 8.3+ gerektirir." \
            "sudo pacman -Syu php php-sqlite php-gd"
    else
        print_human_error "E101" "PHP 8.3+ bulunamadi." \
            "LaraMart calismak icin PHP 8.3+ gerektirir." \
            "Homebrew (brew install php) veya resmi PHP kaynagindan kurun."
    fi
    exit 1
fi

NEED_COMPOSER=0
NEED_NPM=0
NEED_ENV=0
NEED_DB=0
NEED_BUILD=0
EST_MB=0

[ ! -f "$PROJECT_ROOT/vendor/autoload.php" ] && NEED_COMPOSER=1 && EST_MB=$((EST_MB + 65))
[ ! -d "$PROJECT_ROOT/node_modules" ] && NEED_NPM=1 && EST_MB=$((EST_MB + 85))
[ ! -f "$PROJECT_ROOT/.env" ] && NEED_ENV=1
[ ! -f "$PROJECT_ROOT/database/database.sqlite" ] && NEED_DB=1
[ ! -f "$PROJECT_ROOT/public/build/manifest.json" ] && NEED_BUILD=1

print_info "Kurulum Plani (Mevcut bilesenler atlanir):"
[ "$NEED_COMPOSER" -eq 1 ] && print_info "  - Composer paketleri (vendor/): Laravel ve kutuphaneler (~65 MB)" || print_ok "Composer paketleri zaten kurulu."
[ "$NEED_NPM" -eq 1 ] && print_info "  - Node.js paketleri (node_modules/): Tailwind CSS & Vite (~85 MB)" || print_ok "Node.js paketleri zaten kurulu."
[ "$NEED_ENV" -eq 1 ] && print_info "  - .env yapilandirma dosyasi (<1 MB)" || print_ok ".env dosyasi mevcut (korunacak)."
[ "$NEED_DB" -eq 1 ] && print_info "  - Yerel SQLite veritabani ve 100 ornek urun (~2 MB)" || print_ok "Veritabani mevcut (korunacak)."
[ "$NEED_BUILD" -eq 1 ] && print_info "  - Arayuz derlemesi (public/build, ~1 MB)" || print_ok "Arayuz zaten derlenmis."
print_info "Toplam tahmini indirme boyutu: ~${EST_MB} MB"

if [ "$DRY_RUN" -eq 1 ]; then
    print_ok "Dry-Run tamamlandi. Hicbir degisiklik yapilmadi."
    exit 0
fi

if ! confirm_action "Yukaridaki kurulum adimlarini baslatmak istiyor musunuz?"; then
    print_warn "$MSG_CANCELLED"
    exit 0
fi

cd "$PROJECT_ROOT"

print_progress 1 5 "Yapilandirma (.env) hazirlaniyor"
ENV_EXISTED="true"
if [ "$NEED_ENV" -eq 1 ]; then
    ENV_EXISTED="false"
    cp .env.example .env
    chmod 600 .env
    php artisan key:generate --no-interaction >/dev/null
    print_ok ".env olusturuldu."
fi

print_progress 2 5 "PHP bagimliliklari kontrol ediliyor"
VENDOR_EXISTED="true"
if [ "$NEED_COMPOSER" -eq 1 ]; then
    VENDOR_EXISTED="false"
    composer install --no-interaction --prefer-dist
    print_ok "Composer paketleri kuruldu."
fi

print_progress 3 5 "Arayuz paketleri ve Vite build"
NODE_EXISTED="true"
if [ "$NEED_NPM" -eq 1 ]; then
    NODE_EXISTED="false"
    npm ci
fi
BUILD_EXISTED="true"
if [ "$NEED_BUILD" -eq 1 ]; then
    BUILD_EXISTED="false"
    npm run build
    print_ok "Arayuz derlendi."
fi

print_progress 4 5 "Veritabani ve ornek veriler hazirlaniyor"
DB_EXISTED="true"
if [ "$NEED_DB" -eq 1 ]; then
    DB_EXISTED="false"
    touch database/database.sqlite
    php artisan migrate:fresh --seed --no-interaction
    print_ok "Veritabani olusturuldu."
else
    php artisan migrate --no-interaction
fi

print_progress 5 5 "Manifest ve onbellek kaydediliyor"
php artisan optimize >/dev/null 2>&1 || true

ENV_HASH="$(compute_sha256 "$PROJECT_ROOT/.env")"
TMP_MANIFEST="$(mktemp)"
cat > "$TMP_MANIFEST" <<EOF
{
  "app": "LaraMart",
  "version": "${APP_VERSION}",
  "installed_at": "$(date '+%Y-%m-%dT%H:%M:%S%z')",
  "os": "${DISTRO_ID}",
  "items": [
    {"path": ".env", "existed_before": ${ENV_EXISTED}, "sha256": "${ENV_HASH}"},
    {"path": "vendor", "existed_before": ${VENDOR_EXISTED}, "sha256": null},
    {"path": "node_modules", "existed_before": ${NODE_EXISTED}, "sha256": null},
    {"path": "public/build", "existed_before": ${BUILD_EXISTED}, "sha256": null},
    {"path": "database/database.sqlite", "existed_before": ${DB_EXISTED}, "sha256": null}
  ]
}
EOF
mv "$TMP_MANIFEST" "$MANIFEST_FILE"

print_ok "LaraMart kurulumu tamamlandi!"
print_info "Baslatmak icin start.command (macOS) veya start.desktop (Linux) kullanin."
