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
│   ├── composer.sh
│   └── lint.sh
├── docs/
│   ├── PROJECT_PROMPT.md
│   ├── TESTING.md
│   └── PHPUNIT.md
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
- `./docker/lint.sh`：PHP 檔案語法檢查。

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
./docker/lint.sh
```

或檢查指定 PHP 檔案：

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
       ProcessMessageJob
           │
           ▼
       ProcessEndpointJob
           │
           ▼
       DeliveryProviderManager
           │
           ▼
       Provider Driver
           │
           ├── Discord
           ├── Google Chat
           └── LINE
```

系統透過 Provider Driver 隔離不同平台的派送實作，避免訊息處理流程直接依賴特定平台。

`DeliveryProviderManager` 負責依照端點設定取得對應的 Driver，再由 Driver 負責與外部平台 API 溝通。

目前支援的平台：

| Provider | 平台 | 狀態 |
|---|---|---|
| `discord` | Discord Bot | 已完成實際發送驗證 |
| `google_chat` | Google Chat Incoming Webhook | 尚未完成實際發送驗證 |
| `line` | LINE Messaging API | 已完成實際發送驗證 |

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
- 固定選項優先使用 Enum 管理，資料庫欄位以適當的字串型別保存。

## 6. Token 與系統權限

系統憑證依用途區分兩種類型：

| Token Type | 用途 |
|---|---|
| `message` | 提交訊息及使用訊息相關 API |
| `management` | 管理來源系統、憑證、派送群組及端點 |

Middleware：

- `message.token`
- `management.token`

驗證時必須確認：

1. Token 是否存在。
2. Token 是否有效。
3. 憑證是否啟用。
4. Token 類型是否符合 API 要求。

Token 使用 Laravel Crypt 加密保存，不應在一般查詢 API 中回傳明文。

建立或重新產生憑證時才回傳明文 Token。

更新憑證時不允許直接修改 Token 或 Token 類型，若需要更換 Token，應使用重新產生憑證的功能。

### Demo 測試系統

Seeder 建立兩個獨立的 Demo 來源系統：

| System Code | Credential | Token Type |
|---|---|---|
| `demo` | Demo Message Credential | `message` |
| `demo-management` | Demo Management Credential | `management` |

兩個系統各自擁有對應用途的憑證，不應合併成同一個 System。

## 7. 訊息派送機制

- 訊息可以指定一個或多個派送群組。
- 每個派送群組可以關聯多個派送端點。
- 訊息提交後建立對應的派送任務。
- 每個 DeliveryTask 對應一個訊息與派送端點。
- 使用 Laravel Queue 非同步處理派送。
- `ProcessMessageJob` 負責依照訊息的派送任務，派送對應的 `ProcessEndpointJob`。
- 相同訊息與端點的 Job 應避免重複派送。
- 同一個 DeliveryEndpoint 不論被哪些派送群組使用，都應依序處理訊息，避免不同群組的訊息交錯。
- 同一個 DeliveryEndpoint 同時間只允許一個派送 Job 執行。
- 使用 Endpoint Lock 控制同一端點的派送執行權。
- 使用 Redis RateLimiter 控制端點對外 API 的呼叫頻率。
- 依照 DeliveryTask 的 Sequence 順序處理派送任務。
- 派送失敗時依照重試機制重新執行。
- 使用 DeliveryAttempt 記錄每次派送嘗試的結果。
- 透過 DeliveryTask 狀態管理及 Message 狀態更新追蹤整體派送結果。
- 提供訊息恢復機制，處理異常中斷或逾期未完成的任務。
- 提供過期訊息清理機制，刪除已達刪除時間的訊息及其關聯資料。

### Job 執行設定

目前 Queue Worker 使用：

```bash
queue:work redis --sleep=1 --timeout=60 --tries=7 --max-time=3600 --no-interaction
```

### 重試機制

- 派送失敗時，依照任務的最大嘗試次數決定是否重試。
- 尚有重試機會的任務會設定下一次重試時間。
- Job 使用 `retryUntil()` 限制可重新執行的期限。
- 超過重試條件的任務不再繼續重試，並依照派送流程更新狀態。

### 訊息狀態

Message 與 DeliveryTask 分別管理自己的狀態。

Message 狀態反映整體訊息派送結果；DeliveryTask 狀態則反映單一端點的派送結果。

修改派送流程時，應同時檢查兩者狀態轉換是否一致。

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

| 指令 | 執行頻率 | 用途 |
|---|---|---|
| `mss:recover-messages` | 每 5 分鐘 | 恢復異常中斷或逾期未完成的訊息任務 |
| `mss:cleanup-expired-messages` | 每日凌晨 02:00 | 清理已達刪除時間的訊息及關聯資料 |

Scheduler 由獨立的 Docker Compose 服務執行。

## 9. 測試規範

本專案將測試分為兩種類型：

