<?php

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
        // Render (and any similar PaaS) terminates TLS at its edge proxy and
        // forwards plain HTTP to the container. Without trusting that proxy,
        // Laravel ignores X-Forwarded-Proto, believes the request is HTTP, and
        // generates http:// asset URLs — which the browser then blocks as mixed
        // content on an HTTPS page, leaving the site unstyled.
        //
        // The proxy's IP is dynamic and the container is only reachable through
        // it, so trusting all proxies is the documented approach for this setup.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
