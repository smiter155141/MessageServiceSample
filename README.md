# MessagingServiceSample

MessagingServiceSample（MSS）是一個以 Laravel 13、PHP 8.5、MySQL 與 Redis 建立的多平台訊息派送服務。

來源系統透過 RESTful API 提交通知，服務依據系統、派送群組與端點設定建立派送任務，再透過 Laravel Queue 非同步發送至外部平台。

目前支援以下訊息平台：

- Discord Bot
- Google Chat Incoming Webhook（尚未完成實際發送驗證，需企業帳號）
- LINE Messaging API

專案使用 Docker Compose 管理應用程式環境，包含 PHP-FPM、Nginx、MySQL、Redis、Queue Worker 與 Scheduler，並透過 Redis 管理非同步任務及派送併發控制。

## 文件導覽

| 文件 | 說明 |
|---|---|
| [專案提示詞](docs/PROJECT_PROMPT.md) | 專案背景、技術架構、開發原則及 ChatGPT 協作規範 |

## 1. 專案環境

| 項目 | 設定 |
| --- | --- |
| PHP | 8.5 |
| Laravel | 13 |
| MySQL | 8.4 |
| Redis | 7 |
| Docker Compose 設定 | `compose.yml` |
| Laravel 專案目錄 | `src/` |
| 開發環境 | WSL2 Ubuntu + Docker Desktop |

本專案以 WSL2 Ubuntu 搭配 Docker Desktop 執行。

PHP、Composer、Artisan 等開發工具皆透過 Docker 容器執行，不需要在 Windows 主機另外安裝 PHP 或 Composer。

## 2. 系統架構

本服務採用多平台 Driver 架構，將訊息建立、任務管理與實際平台發送分開處理。

### 訊息派送流程

1. 來源系統透過 API 提交訊息。
2. 系統驗證來源系統憑證及請求資料。
3. Message Service 建立訊息與對應的 Delivery Tasks。
4. 依照派送端點分派 Queue Job。
5. Queue Worker 依序處理各端點的派送任務。
6. Provider Driver 負責與外部平台 API 溝通。
7. 記錄每次派送結果及錯誤資訊。

### 架構概覽

```text
來源系統
    |
    v
RESTful API
    |
    v
Message Service
    |
    v
Message / Delivery Tasks
    |
    v
Redis Queue
    |
    v
Queue Worker
    |
    v
Provider Driver
    |
    +------ Discord
    |
    +------ Google Chat
    |
    +------ LINE
```

### Docker 服務

| 服務 | 用途 |
| --- | --- |
| PHP-FPM | 執行 Laravel 應用程式 |
| Nginx | 接收 HTTP 請求並轉交 PHP-FPM |
| MySQL | 儲存系統、群組、端點、訊息及派送紀錄 |
| Redis | 提供 Queue、Cache 與派送併發控制 |
| Queue Worker | 執行非同步訊息派送 |
| Scheduler | 執行定時補償及過期訊息清理 |

## 3. 核心功能

### 3.1 多平台訊息派送

- 使用 Driver 架構整合不同訊息平台。
- 支援 Discord、Google Chat 與 LINE。
- 透過統一介面管理不同平台的發送邏輯。

### 3.2 系統與憑證管理

- 管理來源系統及其 API 憑證。
- 支援不同 Token 類型。
- 憑證採加密方式儲存。

### 3.3 派送群組與端點管理

- 一個派送群組可以關聯多個派送端點。
- 同一個端點可以被不同群組使用。
- 可獨立設定端點的派送限制。

### 3.4 訊息處理

- 支援建立訊息及指定派送群組。
- 長訊息會依照字元長度拆分成多個派送任務。
- 記錄訊息整體狀態及各任務的派送結果。

### 3.5 非同步派送與併發控制

- 使用 Laravel Queue 執行非同步派送。
- 使用 Redis Lua Script 原子控制端點併發名額。
- 使用租約機制處理 Worker 異常中斷的情況。
- 同一端點的訊息依序處理拆分後的派送任務。

