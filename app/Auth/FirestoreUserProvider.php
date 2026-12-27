<?php

namespace App\Auth;

use App\Models\User;
use App\Services\ErafoneRepository;
use App\Services\FirebaseAuthService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Hash;

class FirestoreUserProvider implements UserProvider
{
    public function __construct(
        private ErafoneRepository $repository,
        private FirebaseAuthService $firebaseAuth,
    ) {
    }

    public function retrieveById($identifier): ?Authenticatable
    {
        return $this->repository->findUserByNip((string) $identifier);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $user = $this->retrieveById($identifier);
        if (! $user || ! $user->getRememberToken()) {
            return null;
        }

        return hash_equals((string) $user->getRememberToken(), (string) $token) ? $user : null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        if ($user instanceof User) {
            $user->setRememberToken($token);
            $this->repository->updateUserFields($user->nip, ['remember_token' => $token]);
        }
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $identity = trim((string) ($credentials['identity'] ?? $credentials['email'] ?? $credentials['nip'] ?? ''));
        if ($identity === '') {
            return null;
        }

        return $this->repository->findUserByIdentity($identity);
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $plain = (string) ($credentials['password'] ?? '');
        if ($plain === '') {
            return false;
        }

        if ($user instanceof User && $this->firebaseAuth->isConfigured()) {
            $authResult = $this->firebaseAuth->signInWithPassword($user->email, $plain);
            if ($authResult === null) {
                return false;
            }

            if ($user->firebase_uid === '' && ! empty($authResult['localId'])) {
                $user->firebase_uid = (string) $authResult['localId'];
                $this->repository->updateUserFields($user->nip, ['firebase_uid' => $user->firebase_uid]);
            }

            return true;
        }

        return Hash::check($plain, $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if (! $user instanceof User || $this->firebaseAuth->isConfigured()) {
            return;
        }

        $plain = (string) ($credentials['password'] ?? '');
        if ($plain !== '' && (Hash::needsRehash($user->getAuthPassword()) || $force)) {
            $this->repository->updateUserFields($user->nip, ['password_hash' => Hash::make($plain)]);
        }
    }
}
