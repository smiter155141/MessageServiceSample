#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

cd "$ROOT_DIR"

echo "===== PHP 語法檢查 ====="

./docker/compose.sh exec -T php sh -c '
    set -e

    find /var/www/html \
        -type d \( \
            -name vendor \
            -o -name storage \
            -o -path "*/bootstrap/cache" \
        \) -prune -o \
        -type f -name "*.php" -print |
    while IFS= read -r file; do
        php -l "$file" > /dev/null || {
            echo "語法錯誤：$file"
            exit 1
        }
    done
'

echo "PHP 語法檢查通過。"
