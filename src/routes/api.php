<?php

use App\Enums\MiddlewareAlias;
use App\Http\Controllers\Api\DeliveryEndpointController;
use App\Http\Controllers\Api\DeliveryGroupController;
use App\Http\Controllers\Api\DeliveryGroupEndpointController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\SystemCredentialController;
use Illuminate\Support\Facades\Route;

// 管理 API。
Route::middleware(MiddlewareAlias::Management->value . '.token')->group(function () {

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

    // Delivery Groups 管理 API。
    Route::prefix('delivery-groups')
        ->controller(DeliveryGroupController::class)
        ->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');

            Route::get('/{uuid}', 'show');
            Route::put('/{uuid}', 'update');
            Route::delete('/{uuid}', 'destroy');

            Route::patch('/{uuid}/disable', 'disable');
            Route::patch('/{uuid}/enable', 'enable');
        });

    // Delivery Group Endpoints 關聯管理 API。
    Route::prefix('delivery-groups/{groupUuid}/endpoints')
        ->controller(DeliveryGroupEndpointController::class)
        ->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::delete('/{endpointUuid}', 'destroy');
        });

    // Delivery Endpoints 管理 API。
    Route::prefix('delivery-endpoints')
        ->controller(DeliveryEndpointController::class)
        ->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');

            Route::get('/{uuid}', 'show');
            Route::put('/{uuid}', 'update');
            Route::delete('/{uuid}', 'destroy');

            Route::patch('/{uuid}/disable', 'disable');
            Route::patch('/{uuid}/enable', 'enable');
        });

    // 訊息查詢 API。
    Route::prefix('messages')->controller(MessageController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/{uuid}', 'show');
        Route::get('/{uuid}/tasks', 'tasks');
    });
});

// 訊息建立 API。
Route::middleware([
    MiddlewareAlias::Message->value . '.token',
    'throttle:' . MiddlewareAlias::Message->value,
])->group(function () {
    Route::post('/messages/batch', [MessageController::class, 'batch']);
});
