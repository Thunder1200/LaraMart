#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
bash "./scripts/shared/unix/uninstall.sh" "$@"
printf '\nCikmak icin Enter tusuna basin...'
read -r _
