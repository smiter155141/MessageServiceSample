<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 新增憑證 Token 類型。
     */
    public function up(): void
    {
        Schema::table('system_credentials', function (Blueprint $table) {
            $table->string('token_type', 30)
                ->default('message')
                ->after('name')
                ->comment('Token 類型：message、management。');
        });
    }

    /**
     * 移除憑證 Token 類型。
     */
    public function down(): void
    {
        Schema::table('system_credentials', function (Blueprint $table) {
            $table->dropColumn('token_type');
        });
    }
};