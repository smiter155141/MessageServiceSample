<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立傳送群組資料表。
     */
    public function up(): void
    {
        Schema::create('delivery_groups', function (Blueprint $table) {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->uuid('uuid')
                ->unique()
                ->comment('對外識別用 UUID V7。');

            $table->string('code', 100)
                ->unique()
                ->comment('傳送群組代碼。');

            $table->string('name', 150)
                ->comment('傳送群組名稱。');

            $table->text('description')
                ->nullable()
                ->comment('傳送群組說明。');

            $table->unsignedInteger('default_retention_days')
                ->default(365)
                ->comment('預設訊息保留天數。');

            $table->boolean('enabled')
                ->default(true)
                ->comment('是否啟用此傳送群組。');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_groups');
    }
};