### 3.6 失敗重試與訊息補償

- 記錄每次派送嘗試及錯誤資訊。
- 支援失敗任務重新派送。
- Scheduler 每 5 分鐘執行一次訊息補償。

### 3.7 訊息資料清理

- 建立訊息時記錄資料保留期限。
- Scheduler 每天凌晨 02:00 清理過期訊息。
- 透過資料庫外鍵級聯刪除相關派送任務及嘗試紀錄。

## 4. 專案啟動

### 4.1 環境設定

請先複製環境設定範例檔：

```bash
# Docker Compose 環境設定
cp .env.example .env

# Laravel 環境設定
cp src/.env.example src/.env
```

本專案使用兩份獨立的環境設定檔：

- 根目錄 `.env`：提供 Docker Compose 使用，設定 MySQL 初始化所需的資料庫名稱及帳號密碼。
- `src/.env`：提供 Laravel 使用，設定資料庫連線、Redis 及應用程式環境。

根目錄 `.env` 至少需要設定以下資料庫資訊：

| 變數 | 範例值 |
| --- | --- |
| `DB_DATABASE` | `messaging` |
| `DB_USERNAME` | `messaging` |
| `DB_PASSWORD` | `messaging` |
| `DB_ROOT_PASSWORD` | `root` |

請依照實際環境修改密碼，並確認 `src/.env` 的資料庫與 Redis 連線設定符合專案環境。

### 4.2 啟動 Docker 容器

確認 Docker 腳本具有執行權限：

```bash
chmod +x docker/compose.sh docker/artisan.sh docker/composer.sh
```

建置 PHP 映像檔：

```bash
./docker/compose.sh build php
```

啟動 MySQL 與 Redis：

```bash
./docker/compose.sh up -d mysql redis
```

確認服務是否正常啟動：

```bash
./docker/compose.sh ps
```

### 4.3 安裝 Composer 套件

使用專案提供的 Composer 腳本安裝 PHP 套件：

```bash
./docker/composer.sh install
```

此腳本會透過 Docker 容器執行 Composer，不需要在主機安裝 Composer。

### 4.4 啟動應用程式服務

啟動所有 Docker Compose 服務：

```bash
./docker/compose.sh up -d
```

產生 Laravel Application Key：

```bash
./docker/artisan.sh key:generate
```

### 4.5 建立資料庫

執行資料庫 Migration：

```bash
./docker/artisan.sh migrate
```

### 4.6 初始化測試資料

執行 Database Seeder：

```bash
./docker/artisan.sh db:seed
```

Seeder 使用 `firstOrCreate()` 建立內建 Demo 測試資料，避免重複建立既有資料。

目前包含：

- **Demo System**：建立內建測試來源系統，環境為 Development，預設啟用。
- **Demo Credential**：建立 Demo 系統使用的 API 憑證。
- **Demo Group**：建立測試派送群組。
- **Demo Endpoints**：建立 Discord、Google Chat 與 LINE 測試派送端點。
- **Group Endpoints**：建立測試派送群組與端點的關聯。

Seeder 不會覆蓋已存在的資料，適合在開發環境重複執行。

### 4.7 確認服務運作

查看 Docker 服務狀態：

```bash
./docker/compose.sh ps
```

確認 Laravel 健康檢查端點：

```bash
curl http://localhost:8084/up
```

若服務正常，Laravel 會回傳 HTTP 200，表示應用程式已成功啟動。

## 5. API 使用說明

本服務提供 RESTful API，讓來源系統管理憑證、派送群組及提交訊息。

API Base URL：

```text
http://localhost:8084/api
```

### 5.1 系統憑證管理

