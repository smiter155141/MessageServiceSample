<?php

use App\Enums\MiddlewareAlias;
use App\Http\Middleware\VerifyMessageToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            MiddlewareAlias::Message->value . '.token' => \App\Http\Middleware\VerifyMessageToken::class,
            MiddlewareAlias::Management->value . '.token' => \App\Http\Middleware\VerifyManagementToken::class,
        ]);

        // 確保 Message Token 驗證先於 Rate Limiting 執行。
        $middleware->prependToPriorityList(
            ThrottleRequests::class,
            VerifyMessageToken::class
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
