<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use ReflectionProperty;
use Tests\TestCase;

class CsrfRecoveryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A stale CSRF token yields a 419. The app's exception response callback
     * must attach the session's CURRENT token so the SPA can resync its meta
     * tag and retry successfully — otherwise it retries with the same stale
     * token and the user sees "CSRF token mismatch".
     *
     * Laravel's CSRF middleware is unconditionally skipped in tests, so we
     * exercise the response callback directly instead of via a real 419.
     */
    public function test_csrf_mismatch_response_carries_fresh_token(): void
    {
        $expectedToken = 'the-current-session-token';

        // Seed a real session store with a token, so session()->token() works.
        $this->startSession();
        Session::put('_token', $expectedToken);

        // Pull the respond() callback registered in bootstrap/app.php.
        $handler = $this->app->make(ExceptionHandler::class);
        $prop = new ReflectionProperty($handler, 'finalizeResponseCallback');
        $callback = $prop->getValue($handler);

        $this->assertNotNull($callback, 'bootstrap/app.php must register an exception respond callback');

        $request = Request::create('/api/login', 'POST');
        $request->setLaravelSession($this->app->make('session.store'));

        $response = new Response('', 419);
        $result = $callback($response, new \RuntimeException('stale'), $request);

        $this->assertSame(419, $result->getStatusCode());
        $this->assertSame($expectedToken, $result->headers->get('X-CSRF-TOKEN'));
    }

    /**
     * Non-419 responses must not be modified by the callback.
     */
    public function test_non_csrf_error_is_untouched(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);
        $prop = new ReflectionProperty($handler, 'finalizeResponseCallback');
        $callback = $prop->getValue($handler);

        $this->assertNotNull($callback);

        $request = Request::create('/api/login', 'POST');
        $response = new Response('', 500);

        $result = $callback($response, new \RuntimeException('boom'), $request);

        $this->assertNull($result->headers->get('X-CSRF-TOKEN'));
    }
}