| Method | Endpoint | 說明 |
| --- | --- | --- |
| GET | `/systems/{uuid}/credentials` | 取得系統憑證列表 |
| POST | `/systems/{uuid}/credentials` | 建立系統憑證 |
| GET | `/systems/{uuid}/credentials/{credentialUuid}` | 取得單筆憑證 |
| PUT | `/systems/{uuid}/credentials/{credentialUuid}` | 修改憑證 |
| DELETE | `/systems/{uuid}/credentials/{credentialUuid}` | 刪除憑證 |
| PATCH | `/systems/{uuid}/credentials/{credentialUuid}/disable` | 停用憑證 |
| PATCH | `/systems/{uuid}/credentials/{credentialUuid}/enable` | 啟用憑證 |
| POST | `/systems/{uuid}/credentials/{credentialUuid}/regenerate-token` | 重新產生 Token |

憑證管理功能包含建立、修改、停用、啟用、刪除及重新產生 Token。

### 5.2 派送群組管理

| Method | Endpoint | 說明 |
| --- | --- | --- |
| GET | `/delivery-groups` | 取得派送群組列表 |
| POST | `/delivery-groups` | 建立派送群組 |
| GET | `/delivery-groups/{uuid}` | 取得單筆派送群組 |
| PUT | `/delivery-groups/{uuid}` | 修改派送群組 |
| DELETE | `/delivery-groups/{uuid}` | 刪除派送群組 |
| PATCH | `/delivery-groups/{uuid}/disable` | 停用派送群組 |
| PATCH | `/delivery-groups/{uuid}/enable` | 啟用派送群組 |

若派送群組仍有相關資料，不允許直接刪除，避免破壞既有資料關聯。

### 5.3 批次訊息建立

| Method | Endpoint | 說明 |
| --- | --- | --- |
| POST | `/messages/batch` | 批次建立訊息及派送任務 |

訊息建立 API 使用來源系統憑證進行驗證，並依照指定的派送群組建立訊息及對應的派送任務。

長訊息會依照系統設定的字元長度拆分，再交由 Queue Worker 非同步處理。

## 6. API 回應與錯誤處理

API 使用 JSON 格式回應請求結果。

### 6.1 HTTP 狀態碼

| HTTP Status | 說明 |
| --- | --- |
| 200 OK | 請求成功 |
| 201 Created | 資料建立成功 |
| 401 Unauthorized | 憑證驗證失敗 |
| 404 Not Found | 找不到指定資源 |
| 409 Conflict | 資料關聯或狀態不允許目前操作 |
| 422 Unprocessable Content | 請求資料驗證失敗 |
| 500 Internal Server Error | 伺服器發生未預期錯誤 |

### 6.2 成功回應

成功回應依照 API 操作內容提供訊息及資料。

例如：

```json
{
    "message": "派送群組刪除成功。"
}
```

### 6.3 驗證錯誤

當請求資料不符合驗證規則時，API 回傳 HTTP 422，並提供錯誤資訊。

### 6.4 資料衝突

當資料仍存在關聯，或目前狀態不允許執行操作時，API 回傳 HTTP 409，避免不合理的資料異動。

## 7. Queue 與 Scheduler

本專案使用 Laravel Queue 搭配 Redis 處理非同步訊息派送，並透過 Scheduler 執行定時補償與資料清理。

### 7.1 Queue 派送流程

1. 建立 Message 及對應的 Delivery Tasks。
2. 依照派送端點分派 ProcessMessageJob。
3. ProcessMessageJob 依照端點建立 ProcessEndpointJob。
4. ProcessEndpointJob 取得端點併發名額。
5. 依序處理該端點的派送任務。
6. Provider Driver 呼叫外部平台 API。
7. 記錄派送結果及錯誤資訊。

### 7.2 Redis 併發控制

使用 Redis Sorted Set 與 Lua Script 管理端點併發名額。

- 以端點為單位管理併發限制。
- 透過 Lua Script 原子執行租約清理、名額檢查及租約建立。
- 使用租約期限處理 Worker 異常中斷的情況。
- 任務完成後釋放併發名額。

### 7.3 失敗重試與補償

Queue Worker 負責執行一般派送及失敗重試。

