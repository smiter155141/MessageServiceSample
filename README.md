# MessagingServiceSample

MessagingServiceSample 是以 Laravel 12、PHP 8.4 與 Redis 建立的多平台訊息派送服務。

來源系統透過 API 提交通知，由服務依派送群組、環境與端點設定建立派送任務，再由 Queue Worker 發送至外部平台。目前支援 Discord Bot 與 Google Chat Incoming Webhook(因為需企業帳號所以未測試)。

專案使用 Docker Compose 管理 PHP-FPM、Nginx、MySQL、Redis、Queue Worker、排程。

## 1. 專案環境

| 項目 | 設定 |
| --- | --- |
| 專案路徑 | `~/Workspace/MessagingServiceSample` |
| Laravel 專案路徑 | `src/` |
| PHP | 8.4 |
| Laravel | 12 |
| MySQL | 8.4 |
| Redis | 7 |
| Docker Compose 設定 | `compose.yml` |

本專案以 WSL2 Ubuntu 搭配 Docker Desktop 執行。PHP、Composer、Artisan 等工具都在 Docker 容器內執行，不需要在 Windows 主機另外安裝 PHP 或 Composer。