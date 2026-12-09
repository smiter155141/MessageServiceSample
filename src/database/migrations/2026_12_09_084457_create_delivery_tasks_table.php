<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立訊息派送任務資料表。
     */
    public function up(): void
    {
        Schema::create('delivery_tasks', function (Blueprint $table): void {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->foreignId('message_id')
                ->comment('所屬的原始訊息 ID。')
                ->constrained('messages')
                ->cascadeOnDelete();

            $table->foreignId('delivery_endpoint_id')
                ->comment('負責派送此任務的傳送端點 ID。')
                ->constrained('delivery_endpoints')
                ->restrictOnDelete();

            $table->unsignedInteger('sequence')
                ->comment('此派送任務在同一訊息分段中的順序編號。');

            $table->unsignedInteger('total_parts')
                ->comment('此訊息分段後的總段數。');

            $table->longText('content')
                ->comment('此派送任務實際要傳送的訊息內容。');

            $table->string('priority', 20)
                ->index()
                ->comment('此派送任務的派送優先級。');

            $table->string('status', 30)
                ->index()
                ->comment('此派送任務目前的處理狀態。');

            $table->unsignedInteger('attempt_count')
                ->default(0)
                ->comment('此派送任務已執行的派送嘗試次數。');

            $table->unsignedInteger('max_attempts')
                ->default(3)
                ->comment('此派送任務允許執行的最大派送嘗試次數。');

            $table->timestamp('next_retry_at')
                ->nullable()
                ->index()
                ->comment('此派送任務下次允許重試的時間。');

            $table->timestamp('last_attempt_at')
                ->nullable()
                ->comment('此派送任務最近一次開始執行派送的時間。');

            $table->timestamp('sent_at')
                ->nullable()
                ->comment('此派送任務成功送達外部平台的時間。');

            $table->unsignedSmallInteger('last_http_status')
                ->nullable()
                ->comment('最近一次派送請求收到的 HTTP 狀態碼。');

            $table->string('last_error_code', 100)
                ->nullable()
                ->comment('最近一次派送失敗的錯誤代碼。');

            $table->text('last_error_message')
                ->nullable()
                ->comment('最近一次派送失敗的錯誤訊息。');

            $table->timestamps();

            $table->unique(
                ['message_id', 'delivery_endpoint_id', 'sequence'],
                'delivery_task_message_endpoint_sequence_unique'
            );

            $table->index(
                'created_at',
                'delivery_task_created_at_index'
            );
        });
    }

    /**
     * 刪除訊息派送任務資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_tasks');
    }
};
