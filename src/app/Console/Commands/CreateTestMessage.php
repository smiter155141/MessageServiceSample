<?php

namespace App\Console\Commands;

use App\Models\DeliveryGroup;
use App\Models\System;
use App\Services\MessageScenarioService;
use App\Services\MessageService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CreateTestMessage extends Command
{
    /**
     * Artisan 指令名稱。
     */
    protected $signature = 'mss:message';

    /**
     * Artisan 指令說明。
     */
    protected $description = '建立測試訊息及對應的派送任務';

    /**
     * 執行 Artisan 指令。
     */
    public function handle(
        MessageScenarioService $scenarioService,
        MessageService $messageService,
    ): int {
        $systems = System::query()
            ->orderBy('id')
            ->get();

        if ($systems->isEmpty()) {
            $this->error('目前沒有任何來源系統。');

            return self::FAILURE;
        }

        $this->table(
            ['ID', '名稱', '代碼', '環境', '啟用'],
            $systems->map(fn(System $system): array => [
                $system->id,
                $system->name,
                $system->code,
                $system->environment->value,
                $system->is_enabled ? '是' : '否',
            ])->all(),
        );

        $systemId = $this->ask('請輸入來源系統 ID');

        if (! is_string($systemId) || ! ctype_digit($systemId)) {
            $this->error('來源系統 ID 格式錯誤。');

            return self::FAILURE;
        }

        $system = $systems->firstWhere('id', (int) $systemId);

        if ($system === null) {
            $this->error('找不到指定的來源系統。');

            return self::FAILURE;
        }

        $groups = DeliveryGroup::query()
            ->orderBy('id')
            ->get();

        if ($groups->isEmpty()) {
            $this->error('目前沒有任何傳送群組。');

            return self::FAILURE;
        }

        $this->newLine();

        $this->table(
            ['ID', '名稱', '代碼', '啟用'],
            $groups->map(fn(DeliveryGroup $group): array => [
                $group->id,
                $group->name,
                $group->code,
                $group->enabled ? '是' : '否',
            ])->all(),
        );

        $groupId = $this->ask('請輸入傳送群組 ID');

        if (! is_string($groupId) || ! ctype_digit($groupId)) {
            $this->error('傳送群組 ID 格式錯誤。');

            return self::FAILURE;
        }

        $group = $groups->firstWhere('id', (int) $groupId);

        if ($group === null) {
            $this->error('找不到指定的傳送群組。');

            return self::FAILURE;
        }

        $scenarios = $scenarioService->scenarios();

        $scenarioKeys = array_keys($scenarios);

        $scenarioOptions = array_map(
            fn(array $scenario): string => $scenario['name'],
            array_values($scenarios),
        );

        $this->newLine();

        $selectedScenario = $this->choice(
            '請選擇測試訊息情境',
            $scenarioOptions,
        );

        $selectedPosition = array_search(
            $selectedScenario,
            $scenarioOptions,
            true,
        );

        if ($selectedPosition === false) {
            $this->error('找不到指定的測試訊息情境。');

            return self::FAILURE;
        }

        $scenarioKey = $scenarioKeys[$selectedPosition];
        $scenario = $scenarios[$scenarioKey];

        $content = $scenarioService->generate($scenarioKey);

        // 是否使用預定派送。
        $scheduledAt = null;

        if ($this->confirm('是否設定預定派送？', false)) {
            $seconds = $this->ask('請輸入幾秒後派送', '10');

            if (
                ! is_string($seconds)
                || ! ctype_digit($seconds)
                || (int) $seconds < 1
            ) {
                $this->error('預定派送秒數必須是大於 0 的整數。');

                return self::FAILURE;
            }

            $scheduledAt = now()->addSeconds((int) $seconds);
        }

        $this->newLine();

        $this->table(
            ['項目', '內容'],
            [
                ['來源系統', $system->name],
                ['系統環境', $system->environment->value],
                ['傳送群組', $group->name],
                ['測試情境', $scenario['name']],
                ['情境說明', $scenario['description']],
                ['訊息長度', mb_strlen($content, 'UTF-8')],
                ['派送方式', $scheduledAt === null ? '立即派送' : '預定派送'],
                ['預定派送時間', $scheduledAt?->toDateTimeString() ?? '無'],
            ],
        );

        if (! $this->confirm('確定要建立測試訊息嗎？', false)) {
            $this->warn('已取消建立。');

            return self::SUCCESS;
        }

        try {
            $message = $messageService->create(
                system: $system,
                deliveryGroup: $group,
                content: $content,
                scheduledAt: $scheduledAt,
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $error) {
                    $this->error($error);
                }
            }

            return self::FAILURE;
        }

        $this->newLine();

        $this->info('測試訊息建立成功。');

        $this->table(
            ['項目', '內容'],
            [
                ['Message UUID', $message->uuid],
                ['Message Status', $message->status->value],
                ['Scheduled At', $message->scheduled_at?->toDateTimeString() ?? '無'],
                ['Delivery Tasks', $message->deliveryTasks()->count()],
            ],
        );

        return self::SUCCESS;
    }
}