另外透過 Scheduler 每 5 分鐘執行一次 `mss:recover-messages`，檢查需要補償的訊息。

補償機制包含：

- 重新處理符合條件的失敗訊息。
- 處理已到達預定派送時間的訊息。
- 每輪最多處理 100 筆訊息。
- 失敗重試與預定派送共用每輪處理數量上限。
- 失敗重試以最近 7 天內建立的訊息為範圍。
- 預定派送以最近 7 天內的預定時間為範圍。

### 7.4 過期訊息清理

透過 Scheduler 每天凌晨 02:00 執行 `mss:cleanup-expired-messages`。

系統依照訊息的 `delete_at` 欄位判斷是否過期，並分批刪除符合條件的訊息。

相關 Delivery Tasks 及 Delivery Attempts 透過資料庫外鍵級聯刪除。

## 8. 資料庫設計

本專案使用 MySQL 儲存訊息服務的主要資料，並以 UUID v7 作為對外識別資料。

### 8.1 資料表

| 資料表 | 用途 |
| --- | --- |
| `systems` | 管理來源系統 |
| `system_credentials` | 儲存來源系統憑證 |
| `delivery_groups` | 管理派送群組 |
| `delivery_endpoints` | 管理外部平台派送端點 |
| `delivery_group_endpoints` | 管理派送群組與端點的關聯 |
| `messages` | 儲存訊息資料 |
| `delivery_tasks` | 儲存各端點的派送任務 |
| `delivery_attempts` | 記錄每次派送嘗試 |

### 8.2 資料關聯概念

- 一個 System 可以擁有多組 System Credentials。
- 一個 Delivery Group 可以關聯多個 Delivery Endpoints。
- 一個 Delivery Endpoint 可以被不同 Delivery Groups 使用。
- 一個 Message 對應多筆 Delivery Tasks。
- 一筆 Delivery Task 可以有多筆 Delivery Attempts。

### 8.3 UUID 設計

資料表使用整數主鍵作為內部關聯識別，並額外使用 UUID v7 作為對外識別欄位。

這樣可以兼顧資料庫內部關聯效率，以及 API 對外識別資料時不直接暴露連續整數 ID。

## 9. 專案目錄結構

Laravel 應用程式位於 `src/`，Docker 相關設定與輔助腳本位於專案根目錄。

```text
MessagingServiceSample/
├── docker/
│   ├── artisan.sh
│   ├── compose.sh
│   └── composer.sh
├── src/
│   ├── app/
│   │   ├── Console/
│   │   ├── Enums/
│   │   ├── Http/
│   │   ├── Jobs/
│   │   ├── Models/
│   │   ├── Services/
│   │   └── ...
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   ├── api.php
│   │   ├── console.php
│   │   └── web.php
│   └── ...
├── compose.yml
├── .env.example
└── README.md
```

## 10. 技術選型與設計考量

### 10.1 Laravel

使用 Laravel 提供的 MVC 架構、Service Container、Middleware、Validation、Eloquent ORM 及 Queue 等功能，降低基礎設施的開發成本。

### 10.2 Driver 架構

透過統一的 DeliveryProviderDriver 介面定義平台發送行為。

各平台使用獨立 Driver 實作發送邏輯，讓訊息派送流程不需要直接依賴特定平台的 API。

### 10.3 MySQL

使用 MySQL 儲存系統設定、憑證、派送群組、端點、訊息及派送紀錄。

透過資料表關聯與外鍵維護資料一致性。

### 10.4 Redis

Redis 用於 Laravel Queue、Cache 及端點派送併發控制。

透過 Redis Lua Script 確保併發名額管理操作具備原子性，降低多個 Worker 同時取得名額時發生 Race Condition 的風險。

### 10.5 Docker Compose

使用 Docker Compose 統一管理 PHP-FPM、Nginx、MySQL、Redis、Queue Worker 與 Scheduler，讓開發環境及執行服務更容易建立與維護。