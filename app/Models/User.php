<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

/**
 * Firestore-backed Erafone staff user model.
 */
class User implements AuthenticatableContract
{
    use Authenticatable;

    public const ROLES = [
        'Area Manager',
        'Store Leader',
        'ERO (Sales)',
        'Cashier',
        'Inventory',
    ];

    public string $id = '';
    public string $nip = '';
    public string $firebase_uid = '';
    public string $name = '';
    public string $email = '';
    public string $role = 'Cashier';
    public string $branch = '';
    public string $status = 'Aktif';
    public string $password_hash = '';
    public ?string $last_login = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    /** @var string */
    protected $rememberTokenName = 'remember_token';
    public ?string $remember_token = null;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function fill(array $attributes): self
    {
        $this->nip = (string) ($attributes['nip'] ?? $attributes['id'] ?? $this->nip);
        $this->id = (string) ($attributes['id'] ?? $this->nip);
        $this->firebase_uid = (string) ($attributes['firebase_uid'] ?? $this->firebase_uid);
        $this->name = (string) ($attributes['name'] ?? $this->name);
        $this->email = (string) ($attributes['email'] ?? $this->email);
        $this->role = (string) ($attributes['role'] ?? $this->role);
        $this->branch = (string) ($attributes['branch'] ?? $this->branch);
        $this->status = (string) ($attributes['status'] ?? $this->status);
        $this->password_hash = (string) ($attributes['password_hash'] ?? $attributes['password'] ?? $this->password_hash);
        $this->last_login = isset($attributes['last_login']) ? (string) $attributes['last_login'] : $this->last_login;
        $this->created_at = isset($attributes['created_at']) ? (string) $attributes['created_at'] : $this->created_at;
        $this->updated_at = isset($attributes['updated_at']) ? (string) $attributes['updated_at'] : $this->updated_at;
        $this->remember_token = isset($attributes['remember_token']) ? (string) $attributes['remember_token'] : $this->remember_token;

        return $this;
    }

    public function getAuthIdentifierName(): string
    {
        return 'nip';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->nip;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }

        return strtoupper(substr($this->name ?: 'ER', 0, 2));
    }

    public function isAreaManager(): bool
    {
        return $this->role === 'Area Manager';
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->role === 'Area Manager') {
            return true;
        }

        return match ($module) {
            'dashboard' => true,
            'users' => false,
            'penjualan' => in_array($this->role, ['Store Leader', 'ERO (Sales)', 'Cashier'], true),
            'pembelian' => $this->role === 'Inventory',
            'laporan' => $this->role === 'Store Leader',
            default => false,
        };
    }
}
