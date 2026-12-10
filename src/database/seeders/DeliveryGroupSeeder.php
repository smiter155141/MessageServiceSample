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
        $group = DeliveryGroup::firstOrCreate(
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

        $endpoints = DeliveryEndpoint::whereIn('code', [
            'demo-discord',
            'demo-google-chat',
            'demo-line',
        ])->get();

        foreach ($endpoints as $endpoint) {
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