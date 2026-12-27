<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ErafoneRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_DECAY_SECONDS = 60;

    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $showSetupHint = app()->isLocal() && ! $this->repository->isConfigured();

        return view('auth.login', [
            'firebaseConfigured' => ! $showSetupHint,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $identity = trim((string) $credentials['identity']);
        $throttleKey = 'auth-fail:' . strtolower($identity) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_FAILED_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('identity'))
                ->withErrors([
                    'identity' => "Terlalu banyak percobaan masuk gagal. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        if (! $this->repository->isConfigured()) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors([
                    'identity' => 'Layanan autentikasi belum tersedia saat ini. Silakan hubungi administrator sistem.',
                ]);
        }

        try {
            $remember = $request->boolean('remember');

            if (Auth::attempt([
                'identity' => $identity,
                'password' => (string) $credentials['password'],
            ], $remember)) {
                RateLimiter::clear($throttleKey);
                $request->session()->regenerate();

                /** @var User $user */
                $user = Auth::user();
                $this->repository->recordLoginActivity($user);

                return redirect()->intended(route('dashboard'));
            }
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput($request->only('identity'))
                ->withErrors([
                    'identity' => 'Layanan autentikasi sedang mengalami gangguan sementara. Silakan coba beberapa saat lagi.',
                ]);
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_DECAY_SECONDS);

        return back()
            ->withInput($request->only('identity'))
            ->withErrors(['identity' => 'Email korporat, NIP, atau kata sandi tidak sesuai.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $response = redirect()->route('login');
        if ($request->isSecure()) {
            $response->headers->set('Clear-Site-Data', '"cookies", "storage"');
        }

        return $response;
    }
}
