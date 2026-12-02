
#!/usr/bin/env bash

# 發生錯誤時立即停止。
set -e

# 取得目前主機使用者的 UID/GID。
export HOST_UID="$(id -u)"
export HOST_GID="$(id -g)"

# 找出專案根目錄。
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

# 切換至專案根目錄。
cd "$PROJECT_DIR"

# 將參數轉交給 Docker Compose。
exec docker compose "$@"
