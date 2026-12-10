<?php

namespace Database\Seeders;

use App\Enums\SystemEnvironment;
use App\Models\System;
use Illuminate\Database\Seeder;

class SystemSeeder extends Seeder
{
    /**
     * 建立內建 Demo 來源系統。
     */
    public function run(): void
    {
        // 查看資料 ./docker/artisan.sh tinker --execute="dump(App\Models\System::all(['id', 'uuid', 'code', 'name', 'environment', 'is_enabled'])->toArray());"
        System::firstOrCreate(
            [
                'code' => 'demo',
                'environment' => SystemEnvironment::Development,
            ],
            [
                'name' => 'Demo System',
                'description' => 'MSS 內建測試來源系統。',
                'is_enabled' => true,
            ],
        );
    }
}
