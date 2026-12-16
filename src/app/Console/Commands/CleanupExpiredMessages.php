<?php

namespace App\Console\Commands;

use App\Models\Message;
use Illuminate\Console\Command;

class CleanupExpiredMessages extends Command
{
    /**
     * Artisan 指令名稱。
     */
    protected $signature = 'mss:cleanup-expired-messages';

    /**
     * 指令用途說明。
     */
    protected $description = '刪除已超過資料保留期限的訊息及相關派送紀錄。';

    /**
     * 執行過期訊息清理。
     */
    public function handle(): int
    {
        $deletedCount = 0;

        Message::query()
            ->where('delete_at', '<=', now())
            ->chunkById(100, function ($messages) use (&$deletedCount): void {
                $messageIds = $messages->pluck('id');

                // 刪除 Message 時，資料庫會級聯刪除相關 Task 與 Attempt。
                $deletedCount += Message::query()
                    ->whereIn('id', $messageIds)
                    ->delete();
            });

        $this->info("過期訊息清理完成，共刪除 {$deletedCount} 筆訊息。");

        return self::SUCCESS;
    }
}
