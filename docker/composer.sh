
#!/usr/bin/env bash

# 發生錯誤時立即停止。
set -e

# 取得目前主機使用者的 UID/GID。
HOST_UID="$(id -u)"
HOST_GID="$(id -g)"

# 找出專案根目錄。
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

# 建立一次性 PHP 容器執行 Composer。
# 不啟動 MySQL、Redis 等其他服務。
exec "$PROJECT_DIR/docker/compose.sh" run --rm --no-deps \
    -u "${HOST_UID}:${HOST_GID}" \
    php composer "$@"
