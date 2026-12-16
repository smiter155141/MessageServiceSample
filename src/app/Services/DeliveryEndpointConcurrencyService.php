<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * 派送端點跨 Queue Worker 併發控制。
 *
 * 使用 Redis Sorted Set 管理執行中的派送租約。
 *
 * 範例：
 * 假設 Discord Endpoint 的 concurrency_limit = 2，
 * 代表同一時間最多允許 2 個派送任務執行。
 *
 * Redis Sorted Set 會記錄每個執行中任務的租約：
 *
 * delivery:concurrency:1
 *
 * Member（成員）             Score（租約到期時間）
 * worker-job-A              1765430520
 * worker-job-B              1765430520
 *
 * 當任務完成時，會移除自己的租約；
 * 如果 Worker 意外中斷，租約到期後也會自動失效。
 */
class DeliveryEndpointConcurrencyService
{
    /**
     * 取得端點併發名額。
     *
     * 成功時回傳租約識別碼，沒有可用名額時回傳 null。
     *
     * 範例：
     * concurrency_limit = 2
     *
     * 第 1 個任務取得名額：成功。
     * 第 2 個任務取得名額：成功。
     * 第 3 個任務取得名額：失敗，回傳 null。
     *
     * 等其中一個任務完成並釋放名額後，
     * 第 3 個任務就可以再次嘗試取得名額。
     */
    public function acquire(
        int $endpointId,
        int $concurrencyLimit,
        int $leaseSeconds = 120,
    ): ?string {
        if ($concurrencyLimit < 1 || $leaseSeconds < 1) {
            throw new \InvalidArgumentException(
                '併發限制與租約時間必須大於零。',
            );
        }

        // 每個 Endpoint 使用獨立的 Redis Sorted Set。
        $key = "delivery:concurrency:{$endpointId}";

        // 每次取得名額都產生唯一識別碼，
        // 確保釋放時只會移除自己取得的租約。
        $owner = (string) Str::uuid();

        // 使用 Redis Lua Script，確保清理過期租約、檢查併發名額及建立租約等操作以原子方式執行。
        // 避免多個 Queue Worker 同時讀取名額時發生 Race Condition，導致超過 Endpoint 的併發限制。
        // 相較於分開執行多個 PHP Redis 操作，Lua Script 能確保整個流程不會被其他 Redis 命令插入。
        $script = <<<'LUA'
            local key = KEYS[1]
            local leaseSeconds = tonumber(ARGV[1])
            local owner = ARGV[2]
            local limit = tonumber(ARGV[3])

            -- 使用 Redis 伺服器時間，避免不同 Worker 主機時鐘不一致。
            local redisTime = redis.call('TIME')
            local now = tonumber(redisTime[1])
            local expiresAt = now + leaseSeconds

            -- 清除已經過期的租約。
            -- 例如 Worker 意外中斷，沒有機會執行 release()，
            -- 下次有人取得名額時，就會清除這些過期紀錄。
            redis.call('ZREMRANGEBYSCORE', key, '-inf', now)

            -- 計算目前還有效的租約數量。
            local currentCount = redis.call('ZCARD', key)

            -- 已達併發上限，不允許取得新名額。
            if currentCount >= limit then
                return 0
            end

            -- 將目前任務加入 Sorted Set。
            -- Member 是任務識別碼，Score 是租約到期時間。
            redis.call('ZADD', key, expiresAt, owner)

            -- 設定 Redis Key 的過期時間，
            -- 避免整個 Sorted Set 長期沒有任務時仍占用 Redis 空間。
            redis.call('EXPIRE', key, leaseSeconds + 60)

            return 1
        LUA;

        // 整段 Lua 腳本由 Redis 原子執行：
        // 清理過期租約、檢查名額、建立租約不會被其他 Worker 插隊。
        $acquired = Redis::connection()->eval(
            $script,
            1,
            $key,
            $leaseSeconds,
            $owner,
            $concurrencyLimit,
        );

        return (int) $acquired === 1 ? $owner : null;
    }

    /**
     * 釋放端點併發名額。
     *
     * 範例：
     * Worker 完成 Discord Endpoint 的派送任務後，
     * 使用取得名額時拿到的 owner 識別碼，
     * 從 Sorted Set 移除自己的租約。
     *
     * 不會影響其他 Worker 持有的名額。
     *
     * 注意：
     * 如果 Worker 異常中斷，沒有機會呼叫 release()，
     * Redis 仍會保留租約，直到租約到期。
     * 下一個 Worker 執行 acquire() 時，
     * 會清除已過期的租約，讓名額重新可用。
     *
     * 租約時間預設為 120 秒，定義於 acquire()。
     */
    public function release(
        int $endpointId,
        string $owner,
    ): void {
        $key = "delivery:concurrency:{$endpointId}";

        $script = <<<'LUA'
            -- 只移除指定 owner 的租約，不影響其他任務。
            redis.call('ZREM', KEYS[1], ARGV[1])
            return 1
        LUA;

        Redis::connection()->eval(
            $script,
            1,
            $key,
            $owner,
        );
    }
}