| 類型 | 文件 | 用途 |
|---|---|---|
| Command 手動測試 | `docs/TESTING.md` | 環境操作、API 測試及實際平台訊息派送 |
| PHPUnit 自動化測試 | `docs/PHPUNIT.md` | 自動化測試、資料庫驗證、Job 流程及 Driver 測試 |

### PHPUnit 執行方式

所有 PHPUnit 測試透過 Docker 執行。

執行全部測試：

```bash
./docker/artisan.sh test
```

執行指定測試檔案：

```bash
./docker/artisan.sh test tests/Feature/LineDriverTest.php
```

執行指定測試方法：

```bash
./docker/artisan.sh test --filter=test_line_driver_sends_push_message_successfully
```

### PHPUnit 測試環境

測試使用 `src/phpunit.xml` 設定獨立環境：

- SQLite 記憶體資料庫。
- Array Cache。
- 測試用 Queue 設定。
- Array Mailer。

自動化測試不應依賴開發環境的 MySQL、Redis 或真實外部平台 API。

### 測試原則

- 使用 PHPUnit 與 Laravel 內建測試功能。
- 使用 `RefreshDatabase` 隔離測試資料。
- 使用 Queue Fake 驗證 Job 派送。
- 使用 HTTP Fake 模擬外部 API。
- 測試應涵蓋正常流程、錯誤回應及必要的例外情況。
- 需要驗證 Job 派送時，確認 Job 是否正確派送。
- 需要驗證 Job 實際執行流程時，應使用適當方式執行 Job。
- 新增功能時，應同步新增或更新對應測試。

### 目前自動化測試檔案

| 測試檔案 | 測試範圍 |
|---|---|
| `DatabaseMigrationTest.php` | Migration 與資料表 |
| `LineDriverTest.php` | LINE Driver |
| `MessageBatchTest.php` | 批次訊息 API |
| `ProcessEndpointJobTest.php` | 端點鎖定及 Discord 派送流程 |
| `ProcessMessageJobTest.php` | 訊息 Job 與端點 Job 派送 |

### 平台測試原則

- Discord 與 LINE 已有實際發送驗證。
- PHPUnit 測試使用 HTTP Fake，不會真的向外部平台發送訊息。
- Google Chat 尚未完成真實帳號整合驗證，可先使用 HTTP Fake 補充 Driver 自動化測試。

詳細測試方式與各測試檔案用途，請參考 `docs/PHPUNIT.md`。

## 10. 開發與程式碼風格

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
11. 避免不必要的冪等性處理、額外 Rate Limit 或過度防禦性程式碼。
12. 新增服務或抽象層前，先確認 Laravel 現有功能是否已能滿足需求。

## 11. 與 ChatGPT 協作規則

當協助本專案開發時，請遵守以下規則：

### 11.1 開發流程

- 一次處理一個明確的開發項目。
- 採取逐步確認方式，不要一次提供大量需要依序執行的修改。
- 如果需要使用者執行指令，先提供目前這一步的完整指令，等待執行結果後再繼續。
- 不要假設使用者已經完成尚未回報的操作。
- 修改前先理解現有程式碼及資料表關聯。
- 不要只根據檔名猜測程式內容。
- 如果目前對話沒有提供必要的程式碼，先要求使用者提供相關內容，再提出修改方案。
- 不要將尚未驗證的程式碼或測試結果描述成已經成功。

### 11.2 程式碼提供方式

- 修改完整檔案時，提供完整可複製的檔案內容。
- 修改局部程式碼時，清楚指出修改位置及替換範圍。
- 指令必須可以直接複製執行。
- 不要混淆說明文字與需要複製的內容。
- 不要省略必要的 import、namespace 或其他程式碼。
- 不要擅自改動與本次需求無關的程式碼。

### 11.3 修改後驗證

依照修改內容，適當執行：

PHP 語法檢查：

```bash
./docker/lint.sh
```

或指定檔案：

```bash
./docker/compose.sh exec -T php php -l app/Models/Message.php
```

Git 差異檢查：

```bash
git diff --check
git status --short
```

涉及資料庫、API、Queue 或 Driver 時，應安排適當的自動化或實際測試。

### 11.4 Git 操作

- 一個 Commit 儘量只包含一個明確的功能或修改目的。
- Commit Message 使用繁體中文。
- Commit 前先確認 `git diff`、`git diff --check` 及 `git status`。
- 不要擅自執行 Commit 或 Push，除非使用者明確要求。
- 不要擅自重寫 Git 歷史或執行破壞性 Git 操作。

## 12. 修改專案時的重要原則

本文件描述的是專案的既有設計與協作原則，不代表所有功能永遠不會改變。

當目前程式碼、資料庫 Migration、API 實作與本文件內容不一致時：

1. 先檢查實際程式碼及資料庫結構。
2. 確認是否為尚未更新文件，或是設計已經變更。
3. 不要直接假設文件內容一定是最新狀態。
4. 提出修改方案前，先說明可能影響的範圍。
5. 經使用者確認後再進行必要修改。

本專案以實際程式碼及使用者最新確認的設計決策為準。