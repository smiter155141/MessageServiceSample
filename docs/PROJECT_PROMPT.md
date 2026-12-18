# MessagingServiceSample — Project Prompt

## 1. 專案介紹

本專案名稱為 **MessagingServiceSample（MSS）**，是一個以 Laravel 建立的多平台訊息派送服務，作為 Laravel / PHP 後端開發與面試作品集。

專案主要目標：

1. 讓不同來源系統透過 API 提交訊息。
2. 依照派送群組設定，將訊息派送至不同平台端點。
3. 透過系統憑證與 Token 類型區分 API 存取權限。
4. 使用 Laravel Queue 與 Redis 處理非同步訊息派送。
5. 提供訊息查詢、派送紀錄、重試與過期清理機制。

本專案以實用、清楚、容易理解及維護為主要設計原則，不刻意導入過度複雜的架構。

## 2. 技術環境

| 項目 | 技術 |
|---|---|
| PHP | 8.5 |
| Laravel | 13 |
| Database | MySQL 8.4 |
| Cache / Queue | Redis 7 |
| Container | Docker Compose |
| 開發環境 | WSL2 Ubuntu + Docker Desktop |

專案使用 Docker Compose 管理執行環境。

不使用主機上的 PHP 或 Composer，所有相關操作透過 Docker 執行。

## 3. 專案目錄

```text
MessagingServiceSample/
├── docker/
│   ├── artisan.sh
│   ├── compose.sh
│   └── composer.sh
├── docs/
├── src/
│   └── Laravel 專案根目錄
├── compose.yml
├── README.md
└── .env.example
```

Laravel 專案根目錄為 `src/`。

Docker 操作工具：

- `./docker/compose.sh`：Docker Compose 操作。
- `./docker/artisan.sh`：Laravel Artisan 指令。
- `./docker/composer.sh`：Composer 指令。

常用操作範例：

```bash
./docker/compose.sh ps
./docker/compose.sh up -d
./docker/compose.sh down
./docker/artisan.sh migrate
./docker/artisan.sh db:seed
./docker/composer.sh install
```

PHP 語法檢查：

```bash
./docker/compose.sh exec -T php php -l app/Models/Message.php
```

注意：PHP 檔案路徑以上述 Laravel `src/` 目錄為基準。

## 4. 系統架構

主要訊息派送流程：

```text
來源系統
   │
   ▼
RESTful API
   │
   ▼
Message Service
   │
   ├── Messages
   │
   └── Delivery Tasks
           │
           ▼
       Redis Queue
           │
           ▼
       Queue Worker
           │
           ▼
       Provider Driver
           │
           ├── Discord
           ├── Google Chat
           └── LINE
```

系統透過 Provider Driver 隔離不同平台的派送實作，避免訊息處理流程直接依賴特定平台。

## 5. 核心資料結構

主要資料表：

| 資料表 | 用途 |
|---|---|
| systems | 來源系統 |
| system_credentials | 來源系統 API 憑證 |
| delivery_groups | 派送群組 |
| delivery_endpoints | 派送端點 |
| delivery_group_endpoints | 派送群組與端點的多對多關聯 |
| messages | 訊息資料 |
| delivery_tasks | 訊息派送任務 |
| delivery_attempts | 派送嘗試紀錄 |

設計原則：

- 資料庫使用整數作為內部主鍵。
- 對外識別使用 UUID v7。
- 不使用資料庫 ENUM，改用 Laravel Backed Enum。
- 使用外鍵及適當的索引維持資料關聯與查詢效率。

## 6. Token 與系統權限

系統憑證依用途區分兩種類型：

| Token Type | 用途 |
|---|---|
| message | 提交訊息及使用訊息相關 API |
| management | 管理來源系統、憑證、派送群組及端點 |

Middleware：

- `message.token`
- `management.token`

驗證時必須確認 Token 有效、啟用狀態及 Token 類型。

Token 使用 Laravel Crypt 加密保存，不應在一般查詢 API 中回傳明文。

建立或重新產生憑證時才回傳明文 Token。

### Demo 測試系統

Seeder 建立兩個獨立的 Demo 來源系統：

| System Code | Credential | Token Type |
|---|---|---|
| demo | Demo Message Credential | message |
| demo-management | Demo Management Credential | management |

