<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立傳送端點資料表。
     */
    public function up(): void
    {
        Schema::create('delivery_endpoints', function (Blueprint $table) {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->string('provider', 50)
                ->index()
                ->comment('傳送平台，例如 discord、google_chat。');

            $table->string('environment', 30)
                ->index()
                ->comment('適用環境，例如 production、testing、development。');

            $table->string('code', 100)
                ->unique()
                ->comment('傳送端點代碼。');

            $table->string('name', 150)
                ->comment('傳送端點名稱。');

            $table->text('description')
                ->nullable()
                ->comment('傳送端點說明。');

            $table->longText('credentials_encrypted')
                ->comment('可逆加密後的平台認證與連線設定。');

            $table->string('queue_name', 150)
                ->unique()
                ->comment('此傳送端點使用的 Redis Queue 名稱。');

            $table->unsignedInteger('rate_limit_count')
                ->default(1)
                ->comment('指定時間區間內允許的最大 API 呼叫次數。');

            $table->unsignedInteger('rate_limit_seconds')
                ->default(1)
                ->comment('API 發送頻率限制的時間區間秒數。');

            $table->unsignedInteger('concurrency_limit')
                ->default(1)
                ->comment('此傳送端點允許同時執行的最大訊息派送任務數量。當多個 Queue Worker 同時處理此端點的派送任務時，必須透過跨 Worker 共用的併發控制機制，確保執行中的任務數量不超過此限制。');

            $table->unsignedInteger('max_content_length')
                ->default(1000)
                ->comment('此傳送端點單次訊息允許的最大內容長度。');

            $table->boolean('enabled')
                ->default(true)
                ->comment('是否啟用此傳送端點。');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_endpoints');
    }
};
