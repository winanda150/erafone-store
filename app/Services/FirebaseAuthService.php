<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use RuntimeException;

/**
 * Firebase Authentication (Google Identity Toolkit REST API v1) client.
 */
class FirebaseAuthService
{
    public function __construct(private FirestoreClient $firestore)
    {
    }

    public function isConfigured(): bool
    {
        return trim((string) config('firebase.web_api_key', '')) !== ''
            && $this->firestore->isConfigured();
    }

    /**
     * Verify user email + password directly against Firebase Authentication.
     *
     * @return array<string, mixed>|null
     */
    public function signInWithPassword(string $email, string $password): ?array
    {
        $apiKey = trim((string) config('firebase.web_api_key', ''));
        if ($apiKey === '') {
            return null;
        }

        $response = $this->firestore->resilientHttp()
            ->post("https://identitytoolkit.googleapis.com/v1/accounts:signInWithPassword?key={$apiKey}", [
                'email' => strtolower(trim($email)),
                'password' => $password,
                'returnSecureToken' => true,
            ]);

        if ($response->failed()) {
            return null;
        }

        $json = $response->json();

        return is_array($json) && ! empty($json['localId']) ? $json : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lookupByEmail(string $email): ?array
    {
        $projectId = $this->firestore->projectId();
        $response = $this->adminHttp()->post(
            "https://identitytoolkit.googleapis.com/v1/projects/{$projectId}/accounts:lookup",
            ['email' => [strtolower(trim($email))]]
        );

        if ($response->failed()) {
            return null;
        }

        $users = $response->json('users');

        return is_array($users) && ! empty($users[0]) ? $users[0] : null;
    }

    /**
     * Fast path for creating a new Firebase Auth user (1 HTTP call), falling back
     * to lookup + update if the email already exists in Firebase Authentication.
     */
    public function createOrUpdateUser(string $email, ?string $password, string $displayName, bool $disabled = false): string
    {
        $resolvedPassword = $password !== null && $password !== '' ? $password : bin2hex(random_bytes(16));

        try {
            $created = $this->createUser($email, $resolvedPassword, $displayName, $disabled);

            return (string) ($created['localId'] ?? '');
        } catch (RuntimeException $e) {
            if (! str_contains($e->getMessage(), 'EMAIL_EXISTS')) {
                throw $e;
            }

            return $this->ensureUser($email, $password, $displayName, $disabled);
        }
    }

    /**
     * Create or update a Firebase Auth user and return its Firebase UID (localId).
     */
    public function ensureUser(string $email, ?string $password, string $displayName, bool $disabled = false): string
    {
        $existing = $this->lookupByEmail($email);

        if ($existing !== null && ! empty($existing['localId'])) {
            $payload = [
                'displayName' => $displayName,
                'disableUser' => $disabled,
            ];
            if ($password !== null && $password !== '') {
                $payload['password'] = $password;
            }
            $this->updateUser((string) $existing['localId'], $payload);

            return (string) $existing['localId'];
        }

        $created = $this->createUser(
            $email,
            $password !== null && $password !== '' ? $password : bin2hex(random_bytes(16)),
            $displayName,
            $disabled
        );

        return (string) ($created['localId'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function createUser(string $email, string $password, string $displayName, bool $disabled = false): array
    {
        $projectId = $this->firestore->projectId();
        $response = $this->adminHttp()->post(
            "https://identitytoolkit.googleapis.com/v1/projects/{$projectId}/accounts",
            [
                'email' => strtolower(trim($email)),
                'password' => $password,
                'displayName' => $displayName,
                'disabled' => $disabled,
                'emailVerified' => true,
            ]
        );

        if ($response->failed()) {
            throw new RuntimeException('Gagal membuat akun di Firebase Authentication: ' . $this->extractErrorCode($response->body()));
        }

        return (array) $response->json();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function updateUser(string $localId, array $attributes): array
    {
        $projectId = $this->firestore->projectId();
        $response = $this->adminHttp()->post(
            "https://identitytoolkit.googleapis.com/v1/projects/{$projectId}/accounts:update",
            array_merge(['localId' => $localId], $attributes)
        );

        if ($response->failed()) {
            throw new RuntimeException('Gagal memperbarui akun di Firebase Authentication: ' . $this->extractErrorCode($response->body()));
        }

        return (array) $response->json();
    }

    public function deleteUser(string $localId): void
    {
        if (trim($localId) === '') {
            return;
        }

        $projectId = $this->firestore->projectId();
        $response = $this->adminHttp()->post(
            "https://identitytoolkit.googleapis.com/v1/projects/{$projectId}/accounts:delete",
            ['localId' => $localId]
        );

        if ($response->failed() && ! str_contains($response->body(), 'USER_NOT_FOUND')) {
            throw new RuntimeException('Gagal menghapus akun di Firebase Authentication: ' . $this->extractErrorCode($response->body()));
        }
    }

    private function extractErrorCode(string $body): string
    {
        $decoded = json_decode($body, true);
        $msg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? 'AUTH_API_ERROR') : 'AUTH_API_ERROR';

        return substr(preg_replace('/[^A-Za-z0-9_:-]/', '_', $msg) ?? 'AUTH_API_ERROR', 0, 80);
    }

    private function adminHttp(): PendingRequest
    {
        return $this->firestore->resilientHttp($this->firestore->accessToken());
    }
}
