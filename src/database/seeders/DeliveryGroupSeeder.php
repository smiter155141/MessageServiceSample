<?php

namespace Database\Seeders;

use App\Models\DeliveryEndpoint;
use App\Models\DeliveryGroup;
use App\Models\DeliveryGroupEndpoint;
use Illuminate\Database\Seeder;

class DeliveryGroupSeeder extends Seeder
{
    /**
     * 建立內建 Demo 派送群組及端點關聯。
     */
    public function run(): void
    {
        // ./docker/artisan.sh tinker --execute="dump(App\Models\DeliveryGroup::with('groupEndpoints.deliveryEndpoint')->get()->toArray());"

        // 原有 Demo 群組，保留所有測試端點。
        $demoGroup = DeliveryGroup::firstOrCreate(
            [
                'code' => 'demo',
            ],
            [
                'name' => 'Demo Group',
                'description' => 'MSS 內建測試派送群組。',
                'default_retention_days' => 365,
                'enabled' => true,
            ],
        );

        $demoEndpoints = DeliveryEndpoint::whereIn('code', [
            'demo-discord',
            'demo-google-chat',
            'demo-line',
        ])->get();

        foreach ($demoEndpoints as $endpoint) {
            DeliveryGroupEndpoint::firstOrCreate(
                [
                    'delivery_group_id' => $demoGroup->id,
                    'delivery_endpoint_id' => $endpoint->id,
                ],
                [
                    'enabled' => true,
                ],
            );
        }

        // 各 Provider 獨立測試群組。
        $testGroups = [
            [
                'code' => 'demo-discord',
                'name' => 'Demo Discord Test',
                'description' => 'MSS Discord 獨立測試派送群組。',
                'endpoint_code' => 'demo-discord',
            ],
            [
                'code' => 'demo-google-chat',
                'name' => 'Demo Google Chat Test',
                'description' => 'MSS Google Chat 獨立測試派送群組。',
                'endpoint_code' => 'demo-google-chat',
            ],
            [
                'code' => 'demo-line',
                'name' => 'Demo LINE Test',
                'description' => 'MSS LINE 獨立測試派送群組。',
                'endpoint_code' => 'demo-line',
            ],
        ];

        foreach ($testGroups as $item) {
            $endpoint = DeliveryEndpoint::where(
                'code',
                $item['endpoint_code'],
            )->first();

            if ($endpoint === null) {
                continue;
            }

            $group = DeliveryGroup::firstOrCreate(
                [
                    'code' => $item['code'],
                ],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'default_retention_days' => 365,
                    'enabled' => true,
                ],
            );

            DeliveryGroupEndpoint::firstOrCreate(
                [
                    'delivery_group_id' => $group->id,
                    'delivery_endpoint_id' => $endpoint->id,
                ],
                [
                    'enabled' => true,
                ],
            );
        }
    }
}
