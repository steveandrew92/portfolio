<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Duitku posts payment results server-to-server; it has no CSRF token.
        $middleware->validateCsrfTokens(except: ['payment/duitku/callback']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
