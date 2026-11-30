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
        // A stale CSRF token produces a 419 with no usable token in the
        // response, so the SPA cannot recover: its auto-retry would send the
        // same stale token and fail again. Return the session's CURRENT token
        // on 419 so the client can resync (via the X-CSRF-TOKEN header) and
        // retry once with a fresh value. This fixes "CSRF token mismatch"
        // after a session rotation, a failed first attempt, or another tab
        // logging in.
        $exceptions->respond(function ($response, $exception, $request) {
            if ($response->getStatusCode() === 419 && $request->hasSession()) {
                try {
                    $response->headers->set('X-CSRF-TOKEN', (string) $request->session()->token());
                } catch (Throwable) {
                    // No session available — leave the response untouched.
                }
            }

            return $response;
        });
    })->create();
