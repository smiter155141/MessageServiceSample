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
        $systems = [
            [
                'code' => 'demo',
                'name' => 'Demo System',
                'description' => 'MSS 內建訊息測試來源系統。',
            ],
            [
                'code' => 'demo-management',
                'name' => 'Demo Management System',
                'description' => 'MSS 內建管理測試來源系統。',
            ],
        ];

        foreach ($systems as $system) {
            System::firstOrCreate(
                [
                    'code' => $system['code'],
                    'environment' => SystemEnvironment::Development,
                ],
                [
                    'name' => $system['name'],
                    'description' => $system['description'],
                    'is_enabled' => true,
                ],
            );
        }
    }
}
