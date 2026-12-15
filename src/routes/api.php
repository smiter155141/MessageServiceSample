<?php

use App\Enums\MiddlewareAlias;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\SystemCredentialController;
use Illuminate\Support\Facades\Route;

// Systems 管理 API。
Route::prefix('systems')->controller(SystemController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('/{uuid}', 'show');
    Route::put('/{uuid}', 'update');
    Route::delete('/{uuid}', 'destroy');
    Route::patch('/{uuid}/disable', 'disable');
    Route::patch('/{uuid}/enable', 'enable');
});

// System Credentials 管理 API。
Route::prefix('systems/{uuid}/credentials')
    ->controller(SystemCredentialController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');

        Route::get('/{credentialUuid}', 'show');
        Route::put('/{credentialUuid}', 'update');
        Route::delete('/{credentialUuid}', 'destroy');

        Route::patch('/{credentialUuid}/disable', 'disable');
        Route::patch('/{credentialUuid}/enable', 'enable');

        Route::post('/{credentialUuid}/regenerate-token', 'regenerateToken');
    });

// 訊息建立 API。
Route::middleware(MiddlewareAlias::SystemToken->value)->group(function () {
    Route::post('/messages/batch', [MessageController::class, 'batch']);
});
