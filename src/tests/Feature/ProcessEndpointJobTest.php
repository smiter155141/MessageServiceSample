<?php

namespace Tests\Feature;

use App\Jobs\ProcessEndpointJob;
use App\Services\DeliveryProviderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class ProcessEndpointJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 同一端點已有其他 Job 持有鎖時，
     * 應將目前 Job 延遲一秒重新排隊。
     */
    public function test_job_is_released_when_endpoint_lock_is_already_held(): void
    {
        $endpointId = 123;

        // 模擬另一個 Job 已取得相同 Endpoint 的鎖。
        $existingLock = Cache::lock(
            "delivery:endpoint:{$endpointId}",
            180,
        );

        $this->assertTrue($existingLock->get());

        try {
            // 模擬另一則 Message 的派送 Job。
            $job = new ProcessEndpointJob(
                messageId: 456,
                deliveryEndpointId: $endpointId,
            );

            $job->withFakeQueueInteractions();

            // Lock 取得失敗時，應在查詢資料庫前直接釋回 Queue。
            $job->handle(
                Mockery::mock(DeliveryProviderManager::class),
            );

            $job->assertReleased(1);
        } finally {
            // 釋放測試預先取得的 Endpoint 鎖。
            $existingLock->release();
        }
    }
}
