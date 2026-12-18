# MSS 簡易功能測試指南

本文件說明如何在本機 Docker 環境中，完成 MessagingServiceSample（MSS）的基本功能測試。

測試目標是確認系統能正常啟動，並透過 Laravel Artisan Command 將測試訊息成功派送至 Discord 與 LINE。

本文件不包含 RESTful API 測試，所有操作皆透過 Docker 與 Laravel Artisan Command 執行。

## 1. 測試環境

- WSL2 Ubuntu
- Docker Desktop
- Docker Compose

專案使用 Docker 管理 PHP、MySQL、Redis、Queue Worker 與 Scheduler，不需要在主機額外安裝 PHP 或 Composer。

## 2. 設定環境變數

複製環境設定檔：

```bash
cp .env.example .env
cp src/.env.example src/.env
```

依照本機環境修改：

- 根目錄 `.env`：Docker MySQL 初始化設定。
- `src/.env`：Laravel 應用程式、資料庫及 Redis 連線設定。

另外，在 `src/.env` 設定 Discord 與 LINE 憑證：

```dotenv
MSS_DISCORD_DEFAULT_BOT_TOKEN=
MSS_DISCORD_DEFAULT_CHANNEL_ID=

MSS_LINE_DEFAULT_CHANNEL_ACCESS_TOKEN=
MSS_LINE_DEFAULT_RECIPIENT_ID=
```

請填入自己的測試憑證，不要將實際 Token 提交至 Git。

## 3. 安裝 Composer 套件

```bash
./docker/composer.sh install
```

## 4. 啟動 Docker 環境

```bash
./docker/compose.sh up -d --build
```

確認容器狀態：

```bash
./docker/compose.sh ps
```

確認 PHP、MySQL、Redis、Queue Worker 與 Scheduler 等服務正常運作。

## 5. 初始化 Laravel 專案

產生 Laravel Application Key：

```bash
./docker/artisan.sh key:generate
```

執行資料庫 Migration：

```bash
./docker/artisan.sh migrate
```

建立測試用初始資料：

```bash
./docker/artisan.sh db:seed
```

Seeder 會建立 Demo 測試系統、憑證、派送群組及派送端點等初始資料。

## 6. 設定 Discord 與 LINE 憑證

MSS 使用 `mss:endpoint-credentials` 更新派送端點的加密憑證。

執行：

```bash
./docker/artisan.sh mss:endpoint-credentials
```

依照互動提示操作：

1. 從端點清單選擇 Discord 測試端點。
2. 選擇 `Discord Default` 憑證設定組。
3. 確認更新。
4. 再次執行 Command。
5. 選擇 LINE 測試端點。
6. 選擇 `LINE Default` 憑證設定組。
7. 確認更新。

完成後，Discord 與 LINE 端點便會使用環境變數中設定的憑證。

## 7. 發送測試訊息

執行：

```bash
./docker/artisan.sh mss:message
```

依照互動提示操作：

1. 選擇來源系統，例如 `Demo System`。
2. 選擇包含 Discord 與 LINE 端點的傳送群組。
3. 選擇測試訊息情境。
4. 是否設定預定派送，基本測試選擇否。
5. 確認測試訊息內容及派送資訊。
6. 確認建立測試訊息。

Command 執行成功後，會顯示 Message UUID、訊息狀態及 Delivery Tasks 數量。

## 8. 確認派送結果

等待 Queue Worker 處理派送任務，並確認：

- Discord 測試頻道是否收到訊息。
- LINE 測試收件對象是否收到訊息。

兩個平台都收到訊息，即代表基本訊息派送測試成功。

如果沒有收到訊息，可以檢查 Docker 容器及 Laravel 日誌：

```bash
./docker/compose.sh ps
./docker/artisan.sh pail
```

## 9. 測試完成標準

| 測試項目 | 預期結果 |
|---|---|
| Docker 啟動 | 所需容器正常運作 |
| Composer 安裝 | 套件安裝成功 |
| Application Key | 正常產生 |
| Database Migration | 所有 Migration 執行成功 |
| Database Seeder | 初始測試資料建立成功 |
| Discord 憑證 | 端點憑證更新成功 |
| LINE 憑證 | 端點憑證更新成功 |
| 建立測試訊息 | Message 建立成功 |
| Discord 派送 | Discord 頻道收到訊息 |
| LINE 派送 | LINE 收件對象收到訊息 |

**完成標準：Discord 與 LINE 都能正常收到測試訊息，GOOGLE Chat 因為沒有官方帳號所以沒測試。**