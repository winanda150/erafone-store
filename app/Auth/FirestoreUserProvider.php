<?php

namespace App\Auth;

use App\Models\User;
use App\Services\ErafoneRepository;
use App\Services\FirebaseAuthService;
use App\Services\FirestoreClient;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Hash;

class FirestoreUserProvider implements UserProvider
{
    /**
     * Precomputed bcrypt hash used for constant-time dummy verification
     * when a login identity does not match any user.
     */
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(
        private ErafoneRepository $repository,
        private FirebaseAuthService $firebaseAuth,
    ) {
    }

    public function retrieveById($identifier): ?Authenticatable
    {
        $id = strtoupper(trim((string) $identifier));
        if ($id === '' || ! FirestoreClient::isValidDocumentId($id)) {
            return null;
        }

        return $this->repository->findUserByNip($id);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $user = $this->retrieveById($identifier);
        if (! $user instanceof User || $user->status !== 'Aktif') {
            return null;
        }

        $rememberToken = (string) $user->getRememberToken();
        if ($rememberToken === '' || (string) $token === '') {
            return null;
        }

        return hash_equals($rememberToken, (string) $token) ? $user : null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        if ($user instanceof User && FirestoreClient::isValidDocumentId($user->nip)) {
            $user->setRememberToken($token);
            $this->repository->updateUserFields($user->nip, ['remember_token' => $token]);
        }
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $identity = trim((string) ($credentials['identity'] ?? $credentials['email'] ?? $credentials['nip'] ?? ''));
        if ($identity === '' || strlen($identity) > 150) {
            return null;
        }

        $user = $this->repository->findUserByIdentity($identity);
        if ($user === null && ! $this->firebaseAuth->isConfigured()) {
            Hash::check((string) ($credentials['password'] ?? ''), self::DUMMY_BCRYPT_HASH);
        }

        return $user;
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $plain = (string) ($credentials['password'] ?? '');
        if ($plain === '' || strlen($plain) > 128) {
            return false;
        }

        if ($user instanceof User && $user->status !== 'Aktif') {
            if (! $this->firebaseAuth->isConfigured()) {
                Hash::check($plain, self::DUMMY_BCRYPT_HASH);
            }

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

        $storedHash = $user->getAuthPassword();
        if ($storedHash === '') {
            Hash::check($plain, self::DUMMY_BCRYPT_HASH);

            return false;
        }

        return Hash::check($plain, $storedHash);
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if (! $user instanceof User || $this->firebaseAuth->isConfigured()) {
            return;
        }

        $plain = (string) ($credentials['password'] ?? '');
        if ($plain !== '' && strlen($plain) <= 128 && (Hash::needsRehash($user->getAuthPassword()) || $force)) {
            $this->repository->updateUserFields($user->nip, ['password_hash' => Hash::make($plain)]);
        }
    }
}
