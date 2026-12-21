# PHPUnit 自動化測試指南

本文件說明 MessageServiceSample 的 PHPUnit 自動化測試環境、執行方式、常用測試工具，以及各測試檔案的測試範圍。

手動操作環境、API 與實際 Discord／LINE 訊息派送，請參考 [簡易功能測試指南](TESTING.md)。

## 1. 測試環境

專案使用 Laravel 內建的 PHPUnit 測試整合，透過 Docker 執行測試，不需要在本機安裝 PHP 或 Composer。

測試環境設定於 `src/phpunit.xml`：

| 設定 | 測試值 | 用途 |
|---|---|---|
| `APP_ENV` | `testing` | 使用測試環境 |
| `DB_CONNECTION` | `sqlite` | 使用 SQLite |
| `DB_DATABASE` | `:memory:` | 使用記憶體資料庫 |
| `CACHE_STORE` | `array` | 使用記憶體快取 |
| `QUEUE_CONNECTION` | `sync` | 使用同步佇列設定 |
| `MAIL_MAILER` | `array` | 不實際寄送郵件 |
| `SESSION_DRIVER` | `array` | 使用記憶體 Session |

測試使用獨立的 SQLite 記憶體資料庫，不會操作開發環境的 MySQL 資料庫。

外部 HTTP API 則使用 Laravel HTTP Fake 模擬，不會真的向 Discord、LINE 或 Google Chat 發送請求。

## 2. 執行測試

所有指令都在專案根目錄執行。

### 執行全部測試

```bash
./docker/artisan.sh test
```

### 執行指定測試檔案

```bash
./docker/artisan.sh test tests/Feature/LineDriverTest.php
```

### 執行指定測試方法

```bash
./docker/artisan.sh test --filter=test_line_driver_sends_push_message_successfully
```

### 查看測試結果

測試成功時會顯示各測試檔案的執行結果，以及總測試數量與 Assertion 數量。

## 3. 測試常用工具

專案使用 Laravel、PHPUnit 提供的測試功能，以下是目前測試程式常用的工具。

| 工具 | 用途 |
|---|---|
| `RefreshDatabase` | 測試前準備資料庫，避免測試資料互相影響 |
| `Queue::fake()` | 攔截佇列任務，不實際執行 Job |
| `Queue::assertPushed()` | 確認指定 Job 是否被派送 |
| `Http::fake()` | 模擬外部 HTTP API 回應 |
| `Http::assertSent()` | 檢查 HTTP 請求內容 |
| `Http::failedConnection()` | 模擬 HTTP 連線失敗 |
| `assertDatabaseHas()` | 確認資料庫是否存在指定資料 |
| `assertDatabaseCount()` | 確認資料表資料筆數 |
| `Mockery` | 在特定測試中模擬依賴物件 |
| `forceFill()` | 設定 Model 不允許一般 Mass Assignment 的欄位 |

### RefreshDatabase

使用 `RefreshDatabase` trait，讓測試在隔離的資料庫狀態下執行，避免前一個測試留下的資料影響下一個測試。

### Queue Fake

使用 `Queue::fake()` 可以攔截 Job 派送，並透過 `Queue::assertPushed()` 驗證是否派送正確的 Job。

這類測試只確認 Job 有沒有被派送，不代表 Job 本身已經執行。

### HTTP Fake

使用 `Http::fake()` 模擬外部 API 回應，可以測試：

- HTTP 請求 URL 是否正確。
- Authorization Header 是否正確。
- Request Body 是否符合 API 格式。
- API 成功與失敗時的處理結果。
- HTTP 連線失敗時的處理結果。

這樣可以測試實際 Driver 的請求組合與回應處理，又不需要連接真實的外部服務。

### forceFill

部分 Model 欄位不允許一般 Mass Assignment，但資料庫欄位又有必要的值，因此測試建立資料時，會使用 `forceFill()` 設定這些欄位。

例如建立 Message 時，先設定必要的狀態與保留期限，再儲存資料：

```php
$message = new Message([
    // 其他允許 Mass Assignment 的欄位
]);

$message->forceFill([
    'status' => MessageStatus::Pending,
    'retention_days' => 365,
    'delete_at' => now()->addDays(365),
]);

$message->save();
```

## 4. 測試檔案說明

目前自動化測試主要放在 `src/tests/Feature/`。

| 測試檔案 | 測試範圍 |
|---|---|
| `DatabaseMigrationTest.php` | 確認資料庫 Migration 可以正常執行，並檢查相關資料表 |
| `LineDriverTest.php` | 測試 LINE Driver 的 API 請求、憑證解密、成功回應、API 錯誤及連線失敗 |
| `MessageBatchTest.php` | 測試批次訊息 API、Token 類型驗證、派送群組、端點及失敗群組處理 |
| `ProcessEndpointJobTest.php` | 測試端點鎖定，以及透過 Discord Driver 完成訊息派送的流程 |
| `ProcessMessageJobTest.php` | 測試訊息 Job 是否正確派送端點 Job、重複端點去重及訊息不存在時的處理 |

### DatabaseMigrationTest.php

測試資料庫 Migration 能否正常執行，以及必要資料表是否存在。

### LineDriverTest.php

直接測試 `LineDriver`，並使用 HTTP Fake 模擬 LINE Messaging API。

測試項目：

- 正常發送 Push Message。
- 確認 API URL、Authorization Header 與 Request Body。
- LINE API 回傳錯誤時的處理。
- HTTP 連線失敗時的處理。

這個測試專注於 LINE Driver 本身，不會重複測試整個訊息派送 Job 流程。

### MessageBatchTest.php

測試批次訊息 API 的主要功能：

- Message Token 驗證。
- Token 類型不符時拒絕請求。
- 批次建立訊息。
- 指定派送群組。
- 群組沒有可用端點時的失敗群組處理。
- 確認訊息 Job 是否正確派送。

測試使用 Queue Fake 驗證 Job 派送，不會真的執行背景派送流程。

### ProcessEndpointJobTest.php

測試單一端點的訊息派送流程。

目前包含：

- 端點鎖定已被持有時，Job 是否正確延後執行。
- 從 Pending DeliveryTask 開始，透過實際 `ProcessEndpointJob`、`DeliveryProviderManager` 與 `DiscordDriver` 完成派送流程。

Discord API 使用 HTTP Fake 模擬，因此不會真的呼叫 Discord，但內部派送流程與 Driver 邏輯會實際執行。

### ProcessMessageJobTest.php

測試訊息處理 Job：

- 是否依照訊息關聯的端點派送 `ProcessEndpointJob`。
- 同一個端點被多個群組使用時，是否避免重複派送 Job。
- 訊息不存在時的處理方式。

## 5. 測試原則

1. 測試應使用獨立資料庫，不依賴開發環境的資料。
2. 外部 HTTP API 使用 Fake，不應在自動化測試中發送真實訊息。
3. 需要驗證 Job 派送時，使用 Queue Fake。
4. 需要驗證 Job 實際執行流程時，直接執行 Job 或使用適合的測試方式。
5. 測試應涵蓋正常情況、錯誤回應及必要的例外情況。
6. 新增功能時，應同步新增或更新對應測試。

## 6. 目前測試範圍

目前測試涵蓋資料庫 Migration、批次訊息 API、Job 派送、Discord 派送流程及 LINE Driver。

Google Chat 尚未進行真實帳號整合測試；未來可使用 HTTP Fake 補上 Driver 自動化測試，不需要實際連接 Google Chat 帳號。