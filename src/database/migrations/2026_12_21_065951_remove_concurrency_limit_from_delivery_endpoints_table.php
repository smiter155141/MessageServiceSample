<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 移除傳送端點的併發數量設定。
     */
    public function up(): void
    {
        Schema::table('delivery_endpoints', function (Blueprint $table) {
            $table->dropColumn('concurrency_limit');
        });
    }

    /**
     * 還原傳送端點的併發數量設定。
     */
    public function down(): void
    {
        Schema::table('delivery_endpoints', function (Blueprint $table) {
            $table->unsignedInteger('concurrency_limit')
                ->default(1)
                ->comment('此傳送端點允許同時執行的最大訊息派送任務數量。');
        });
    }
};