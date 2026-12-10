<?php

namespace Database\Seeders;

use App\Enums\DeliveryProvider;
use App\Enums\SystemEnvironment;
use App\Models\DeliveryEndpoint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class DeliveryEndpointSeeder extends Seeder
{
    /**
     * 建立內建 Demo 派送端點。
     */
    public function run(): void
    {
        // ./docker/artisan.sh tinker --execute="dump(App\Models\DeliveryEndpoint::all(['id', 'uuid', 'provider', 'environment', 'code', 'name', 'queue_name', 'enabled'])->toArray());"
        $endpoints = [
            [
                'provider' => DeliveryProvider::Discord,
                'environment' => SystemEnvironment::Development,
                'code' => 'demo-discord',
                'name' => 'Demo Discord',
                'description' => 'MSS 內建 Discord 測試端點。',
                'queue_name' => 'demo-discord',
            ],
            [
                'provider' => DeliveryProvider::GoogleChat,
                'environment' => SystemEnvironment::Development,
                'code' => 'demo-google-chat',
                'name' => 'Demo Google Chat',
                'description' => 'MSS 內建 Google Chat 測試端點。',
                'queue_name' => 'demo-google-chat',
            ],
            [
                'provider' => DeliveryProvider::LINE,
                'environment' => SystemEnvironment::Development,
                'code' => 'demo-line',
                'name' => 'Demo LINE',
                'description' => 'MSS 內建 LINE 測試端點。',
                'queue_name' => 'demo-line',
            ],
        ];

        foreach ($endpoints as $endpoint) {
            DeliveryEndpoint::firstOrCreate(
                [
                    'code' => $endpoint['code'],
                ],
                [
                    'provider' => $endpoint['provider'],
                    'environment' => $endpoint['environment'],
                    'name' => $endpoint['name'],
                    'description' => $endpoint['description'],
                    'credentials_encrypted' => Crypt::encryptString('{}'),
                    'queue_name' => $endpoint['queue_name'],
                    'rate_limit_count' => 1,
                    'rate_limit_seconds' => 1,
                    'concurrency_limit' => 1,
                    'max_content_length' => 1000,
                    'enabled' => true,
                ],
            );
        }
    }
}