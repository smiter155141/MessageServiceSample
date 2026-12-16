<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * 每天凌晨 02:00 清理過期訊息。
 */
Schedule::command('mss:cleanup-expired-messages')
    ->dailyAt('02:00')
    ->withoutOverlapping();

/**
 * 每 5 分鐘執行一次訊息補償。
 */
Schedule::command('mss:recover-messages')
    ->everyFiveMinutes()
    ->withoutOverlapping();
