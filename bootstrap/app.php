<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SanitizeAndGuardRequestMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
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
        $middleware->trustProxies(at: '*');

        $middleware->append([
            SanitizeAndGuardRequestMiddleware::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'security.headers' => SecurityHeadersMiddleware::class,
            'security.guard' => SanitizeAndGuardRequestMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/doit',
        ]);

        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            return $user ? route($user->dashboardRoute()) : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
