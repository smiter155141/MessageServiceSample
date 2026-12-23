# API Rate Limiting

本專案使用 Laravel Rate Limiting 搭配 Redis，限制 API 請求頻率，避免單一來源系統在短時間內大量呼叫 API。

## 1. 限制規則

目前僅對 Message API 實施 Rate Limiting。

| API | 每秒限制 | 每分鐘限制 | 計數依據 |
|---|---:|---:|---|
| `POST /api/messages/batch` | 10 次 | 120 次 | 來源系統 UUID |

不同來源系統各自計算請求次數，不會因為共用 IP 或部署在同一台主機而互相影響。

## 2. 計數方式

Message API 通過 Message Token 驗證後，取得所屬來源系統 UUID，並以該 UUID 作為 Rate Limiting 的計數識別。

Rate Limiting 使用 Redis 儲存計數資料，讓不同 PHP 程序及容器可以共用限制狀態。

## 3. 超過限制

當請求超過限制時，API 回傳 HTTP `429 Too Many Requests`。

呼叫端應依照回應資訊等待適當時間，再重新提交請求。

## 4. Management API

目前不實施 Management API Rate Limiting。

原因是目前 Management Token 代表來源系統，尚未建立使用者登入及操作者身分識別機制，因此無法依照實際操作人員區分請求額度。

若目前直接以來源系統 UUID 或 Management Token 作為計數依據，可能造成同一系統的不同管理者共用額度，不符合預期。

未來建立使用者認證機制，並具備可識別的使用者 UUID 後，再評估以使用者為單位實施 Rate Limiting。