<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ErafoneRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'firebaseConfigured' => $this->repository->isConfigured(),
            'firebaseProjectId' => $this->repository->projectId(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! $this->repository->isConfigured()) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => 'Kredensial Firebase Service Account (FIREBASE_CREDENTIALS) belum dikonfigurasi.']);
        }

        try {
            $candidate = $this->repository->findUserByIdentity((string) $credentials['identity']);
            if ($candidate && $candidate->status !== 'Aktif') {
                return back()
                    ->withInput($request->only('identity'))
                    ->withErrors(['identity' => 'Akun staf berstatus Nonaktif. Hubungi Area Manager untuk aktivasi.']);
            }

            $remember = $request->boolean('remember');

            if (Auth::attempt([
                'identity' => trim((string) $credentials['identity']),
                'password' => (string) $credentials['password'],
            ], $remember)) {
                $request->session()->regenerate();

                /** @var User $user */
                $user = Auth::user();
                $this->repository->recordLoginActivity($user);

                return redirect()->intended(route('dashboard'));
            }
        } catch (Throwable $e) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => 'Koneksi Cloud Firestore gagal: ' . $e->getMessage()]);
        }

        return back()
            ->withInput($request->only('identity'))
            ->withErrors(['identity' => 'Email korporat, NIP, atau kata sandi tidak sesuai.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
