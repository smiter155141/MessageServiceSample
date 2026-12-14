<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->uuid('requested_delivery_group_uuid')
                ->nullable()
                ->after('delivery_group_id')
                ->comment('原始請求指定的傳送群組 UUID');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropColumn('requested_delivery_group_uuid');
        });
    }
};
