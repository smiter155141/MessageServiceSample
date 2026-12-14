<?php

use App\Enums\MiddlewareAlias;
use App\Http\Controllers\Api\MessageController;
use Illuminate\Support\Facades\Route;

Route::middleware(MiddlewareAlias::SystemToken->value)->group(function () {
    Route::post('/messages/batch', [MessageController::class, 'batch']);
});
