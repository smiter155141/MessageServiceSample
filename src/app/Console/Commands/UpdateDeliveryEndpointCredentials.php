<?php

namespace App\Console\Commands;

use App\Models\DeliveryEndpoint;
use App\Services\DeliveryEndpointCredentialService;
use Illuminate\Console\Command;

class UpdateDeliveryEndpointCredentials extends Command
{
    /**
     * Artisan 指令名稱。
     *
     * @var string
     */
    protected $signature = 'mss:endpoint-credentials';

    /**
     * Artisan 指令說明。
     *
     * @var string
     */
    protected $description = '更新派送端點的加密憑證';

    /**
     * 執行 Artisan 指令。
     */
    public function handle(
        DeliveryEndpointCredentialService $service,
    ): int {
        $endpoints = DeliveryEndpoint::query()
            ->orderBy('id')
            ->get();

        if ($endpoints->isEmpty()) {
            $this->error('目前沒有任何派送端點。');

            return self::FAILURE;
        }

        $this->table(
            ['ID', '名稱', 'Provider', '環境', '啟用'],
            $endpoints->map(fn(DeliveryEndpoint $endpoint): array => [
                $endpoint->id,
                $endpoint->name,
                $endpoint->provider->value,
                $endpoint->environment->value,
                $endpoint->enabled ? '是' : '否',
            ])->all(),
        );

        $endpointId = $this->ask('請輸入要更新的端點 ID');

        if (
            ! is_string($endpointId)
            || ! ctype_digit($endpointId)
        ) {
            $this->error('端點 ID 格式錯誤。');

            return self::FAILURE;
        }

        $endpoint = $endpoints->firstWhere('id', (int) $endpointId);

        if ($endpoint === null) {
            $this->error('找不到指定的派送端點。');

            return self::FAILURE;
        }

        $profiles = collect(
            config('services.mss.endpoint_credential_profiles', []),
        )->filter(
            fn(array $profile): bool => ($profile['provider'] ?? null) === $endpoint->provider->value,
        );

        if ($profiles->isEmpty()) {
            $this->error('找不到符合此 Provider 的憑證設定組。');

            return self::FAILURE;
        }

        $this->newLine();

        $this->info("目前選擇：{$endpoint->name}");
        $this->info("Provider：{$endpoint->provider->value}");

        $profileKeys = $profiles->keys()->values();

        $profileOptions = $profiles->map(
            fn(array $profile): string =>
            $profile['name'] ?? '未命名設定組',
        )->values()->all();

        $selectedIndex = $this->choice(
            '請選擇要使用的憑證設定組',
            $profileOptions,
        );

        $selectedPosition = array_search(
            $selectedIndex,
            $profileOptions,
            true,
        );

        if ($selectedPosition === false) {
            $this->error('找不到指定的憑證設定組。');

            return self::FAILURE;
        }

        $profileKey = $profileKeys[$selectedPosition];
        $profile = $profiles->get($profileKey);

        if ($profile === null) {
            $this->error('找不到指定的憑證設定組。');

            return self::FAILURE;
        }

        $credentials = $profile['credentials'] ?? [];

        if (! is_array($credentials) || $credentials === []) {
            $this->error('憑證設定組沒有設定任何憑證。');

            return self::FAILURE;
        }

        foreach ($credentials as $key => $value) {
            if (! is_string($value) || trim($value) === '') {
                $this->error("憑證設定組缺少必要欄位：{$key}");

                return self::FAILURE;
            }
        }

        $this->newLine();

        $this->table(
            ['項目', '內容'],
            [
                ['端點', $endpoint->name],
                ['Provider', $endpoint->provider->value],
                ['憑證設定組', $profile['name'] ?? $profileKey],
            ],
        );

        if (! $this->confirm('確定要更新此端點的憑證嗎？', false)) {
            $this->warn('已取消更新。');

            return self::SUCCESS;
        }

        $service->update($endpoint, $credentials);

        $this->info('派送端點憑證更新成功。');

        return self::SUCCESS;
    }
}