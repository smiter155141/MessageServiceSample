<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 建立 傳送群組 與 傳送端點 關聯資料表。
     */
    public function up(): void
    {
        Schema::create('delivery_group_endpoints', function (Blueprint $table) {
            $table->id()
                ->comment('內部主鍵 ID。');

            $table->foreignId('delivery_group_id')
                ->comment('傳送群組 ID。')
                ->constrained('delivery_groups')
                ->restrictOnDelete();

            $table->foreignId('delivery_endpoint_id')
                ->comment('傳送端點 ID。')
                ->constrained('delivery_endpoints')
                ->restrictOnDelete();

            $table->boolean('enabled')
                ->default(true)
                ->comment('是否啟用此群組與傳送端點的關聯。');

            $table->timestamps();

            $table->unique(
                [
                    'delivery_group_id',
                    'delivery_endpoint_id',
                ],
                'delivery_group_endpoint_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_group_endpoints');
    }
};
