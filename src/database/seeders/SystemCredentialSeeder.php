<?php

namespace Database\Seeders;

use App\Enums\CredentialTokenType;
use App\Enums\SystemEnvironment;
use App\Models\System;
use App\Models\SystemCredential;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class SystemCredentialSeeder extends Seeder
{
    /**
     * 建立內建 Demo 系統憑證。
     */
    public function run(): void
    {
        $credentials = [
            [
                'system_code' => 'demo',
                'name' => 'Demo Message Credential',
                'token_type' => CredentialTokenType::Message,
                'token' => 'msg_demo_local_testing_token',
                'notes' => 'MSS 內建 Demo Message 測試憑證。',
            ],
            [
                'system_code' => 'demo-management',
                'name' => 'Demo Management Credential',
                'token_type' => CredentialTokenType::Management,
                'token' => 'mgmt_demo_local_testing_token',
                'notes' => 'MSS 內建 Demo Management 測試憑證。',
            ],
        ];

        foreach ($credentials as $credential) {
            $system = System::where('code', $credential['system_code'])
                ->where('environment', SystemEnvironment::Development)
                ->firstOrFail();

            SystemCredential::firstOrCreate(
                [
                    'system_id' => $system->id,
                    'name' => $credential['name'],
                ],
                [
                    'token_type' => $credential['token_type'],
                    'token_encrypted' => Crypt::encryptString($credential['token']),
                    'notes' => $credential['notes'],
                    'expires_at' => null,
                    'enabled' => true,
                ],
            );
        }
    }
}
