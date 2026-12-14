#!/usr/bin/env bash
# LaraMart Evrensel Linux Terminal Baslatici
# Kurulu terminali sirayla arar ve hedef scripti pencere hemen kapanmadan calistirir.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TARGET_SCRIPT="${1:-start.sh}"
FULL_TARGET="$SCRIPT_DIR/$TARGET_SCRIPT"

if [ ! -f "$FULL_TARGET" ]; then
    echo "Hedef script bulunamadi: $FULL_TARGET" >&2
    exit 1
fi

CMD="bash '$FULL_TARGET'; echo ''; read -r -p 'Cikmak icin Enter tusuna basin...'"

for term in x-terminal-emulator gnome-terminal kgx konsole xfce4-terminal alacritty kitty foot xterm; do
    if command -v "$term" >/dev/null 2>&1; then
        case "$term" in
            gnome-terminal|kgx) exec "$term" -- bash -c "$CMD" ;;
            konsole|xfce4-terminal|alacritty|xterm) exec "$term" -e bash -c "$CMD" ;;
            kitty|foot) exec "$term" bash -c "$CMD" ;;
            x-terminal-emulator) exec "$term" -e bash -c "$CMD" ;;
        esac
    fi
done

# Terminal bulunamazsa dogrudan mevcut kabukta calistir
exec bash "$FULL_TARGET"
