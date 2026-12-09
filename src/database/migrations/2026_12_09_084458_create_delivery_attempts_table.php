<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立訊息派送嘗試紀錄資料表。
     */
    public function up(): void
    {
        Schema::create('delivery_attempts', function (Blueprint $table): void {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->foreignId('delivery_task_id')
                ->comment('所屬的派送任務 ID。')
                ->constrained('delivery_tasks')
                ->cascadeOnDelete();

            $table->unsignedInteger('attempt_no')
                ->comment('此派送任務的第幾次派送嘗試。');

            $table->string('status', 20)
                ->nullable()
                ->index()
                ->comment('此次派送嘗試的執行結果，NULL 表示結果尚未確認。');

            $table->unsignedSmallInteger('http_status')
                ->nullable()
                ->comment('此次派送請求收到的 HTTP 狀態碼。');

            $table->string('error_code', 100)
                ->nullable()
                ->comment('此次派送失敗的錯誤代碼。');

            $table->text('error_message')
                ->nullable()
                ->comment('此次派送失敗的錯誤訊息。');

            $table->json('response')
                ->nullable()
                ->comment('此次派送收到的外部平台回應摘要，儲存前須過濾敏感資訊。');

            $table->timestamp('started_at')
                ->comment('此次派送嘗試開始執行的時間。');

            $table->timestamp('finished_at')
                ->nullable()
                ->comment('此次派送嘗試結束的時間。');

            $table->timestamps();

            $table->unique(
                ['delivery_task_id', 'attempt_no']
            );
        });
    }

    /**
     * 刪除訊息派送嘗試紀錄資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_attempts');
    }
};