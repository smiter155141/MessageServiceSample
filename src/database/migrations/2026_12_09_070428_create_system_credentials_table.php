<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立系統憑證資料表。
     */
    public function up(): void
    {
        Schema::create('system_credentials', function (Blueprint $table) {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->foreignId('system_id')
                ->comment('所屬來源系統 ID。')
                ->constrained('systems') // 建立外鍵
                ->restrictOnDelete(); // 如果有其他資料引用這筆 System，就禁止刪除

            $table->string('name', 150)
                ->comment('憑證名稱。');

            $table->longText('token_encrypted')
                ->comment('可逆加密後的 API Token。');

            $table->text('notes')
                ->nullable()
                ->comment('憑證備註。');

            $table->timestamp('expires_at')
                ->nullable()
                ->comment('憑證到期時間，NULL 表示永不到期。');

            $table->timestamp('last_used_at')
                ->nullable()
                ->comment('最近一次成功驗證時間。');

            $table->boolean('enabled')
                ->default(true)
                ->comment('是否啟用此憑證。');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_credentials');
    }
};
