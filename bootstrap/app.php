<?php

use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackUserActivity;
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
        $configuredProxies = env('TRUSTED_PROXIES');
        $isVercel = (bool) (getenv('VERCEL') || getenv('VERCEL_ENV'));

        $trustedAt = match (true) {
            is_string($configuredProxies) && trim($configuredProxies) === '*' => '*',
            is_string($configuredProxies) && trim($configuredProxies) !== '' => array_values(array_filter(array_map('trim', explode(',', $configuredProxies)))),
            $isVercel => '*',
            default => ['127.0.0.1', '::1'],
        };

        // Exclude HEADER_X_FORWARDED_HOST to prevent Host-header poisoning
        $middleware->trustProxies(
            at: $trustedAt,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PORT,
        );

        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureUserRole::class,
            'track.activity' => TrackUserActivity::class,
        ]);

        // Ensure redirect target for unauthenticated users is /login
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
