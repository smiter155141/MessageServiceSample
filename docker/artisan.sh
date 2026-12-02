
#!/usr/bin/env bash

# 發生錯誤時立即停止。
set -e

# 取得目前主機使用者的 UID/GID。
HOST_UID="$(id -u)"
HOST_GID="$(id -g)"

# 找出專案根目錄。
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

# 以目前主機使用者的身分執行 Artisan。
exec "$PROJECT_DIR/docker/compose.sh" exec -T \
    -u "${HOST_UID}:${HOST_GID}" \
    php php artisan "$@"
