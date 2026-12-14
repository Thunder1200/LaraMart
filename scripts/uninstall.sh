#!/usr/bin/env bash
# LaraMart Iz Birakmayan Uninstaller — Linux & macOS

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$SCRIPT_DIR/lib/common.sh"

parse_common_flags "$@"
load_language
init_colors
init_logging
acquire_lock

print_header "LaraMart Kaldirma Araci (Uninstaller) — v${APP_VERSION}"
print_info "Kullanici dosyalari (user-data/) ve onceden kurulu programlar kesinlikle korunur."

CANDIDATES="vendor node_modules public/build bootstrap/cache/config.php bootstrap/cache/routes-v7.php"

if [ "$DRY_RUN" -eq 1 ]; then
    print_warn "$MSG_DRY_RUN_BANNER"
    for rel in $CANDIDATES; do
        if [ -e "$PROJECT_ROOT/$rel" ]; then
            print_info "  [Silinecek] $rel"
        fi
    done
    print_ok "Dry-Run tamamlandi. Hicbir dosya silinmedi."
    exit 0
fi

MODE="1"
if [ "$NON_INTERACTIVE" -eq 0 ]; then
    printf '\nSecenekler:\n'
    printf '  [1] Bu projeden once olmayan her seyi sil\n'
    printf '  [2] Tek tek sec\n'
    printf '  [3] Onizleme (hicbir sey silmeden cik)\n'
    printf 'Seciminiz [1/2/3]: '
    read -r MODE || MODE="3"
fi

if [ "$MODE" = "3" ]; then
    print_info "Onizleme secildi, hicbir dosya silinmedi."
    exit 0
fi

for rel in $CANDIDATES; do
    [ -z "$rel" ] && continue
    target="$PROJECT_ROOT/$rel"
    [ ! -e "$target" ] && continue

    # Bos degisken ve kok dizin disi koruma
    case "$target" in
        "$PROJECT_ROOT"/*) ;;
        *) print_warn "Guvenlik nedeniyle atlandi: $rel"; continue ;;
    esac

    if [ "$MODE" = "2" ]; then
        if ! confirm_action "$rel silinsin mi?"; then
            print_info "Korundu: $rel"
            continue
        fi
    fi

    rm -rf "$target"
    print_ok "Silindi: $rel"
done

if [ -f "$MANIFEST_FILE" ] && confirm_action "Kurulum manifesti (.install-manifest.json) silinsin mi?"; then
    rm -f "$MANIFEST_FILE"
fi

print_ok "Kaldirma tamamlandi. Kullanici dosyalari korundu."
