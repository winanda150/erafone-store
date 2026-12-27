<?php

namespace App\Providers;

use App\Auth\FirestoreUserProvider;
use App\Services\ErafoneRepository;
use App\Services\FirebaseAuthService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->isProduction() || getenv('VERCEL') || getenv('VERCEL_ENV')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request): array {
            $identity = strtolower(trim((string) $request->input('identity', '')));

            return [
                Limit::perMinute(10)->by('login-id:' . $identity . '|' . $request->ip()),
                Limit::perMinute(25)->by('login-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('mutations', function (Request $request): Limit {
            $actorKey = (string) ($request->user()?->getAuthIdentifier() ?: $request->ip());

            return Limit::perMinute(60)->by('mut:' . $actorKey);
        });

        RateLimiter::for('exports', function (Request $request): Limit {
            $actorKey = (string) ($request->user()?->getAuthIdentifier() ?: $request->ip());

            return Limit::perMinute(20)->by('exp:' . $actorKey);
        });

        Auth::provider('firestore', function ($app) {
            return new FirestoreUserProvider(
                $app->make(ErafoneRepository::class),
                $app->make(FirebaseAuthService::class),
            );
        });
    }
}
