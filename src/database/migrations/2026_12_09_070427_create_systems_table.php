<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立系統資料表。
     */
    public function up(): void
    {
        Schema::create('systems', function (Blueprint $table) {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->string('code', 100)
                ->comment('來源系統代碼。');

            $table->string('name', 150)
                ->comment('來源系統名稱。');

            $table->text('description')
                ->nullable()
                ->comment('來源系統說明。');

            $table->string('environment', 30)
                ->comment('來源系統環境，例如 production、testing、development。');

            $table->boolean('is_enabled')
                ->default(true)
                ->comment('是否允許此來源系統呼叫訊息服務。');

            $table->timestamps();

            $table->unique(
                ['code', 'environment'],
                'system_code_environment_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('systems');
    }
};
