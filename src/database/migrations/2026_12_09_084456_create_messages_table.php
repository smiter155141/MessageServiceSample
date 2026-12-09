<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立原始訊息資料表。
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table): void {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->foreignId('system_id')
                ->comment('提交此訊息的來源系統 ID。')
                ->constrained('systems')
                ->restrictOnDelete();

            $table->foreignId('delivery_group_id')
                ->comment('此訊息使用的派送群組 ID。')
                ->constrained('delivery_groups')
                ->restrictOnDelete();

            $table->string('environment', 30)
                ->index()
                ->comment('建立此訊息時來源系統所屬的環境。');

            $table->string('message_type', 30)
                ->index()
                ->comment('訊息類型，例如 user、system、system_error。');

            $table->string('priority', 20)
                ->index()
                ->comment('訊息派送優先級，例如 low、normal、high、urgent。');

            $table->longText('content')
                ->comment('來源系統提交的原始訊息內容。');

            $table->string('status', 30)
                ->index()
                ->comment('訊息目前的整體派送狀態。');

            $table->timestamp('scheduled_at')
                ->nullable()
                ->index()
                ->comment('預定開始派送的時間，NULL 表示立即派送。');

            $table->unsignedInteger('retention_days')
                ->comment('此訊息實際採用的資料保留天數。');

            $table->timestamp('delete_at')
                ->index()
                ->comment('預計刪除此訊息與相關資料的時間。');

            $table->timestamp('completed_at')
                ->nullable()
                ->comment('訊息所有派送任務完成的時間。');

            $table->timestamps();

            $table->index(
                'created_at',
                'message_created_at_index'
            );
        });
    }

    /**
     * 刪除原始訊息資料表。
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
