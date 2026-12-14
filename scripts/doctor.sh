#!/usr/bin/env bash
# LaraMart Saglik Kontrolu (Doctor) — Linux & macOS (Bash 3.2+ uyumlu)

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$SCRIPT_DIR/lib/common.sh"

parse_common_flags "$@"
load_language
init_colors
init_logging
detect_platform

print_header "LaraMart Saglik Kontrolu (Doctor) — v${APP_VERSION}"

ERRORS=0
WARNINGS=0

print_info "Isletim Sistemi : ${DISTRO_NAME} ${DISTRO_VERSION} (${OS_ARCH})"
print_info "Paket Yoneticisi: ${PKG_MANAGER}"
print_info "Init Sistemi    : ${INIT_SYSTEM}"
print_info "Masaustu / Ekran: ${DESKTOP_ENV} (${DISPLAY_SERVER})"
if [ "$IS_IMMUTABLE" -eq 1 ]; then
    print_info "Degistirilemez (Immutable) sistem algilandi; kullanici alani araclar tercih edilir."
fi
printf '\n'

# 1. PHP 8.3+ kontrolu
if ! command -v php >/dev/null 2>&1; then
    ERRORS=$((ERRORS + 1))
    print_human_error "E101" "PHP bulunamadi." \
        "LaraMart calismak icin PHP 8.3 veya uzerine ihtiyac duyar." \
        "install.sh scriptini calistirin veya paket yoneticinizle ($PKG_MANAGER) PHP 8.3+ kurun."
else
    PHP_VER="$(php -r 'echo PHP_VERSION;')"
    PHP_OK="$(php -r 'echo version_compare(PHP_VERSION, "8.3.0", ">=") ? "1" : "0";')"
    if [ "$PHP_OK" != "1" ]; then
        ERRORS=$((ERRORS + 1))
        print_human_error "E102" "PHP surumu yetersiz (${PHP_VER})." \
            "Laravel 13 en az PHP 8.3 gerektirir." \
            "PHP 8.3 veya uzerine yukseltin."
    else
        print_ok "PHP ${PHP_VER} hazir."
    fi

    PHP_MODS="$(php -m 2>/dev/null || true)"
    for ext in pdo_sqlite mbstring openssl gd fileinfo; do
        if printf '%s\n' "$PHP_MODS" | grep -iq "^${ext}$"; then
            print_ok "PHP eklentisi aktif: ${ext}"
        else
            ERRORS=$((ERRORS + 1))
            print_human_error "E103" "PHP eklentisi eksik: ${ext}" \
                "Uygulama ve gorsel optimizasyonu bu eklenti olmadan calisamaz." \
                "Paket yoneticinizden php-${ext} paketini kurun."
        fi
    done
fi

# 2. Composer ve Node.js
if command -v composer >/dev/null 2>&1; then
    print_ok "Composer kurulu."
else
    WARNINGS=$((WARNINGS + 1))
    print_warn "Composer bulunamadi (kurulum ve guncelleme icin gereklidir)."
fi

if command -v node >/dev/null 2>&1; then
    print_ok "Node.js $(node -v) kurulu."
else
    WARNINGS=$((WARNINGS + 1))
    print_warn "Node.js bulunamadi (arayuz derlemesi icin gereklidir)."
fi

# 3. Proje dosyalari
if [ -f "$PROJECT_ROOT/.env" ]; then
    print_ok ".env yapilandirma dosyasi mevcut."
else
    WARNINGS=$((WARNINGS + 1))
    print_warn ".env dosyasi eksik. Cozum: scripts/install.sh calistirin."
fi

if [ -f "$PROJECT_ROOT/vendor/autoload.php" ]; then
    print_ok "PHP bagimliliklari (vendor/) kurulu."
else
    ERRORS=$((ERRORS + 1))
    print_human_error "E201" "PHP bagimliliklari (vendor) bulunamadi." \
        "Kurulum henuz tamamlanmamis." \
        "install.command veya install.desktop ile kurulumu calistirin."
fi

if [ -f "$PROJECT_ROOT/database/database.sqlite" ]; then
    print_ok "SQLite veritabani hazir."
else
    WARNINGS=$((WARNINGS + 1))
    print_warn "Veritabani dosyasi yok. Cozum: php artisan migrate:fresh --seed"
fi

if [ -f "$PROJECT_ROOT/public/build/manifest.json" ]; then
    print_ok "Arayuz varliklari (public/build) derlenmis."
else
    WARNINGS=$((WARNINGS + 1))
    print_warn "Arayuz derlenmemis. Cozum: npm run build"
fi

printf '\n'
if [ "$ERRORS" -eq 0 ]; then
    print_ok "Saglik kontrolu tamamlandi: 0 hata, ${WARNINGS} uyari."
    print_info "$MSG_PRIVACY_NOTE"
    exit 0
else
    print_human_error "E900" "Saglik kontrolunde ${ERRORS} hata, ${WARNINGS} uyari bulundu." \
        "Yukaridaki kirmizi eksikler giderilmeden uygulama acilmayabilir." \
        "Kurulum scriptini calistirin ve logs/last-run.log dosyasini kontrol edin."
    exit 1
fi
