<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // Bungkus semua response JSON /api menjadi amplop {status, message, data}.
        $middleware->appendToGroup('api', \App\Http\Middleware\JsonResponseEnvelope::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
