<?php

namespace App\Providers;

use App\Auth\FirestoreUserProvider;
use App\Services\ErafoneRepository;
use App\Services\FirebaseAuthService;
use Illuminate\Support\Facades\Auth;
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

        Auth::provider('firestore', function ($app) {
            return new FirestoreUserProvider(
                $app->make(ErafoneRepository::class),
                $app->make(FirebaseAuthService::class),
            );
        });
    }
}
