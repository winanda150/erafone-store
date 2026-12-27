<?php

namespace App\Providers;

use App\Auth\FirestoreUserProvider;
use App\Services\ErafoneRepository;
use App\Services\FirebaseAuthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::provider('firestore', function ($app) {
            return new FirestoreUserProvider(
                $app->make(ErafoneRepository::class),
                $app->make(FirebaseAuthService::class),
            );
        });
    }
}
