<?php

use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\PrerenderForBots;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Http\Middleware\SecurityHeaders;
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
        // SecurityHeaders must be the FIRST web middleware (prepend, not
        // append) so 302 install redirects, 503 maintenance pages and bot
        // prerender responses all carry the headers. Maintenance must run
        // before the bot prerender — otherwise a bot UA bypasses maintenance
        // mode and gets the full site content.
        $middleware->web(
            append: [
                RedirectIfNotInstalled::class,
                CheckMaintenanceMode::class,
                PrerenderForBots::class,
            ],
            prepend: [SecurityHeaders::class],
        );
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->expectsJson()) {
                return null;
            }

            return route('admin.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
