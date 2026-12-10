<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * 執行所有初始資料 Seeder。
     */
    public function run(): void
    {
        // 執行指令 ./docker/artisan.sh db:seed
        $this->call([
            SystemSeeder::class,
            SystemCredentialSeeder::class,
            DeliveryEndpointSeeder::class,
            DeliveryGroupSeeder::class,
        ]);
    }
}
