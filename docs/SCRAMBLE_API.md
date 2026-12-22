# Scramble API 文件指南

本專案使用 [Scramble](https://scramble.dedoc.co/) 自動產生 OpenAPI 文件，根據 Laravel API 路由、Request 驗證規則及回應結構產生 API 規格。

## 1. 查看 API 文件

啟動 Docker Compose 服務後，可透過以下網址查看 API 文件：

| 文件 | 網址 | 說明 |
|---|---|---|
| API 文件介面 | http://localhost:8084/docs/api | 互動式 API 文件，可查看 API 端點、參數、驗證方式及回應格式 |
| OpenAPI JSON | http://localhost:8084/docs/api.json | OpenAPI JSON 規格，可供其他 API 文件工具或程式使用 |

## 2. Scramble Artisan 指令

本專案透過 Docker 執行 Laravel Artisan 指令，使用 `./docker/artisan.sh` 操作 Scramble。

| 指令 | 說明 |
|---|---|
| `scramble:analyze` | 分析 API 路由並產生 OpenAPI 操作資訊 |
| `scramble:cache` | 快取產生的 API 文件 |
| `scramble:clear` | 清除已快取的 API 文件 |
| `scramble:export` | 匯出 OpenAPI JSON 文件 |

### 分析 API 路由

```bash
./docker/artisan.sh scramble:analyze
```

檢查 Scramble 是否能正確分析 API 路由及產生 OpenAPI 操作資訊。

### 快取 API 文件

```bash
./docker/artisan.sh scramble:cache
```

快取 API 文件，減少後續產生文件時的分析工作。

### 清除 API 文件快取

```bash
./docker/artisan.sh scramble:clear
```

清除 Scramble 已建立的 API 文件快取。

### 匯出 OpenAPI JSON

```bash
./docker/artisan.sh scramble:export
```

將 OpenAPI 規格匯出為 JSON 文件，產生的檔案位於 `src/api.json`。

此檔案為自動產生的文件，已加入 `.gitignore`，不納入版本控制。

## 3. 文件存取權限

Scramble 預設僅允許 `local` 環境存取 API 文件，其他環境預設不開放。

| `APP_ENV` | 預設是否允許查看 |
|---|---|
| `local` | 是 |
| `production` | 否 |
| `PRD` | 否 |
| 其他環境 | 否 |

如果需要在非 `local` 環境開放 API 文件，必須另外設定 `viewApiDocs` Gate，並自行控管存取權限。

因此，正式環境預設不會公開 API 文件，避免對外揭露 API 路徑、參數、資料結構及驗證資訊。

## 4. API 驗證方式

本專案使用 HTTP Bearer Token 驗證，並依照 API 用途區分兩種 Token。

| Token 類型 | 用途 | 驗證方式 |
|---|---|---|
| Management Token | 系統、憑證、派送群組、派送端點及訊息查詢等管理 API | `Authorization: Bearer <token>` |
| Message Token | 提交批次訊息的 API | `Authorization: Bearer <token>`，並於請求 Body 提供 `system_uuid` |

### Management Token

管理 API 使用 Management Token 驗證，不需要額外提供 `system_uuid`，系統會透過 Token 找出所屬來源系統。

### Message Token

`POST /api/messages/batch` 使用 Message Token 驗證，請求 Body 必須提供 `system_uuid`，用來識別提交訊息的來源系統。

## 5. API 回應與錯誤狀態

API 文件會列出各端點的請求參數、驗證規則及回應格式。

Token 驗證相關錯誤狀態：

| HTTP Status | 說明 |
|---|---|
| `401 Unauthorized` | Token 缺少、無效、類型不符、已過期，或缺少／不存在來源系統 UUID |
| `403 Forbidden` | 來源系統未啟用，無權呼叫 API |

錯誤回應統一使用 JSON 格式：

```json
{
  "success": false,
  "message": "API Token 無效或類型不符。"
}
```

## 6. 相關資源

- [Scramble 官方文件](https://scramble.dedoc.co/)
- [OpenAPI Specification](https://spec.openapis.org/oas/latest.html)