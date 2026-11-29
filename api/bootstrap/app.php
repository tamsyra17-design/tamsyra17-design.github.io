<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The app sits behind the Cloudflare Tunnel, so trust its forwarded
        // headers. Without this, generated URLs use http:// and browsers block
        // them as mixed content on the https storefront.
        $middleware->trustProxies(at: '*');

        // Security headers on every response; also drops X-Powered-By.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // API requests are never redirected to a web login page; they are
        // rendered as JSON by the exception handler below. Resolving
        // route('login') here would fail because this app has no such route.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : '/login'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The API is JSON-only. Without this, an unauthenticated request that
        // does not send "Accept: application/json" tries to redirect to a
        // login route this API does not have and fails with a 500.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
