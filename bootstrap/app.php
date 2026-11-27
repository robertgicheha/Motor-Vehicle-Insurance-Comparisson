<?php

use App\Http\Middleware\EnsurePasswordIsFresh;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\LogUserOnline;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ValidateRecaptcha;
use App\Providers\AuthServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withProviders([
        AuthServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // Render (like Heroku/Railway) terminates TLS at its edge and forwards
        // plain HTTP to the container with an X-Forwarded-Proto: https header.
        // Without trusting that header, Laravel thinks every request is plain
        // HTTP and generates http:// URLs for every asset/route — which the
        // browser then blocks as mixed content on the https:// page. The
        // container isn't directly internet-reachable (only the platform's own
        // edge can reach it), so trusting all incoming proxy headers is safe
        // here, matching the standard setup for apps behind a managed PaaS.
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        $middleware->append(ForceHttps::class);
        $middleware->web(append: [
            EnsurePasswordIsFresh::class,
        ]);
        $middleware->alias([
            'online' => LogUserOnline::class,
            'log.activity' => LogActivity::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'recaptcha' => ValidateRecaptcha::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
