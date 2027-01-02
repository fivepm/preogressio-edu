<?php

use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\EnsureMasterActive;
use App\Http\Middleware\EnsureOperatorActive;
use App\Http\Middleware\EnsureProfileComplete;
use App\Http\Middleware\EnsureSingleDevice;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'webhooks/paycraft/*',
            'webhooks/bunny/*',
        ]);

        $middleware->alias([
            'single.device' => EnsureSingleDevice::class,
            'profile.complete' => EnsureProfileComplete::class,
            'admin' => EnsureAdminAuthenticated::class,
            'operator.active' => EnsureOperatorActive::class,
            'master.active' => EnsureMasterActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
