<?php

namespace Database\Seeders;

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
        // 查看資料 ./docker/artisan.sh tinker --execute="dump(App\Models\SystemCredential::first()->only(['id', 'uuid', 'system_id', 'name', 'notes', 'expires_at', 'enabled'])); dump(strlen(App\Models\SystemCredential::first()->token_encrypted) > 0); dump(Illuminate\Support\Facades\Crypt::decryptString(App\Models\SystemCredential::first()->token_encrypted));"
        $system = System::where('code', 'demo')
            ->where('environment', 'development')
            ->firstOrFail();

        SystemCredential::firstOrCreate(
            [
                'system_id' => $system->id,
                'name' => 'Demo Credential',
            ],
            [
                'token_encrypted' => Crypt::encryptString(
                    'msg_demo_local_testing_token'
                ),
                'notes' => 'MSS 內建 Demo 測試憑證。',
                'expires_at' => null,
                'enabled' => true,
            ],
        );
    }
}
