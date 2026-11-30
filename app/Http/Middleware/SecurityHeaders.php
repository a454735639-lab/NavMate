<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // Generate a per-request CSP nonce
        $nonce = base64_encode(random_bytes(16));
        // Share nonce with Blade views so they can add nonce="{{ $cspNonce }}" to script/style tags
        View::share('cspNonce', $nonce);

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            // Exceptions rendered by Laravel's handler normally bypass this
            // middleware's post-processing (e.g. 419 CSRF mismatch, 500).
            // Report + render here so error responses still get security headers.
            $handler = app(ExceptionHandler::class);
            $handler->report($e);
            $response = $handler->render($request, $e);
        }

        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');

        // Prevent MIME-type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Enable browser XSS protection
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Referrer policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Content Security Policy (nonce-based — blocks injected inline scripts)
        // The flag lives in config (config/app.php) — reading env() at runtime
        // silently breaks once the production config is cached, because .env is
        // no longer loaded after `config:cache`.
        $cspDisabled = config('app.csp_disabled', false);

        if (! $cspDisabled) {
            $csp = "default-src 'self'; ";
            $csp .= "script-src 'self' 'nonce-{$nonce}'; ";
            $csp .= "style-src 'self' 'unsafe-inline'; ";
            $csp .= "img-src 'self' data: https: http:; ";
            $csp .= "font-src 'self' data:; ";
            $csp .= "connect-src 'self'; ";
            $csp .= "frame-ancestors 'none';";
            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