兩個系統各自擁有對應用途的憑證，不應合併成同一個 System。

## 7. 訊息派送機制

- 訊息可以指定一個或多個派送群組。
- 每個派送群組可以關聯多個派送端點。
- 訊息提交後建立對應的派送任務。
- 使用 Laravel Queue 非同步處理派送。
- 使用 Redis 管理端點及群組的並行派送限制。
- 使用 Redis Sorted Set 與 Lua Script 管理並行執行租約。
- 派送失敗時依照重試機制重新執行。
- 使用訊息及端點鎖定，避免重複或順序錯亂的派送。
- 提供訊息恢復機制，處理異常中斷或逾期未完成的任務。
- 提供過期訊息清理機制，刪除已達刪除時間的訊息及其關聯資料。

目前 Queue Worker 使用：

```bash
queue:work redis --sleep=1 --timeout=60 --tries=7 --max-time=3600 --no-interaction
```

## 8. Docker 服務

Docker Compose 管理以下服務：

- PHP-FPM
- Nginx
- MySQL
- Redis
- Queue Worker
- Scheduler

主要對外連接埠：

| 服務 | Port |
|---|---:|
| Nginx | 8084 |
| MySQL | 3310 |
| Redis | 6383 |

Scheduler 負責執行定期排程：

- `mss:recover-messages`：每 5 分鐘執行。
- `mss:cleanup-expired-messages`：每日凌晨 02:00 執行。

## 9. 開發與程式碼風格

請遵守以下原則：

1. 優先採用 Laravel 原生功能及慣例。
2. 保持程式碼簡潔，避免不必要的抽象層。
3. 不為了展示技術而刻意增加設計模式。
4. 不要隨意增加不必要的功能或額外套件。
5. 不要擅自改變既有資料結構及 API 設計。
6. 修改程式碼時，盡量維持既有命名及架構一致性。
7. 非直覺或較複雜的邏輯應補充中文註解。
8. PHP DocBlock、程式註解及驗證錯誤訊息使用繁體中文。
9. 優先使用 Enum 定義固定選項。
10. Middleware 使用既有別名，不要在 Route 中任意建立內嵌 Middleware 類別。

## 10. 與 ChatGPT 協作規則

當協助本專案開發時，請遵守以下規則：

### 10.1 開發流程

- 一次處理一個明確的開發項目。
- 採取逐步確認方式，不要一次提供大量需要依序執行的修改。
- 如果需要使用者執行指令，先提供目前這一步的完整指令，等待執行結果後再繼續。
- 不要假設使用者已經完成尚未回報的操作。
- 修改前先理解現有程式碼及資料表關聯。
- 不要只根據檔名猜測程式內容。

### 10.2 程式碼提供方式

- 修改完整檔案時，提供完整可複製的檔案內容。
- 修改局部程式碼時，清楚指出修改位置及替換範圍。
- 指令必須可以直接複製執行。
- 不要混淆說明文字與需要複製的內容。
- 不要省略必要的 import、namespace 或其他程式碼。

### 10.3 修改後驗證

依照修改內容，適當執行：

```bash
./docker/compose.sh exec -T php php -l <PHP檔案路徑>
git diff --check
git status --short
```

涉及資料庫、API 或 Queue 時，應安排適當的實際測試。

### 10.4 Git 操作

- 一個 Commit 儘量只包含一個明確的功能或修改目的。
- Commit Message 使用繁體中文。
- Commit 前先確認 `git diff`、`git diff --check` 及 `git status`。
- 不要擅自執行 Commit 或 Push，除非使用者明確要求。

## 11. 修改專案時的重要原則

本文件描述的是專案的既有設計與協作原則，不代表所有功能永遠不會改變。

當目前程式碼、資料庫 Migration、API 實作與本文件內容不一致時：

1. 先檢查實際程式碼及資料庫結構。
2. 確認是否為尚未更新文件，或是設計已經變更。
3. 不要直接假設文件內容一定是最新狀態。
4. 提出修改方案前，先說明可能影響的範圍。
5. 經使用者確認後再進行必要修改。

本專案以實際程式碼及使用者最新確認的設計決策為準。