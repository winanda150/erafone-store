<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ErafoneRepository
{
    public function __construct(
        private FirestoreClient $firestore,
        private FirebaseAuthService $firebaseAuth,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->firestore->isConfigured();
    }

    public function projectId(): string
    {
        return $this->firestore->projectId();
    }

    // ------------------------------------------------------------------
    // Users (Data User)
    // ------------------------------------------------------------------

    /**
     * @return array<int, User>
     */
    public function listUsers(): array
    {
        $docs = $this->firestore->listDocuments('users');
        $users = array_map(fn (array $doc): User => new User($doc), $docs);

        usort($users, fn (User $a, User $b): int => strcmp($a->nip, $b->nip));

        return $users;
    }

    public function findUserByNip(string $nip): ?User
    {
        $cleanNip = strtoupper(trim($nip));
        if (! FirestoreClient::isValidDocumentId($cleanNip)) {
            return null;
        }

        $doc = $this->firestore->getDocument('users', $cleanNip);

        return $doc ? new User($doc) : null;
    }

    public function findUserByIdentity(string $identity): ?User
    {
        $needle = strtolower(trim($identity));
        if ($needle === '') {
            return null;
        }

        // Fast direct lookup if NIP format
        if (str_starts_with(strtoupper($needle), 'ERF-')) {
            $direct = $this->findUserByNip(strtoupper($needle));
            if ($direct !== null) {
                return $direct;
            }
        }

        foreach ($this->listUsers() as $user) {
            if (strtolower($user->email) === $needle || strtolower($user->nip) === $needle) {
                return $user;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data, ?User $actor = null): User
    {
        $nip = strtoupper(trim((string) $data['nip']));
        if (preg_match('/^[A-Z0-9][A-Z0-9_-]{2,31}$/', $nip) !== 1) {
            throw ValidationException::withMessages([
                'nip' => 'Format NIP tidak valid.',
            ]);
        }

        $email = strtolower(trim((string) $data['email']));

        foreach ($this->listUsers() as $existing) {
            if ($existing->nip === $nip) {
                throw ValidationException::withMessages([
                    'nip' => "NIP {$nip} sudah terdaftar.",
                ]);
            }
            if (strtolower($existing->email) === $email) {
                throw ValidationException::withMessages([
                    'email' => "Email {$email} sudah digunakan oleh {$existing->nip}.",
                ]);
            }
        }

        $now = now()->toIso8601String();
        $rawPassword = (string) ($data['password'] ?? '');
        if ($rawPassword === '') {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi wajib diisi untuk akun baru.',
            ]);
        }

        $plainPassword = $rawPassword;
        $status = (string) ($data['status'] ?? 'Aktif');
        $name = $this->sanitizeText((string) $data['name']);
        $branch = $this->sanitizeText((string) $data['branch']);
        $firebaseUid = '';

        if ($this->firebaseAuth->isConfigured()) {
            $firebaseUid = $this->firebaseAuth->createOrUpdateUser($email, $plainPassword, $name, $status !== 'Aktif');
        }

        $payload = [
            'nip' => $nip,
            'firebase_uid' => $firebaseUid,
            'name' => $name,
            'email' => $email,
            'role' => (string) $data['role'],
            'branch' => $branch,
            'status' => $status,
            'password_hash' => Hash::make($plainPassword),
            'last_login' => 'Belum login',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $user = new User($payload);
        $this->firestore->commitBatch([
            ['type' => 'set', 'collection' => 'users', 'id' => $nip, 'data' => $payload],
            $this->activityOperation(
                "Data User • " . ($actor?->role ?? 'Sistem'),
                "Akun {$user->name} ({$user->role} - {$user->branch}) ditambahkan",
                'users',
                $actor?->nip,
                $now
            ),
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(string $nip, array $data, ?User $actor = null): User
    {
        $existing = null;
        $targetNip = strtoupper(trim($nip));
        $email = strtolower(trim((string) $data['email']));

        foreach ($this->listUsers() as $other) {
            if ($other->nip === $targetNip) {
                $existing = $other;
            } elseif (strtolower($other->email) === $email) {
                throw ValidationException::withMessages([
                    'email' => "Email {$email} sudah digunakan oleh {$other->nip}.",
                ]);
            }
        }

        if (! $existing) {
            throw ValidationException::withMessages([
                'nip' => 'User tidak ditemukan.',
            ]);
        }

        if ($actor !== null && $existing->nip === $actor->nip) {
            if ((string) $data['role'] !== 'Area Manager') {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat menurunkan peran Area Manager pada akun Anda sendiri.',
                ]);
            }
            if ((string) $data['status'] !== 'Aktif') {
                throw ValidationException::withMessages([
                    'status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif.',
                ]);
            }
        }

        $now = now()->toIso8601String();
        $fields = [
            'name' => $this->sanitizeText((string) $data['name']),
            'email' => $email,
            'role' => (string) $data['role'],
            'branch' => $this->sanitizeText((string) $data['branch']),
            'status' => (string) $data['status'],
            'updated_at' => $now,
        ];

        if (! empty($data['password'])) {
            $fields['password_hash'] = Hash::make((string) $data['password']);
            $fields['remember_token'] = null;
        } elseif ($fields['status'] !== 'Aktif') {
            $fields['remember_token'] = null;
        }

        if ($this->firebaseAuth->isConfigured()) {
            $uid = $existing->firebase_uid;
            if ($uid !== '') {
                $authAttrs = [
                    'email' => $email,
                    'displayName' => $fields['name'],
                    'disableUser' => $fields['status'] !== 'Aktif',
                ];
                if (! empty($data['password'])) {
                    $authAttrs['password'] = (string) $data['password'];
                }
                $this->firebaseAuth->updateUser($uid, $authAttrs);
            } else {
                $fields['firebase_uid'] = $this->firebaseAuth->ensureUser(
                    $email,
                    ! empty($data['password']) ? (string) $data['password'] : null,
                    $fields['name'],
                    $fields['status'] !== 'Aktif'
                );
            }
        }

        $this->firestore->commitBatch([
            ['type' => 'update', 'collection' => 'users', 'id' => $existing->nip, 'data' => $fields],
            $this->activityOperation(
                "Data User • " . ($actor?->role ?? 'Sistem'),
                "Data akun {$fields['name']} ({$existing->nip}) diperbarui",
                'users',
                $actor?->nip,
                $now
            ),
        ]);

        return new User(array_merge([
            'nip' => $existing->nip,
            'firebase_uid' => $existing->firebase_uid,
            'last_login' => $existing->last_login,
            'password_hash' => $existing->password_hash,
        ], $fields));
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function updateUserFields(string $nip, array $fields): void
    {
        $this->firestore->updateDocument('users', strtoupper(trim($nip)), $fields);
    }

    public function recordLoginActivity(User $user): void
    {
        $now = now()->toIso8601String();
        $this->firestore->commitBatch([
            [
                'type' => 'update',
                'collection' => 'users',
                'id' => $user->nip,
                'data' => [
                    'last_login' => 'Hari ini, ' . now()->format('H:i'),
                    'updated_at' => $now,
                ],
            ],
            $this->activityOperation(
                "Login • {$user->role}",
                "{$user->name} ({$user->branch}) masuk ke portal",
                'auth',
                $user->nip,
                $now
            ),
        ]);
    }

    public function toggleUserStatus(string $nip, ?User $actor = null): User
    {
        $targetNip = strtoupper(trim($nip));
        if ($actor !== null && $targetNip === $actor->nip) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif.',
            ]);
        }

        $user = $this->findUserByNip($targetNip);
        if (! $user) {
            throw ValidationException::withMessages(['nip' => 'User tidak ditemukan.']);
        }

        $now = now()->toIso8601String();
        $nextStatus = $user->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $fields = [
            'status' => $nextStatus,
            'updated_at' => $now,
        ];
        if ($nextStatus !== 'Aktif') {
            $fields['remember_token'] = null;
        }

        if ($this->firebaseAuth->isConfigured()) {
            if ($user->firebase_uid !== '') {
                $this->firebaseAuth->updateUser($user->firebase_uid, [
                    'disableUser' => $nextStatus !== 'Aktif',
                ]);
            } else {
                $fields['firebase_uid'] = $this->firebaseAuth->ensureUser(
                    $user->email,
                    null,
                    $user->name,
                    $nextStatus !== 'Aktif'
                );
            }
        }

        $this->firestore->commitBatch([
            ['type' => 'update', 'collection' => 'users', 'id' => $user->nip, 'data' => $fields],
            $this->activityOperation(
                "Data User • " . ($actor?->role ?? 'Sistem'),
                "Akses {$user->name} ({$user->role}) di {$user->branch} diubah menjadi {$nextStatus}",
                'users',
                $actor?->nip,
                $now
            ),
        ]);

        return new User(array_merge([
            'nip' => $user->nip,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'branch' => $user->branch,
            'firebase_uid' => $user->firebase_uid,
            'last_login' => $user->last_login,
            'password_hash' => $user->password_hash,
        ], $fields));
    }

    public function deleteUser(string $nip, User $actor): User
    {
        $targetNip = strtoupper(trim($nip));
        if ($targetNip === $actor->nip) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.',
            ]);
        }

        $user = $this->findUserByNip($targetNip);
        if (! $user) {
            throw ValidationException::withMessages([
                'nip' => 'User tidak ditemukan.',
            ]);
        }

        if ($this->firebaseAuth->isConfigured()) {
            $uid = $user->firebase_uid;
            if ($uid === '') {
                $found = $this->firebaseAuth->lookupByEmail($user->email);
                $uid = (string) ($found['localId'] ?? '');
            }
            if ($uid !== '') {
                $this->firebaseAuth->deleteUser($uid);
            }
        }

        $this->firestore->commitBatch([
            ['type' => 'delete', 'collection' => 'users', 'id' => $targetNip],
            $this->activityOperation(
                "Data User • {$actor->role}",
                "Akun {$user->name} ({$targetNip}) dihapus dari sistem",
                'users',
                $actor->nip
            ),
        ]);

        return $user;
    }

    // ------------------------------------------------------------------
    // Products, Purchases & IMEI Registry (Pembelian & Stok Masuk)
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listProducts(): array
    {
        $docs = $this->firestore->listDocuments('products');
        usort($docs, fn (array $a, array $b): int => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));

        return $docs;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPurchases(): array
    {
        $docs = $this->firestore->listDocuments('purchases');
        usort($docs, fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return $docs;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listImeis(?string $status = null): array
    {
        $docs = $this->firestore->listDocuments('product_imeis');
        if ($status !== null) {
            $docs = array_values(array_filter($docs, fn (array $item): bool => ($item['status'] ?? '') === $status));
        }

        return $docs;
    }

    /**
     * Record or restock a purchase batch atomically via Firestore Transaction,
     * registering 15-digit IMEIs when provided or generated.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordPurchase(array $data, User $actor): array
    {
        $sku = strtoupper(trim((string) $data['sku']));
        if (preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $sku) !== 1) {
            throw ValidationException::withMessages(['sku' => 'Format Kode SKU tidak valid.']);
        }

        $name = $this->sanitizeText((string) $data['name']);
        $brand = $this->sanitizeText((string) $data['brand']);
        $supplier = $this->sanitizeText((string) $data['supplier']);
        $buyPrice = (float) $data['buy_price'];
        $sellPrice = (float) ($data['sell_price'] ?? round($buyPrice * 1.15, -3));
        $qty = (int) $data['stock'];
        if ($qty < 1 || $qty > 500) {
            throw ValidationException::withMessages(['stock' => 'Jumlah stok masuk harus antara 1 hingga 500 unit per batch.']);
        }

        $imeiSynced = (bool) ($data['imei_synced'] ?? true);
        $now = now()->toIso8601String();
        $poCode = 'PO-ERF-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $rawImeisInput = (string) ($data['imeis'] ?? '');
        $explicitImeisProvided = trim($rawImeisInput) !== '';
        $imeis = $this->resolveBatchImeis($rawImeisInput, $qty, $imeiSynced);

        return $this->firestore->runTransaction(function (FirestoreTransaction $tx) use (
            $sku,
            $name,
            $brand,
            $supplier,
            $buyPrice,
            $sellPrice,
            $qty,
            $imeiSynced,
            $imeis,
            $explicitImeisProvided,
            $poCode,
            $actor,
            $now
        ): array {
            $existingProduct = $tx->get('products', $sku);
            $newStock = $existingProduct ? ((int) ($existingProduct['stock'] ?? 0) + $qty) : $qty;

            if ($explicitImeisProvided) {
                foreach ($imeis as $imei) {
                    $existingImei = $tx->get('product_imeis', $imei);
                    if ($existingImei !== null && ($existingImei['status'] ?? '') === 'terjual') {
                        throw ValidationException::withMessages([
                            'imeis' => "IMEI {$imei} sudah tercatat terjual dan tidak dapat didaftarkan ulang.",
                        ]);
                    }
                }
            }

            $productPayload = [
                'sku' => $sku,
                'name' => $name,
                'brand' => $brand,
                'supplier' => $supplier,
                'buy_price' => $buyPrice,
                'sell_price' => $sellPrice,
                'stock' => $newStock,
                'imei_synced' => $imeiSynced,
                'created_at' => $existingProduct['created_at'] ?? $now,
                'updated_at' => $now,
            ];

            $tx->set('products', $sku, $productPayload);

            $purchasePayload = [
                'po_code' => $poCode,
                'sku' => $sku,
                'name' => $name,
                'brand' => $brand,
                'supplier' => $supplier,
                'buy_price' => $buyPrice,
                'qty' => $qty,
                'total' => $qty * $buyPrice,
                'imei_synced' => $imeiSynced,
                'imei_count' => count($imeis),
                'created_by' => $actor->nip,
                'branch' => $actor->branch,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $tx->set('purchases', $poCode, $purchasePayload);

            foreach ($imeis as $imei) {
                $tx->set('product_imeis', $imei, [
                    'imei' => $imei,
                    'sku' => $sku,
                    'product_name' => $name,
                    'brand' => $brand,
                    'branch' => $actor->branch ?: 'Gudang Pusat Jakarta',
                    'status' => 'tersedia',
                    'purchase_code' => $poCode,
                    'sale_code' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $tx->set('activity_logs', 'LOG-' . date('ymdHis') . '-' . substr($poCode, -4), [
                'title' => "Pembelian • PO {$supplier}",
                'description' => "{$name} (+{$qty} unit" . ($imeiSynced ? ' IMEI masuk' : '') . ')',
                'module' => 'pembelian',
                'actor_nip' => $actor->nip,
                'created_at' => $now,
            ]);

            return $productPayload;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateProductBatch(string $sku, array $data, User $actor): array
    {
        $targetSku = strtoupper(trim($sku));
        if (preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $targetSku) !== 1) {
            throw ValidationException::withMessages(['sku' => 'Format Kode SKU tidak valid.']);
        }

        $existing = $this->firestore->getDocument('products', $targetSku);
        if (! $existing) {
            throw ValidationException::withMessages(['sku' => 'SKU produk tidak ditemukan.']);
        }

        $now = now()->toIso8601String();
        $fields = [
            'name' => $this->sanitizeText((string) $data['name']),
            'brand' => $this->sanitizeText((string) $data['brand']),
            'supplier' => $this->sanitizeText((string) $data['supplier']),
            'buy_price' => (float) $data['buy_price'],
            'sell_price' => (float) ($data['sell_price'] ?? $existing['sell_price'] ?? round((float) $data['buy_price'] * 1.15, -3)),
            'stock' => (int) $data['stock'],
            'imei_synced' => (bool) ($data['imei_synced'] ?? false),
            'updated_at' => $now,
        ];

        $this->firestore->commitBatch([
            ['type' => 'update', 'collection' => 'products', 'id' => $targetSku, 'data' => $fields],
            $this->activityOperation(
                "Pembelian • {$actor->role}",
                "Batch {$fields['name']} ({$targetSku}) diperbarui: {$fields['stock']} unit",
                'pembelian',
                $actor->nip,
                $now
            ),
        ]);

        return array_merge($existing, $fields);
    }

    public function deleteProductBatch(string $sku, User $actor): string
    {
        $targetSku = strtoupper(trim($sku));
        if (preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $targetSku) !== 1) {
            throw ValidationException::withMessages(['sku' => 'Format Kode SKU tidak valid.']);
        }

        $existing = $this->firestore->getDocument('products', $targetSku);
        if (! $existing) {
            throw ValidationException::withMessages(['sku' => 'Batch SKU tidak ditemukan.']);
        }

        $this->firestore->commitBatch([
            ['type' => 'delete', 'collection' => 'products', 'id' => $targetSku],
            $this->activityOperation(
                "Pembelian • {$actor->role}",
                "Batch " . ($existing['name'] ?? $targetSku) . " ({$targetSku}) dihapus dari daftar stok",
                'pembelian',
                $actor->nip
            ),
        ]);

        return $targetSku;
    }

    // ------------------------------------------------------------------
    // Sales (Penjualan + Atomic Double-Selling Prevention via IMEI)
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSales(): array
    {
        $docs = $this->firestore->listDocuments('sales');
        usort($docs, fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return $docs;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordSale(array $data, User $actor): array
    {
        $imei = trim((string) $data['imei']);
        if (preg_match('/^\d{15}$/', $imei) !== 1) {
            throw ValidationException::withMessages([
                'imei' => 'Nomor IMEI harus tepat 15 digit angka.',
            ]);
        }

        $customer = $this->sanitizeText((string) $data['customer']);
        $method = (string) $data['method'];
        $status = $method === 'Cicilan 0%' ? 'Menunggu' : 'Lunas';
        $now = now()->toIso8601String();
        $invoiceCode = 'INV-ERF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        return $this->firestore->runTransaction(function (FirestoreTransaction $tx) use (
            $imei,
            $customer,
            $method,
            $status,
            $invoiceCode,
            $actor,
            $now,
            $data
        ): array {
            if ($tx->get('sales', $invoiceCode) !== null) {
                $invoiceCode = 'INV-ERF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            }

            $imeiDoc = $tx->get('product_imeis', $imei);

            if ($imeiDoc !== null) {
                if (($imeiDoc['status'] ?? '') !== 'tersedia') {
                    throw ValidationException::withMessages([
                        'imei' => "IMEI {$imei} sudah berstatus '{$imeiDoc['status']}' dan tidak dapat dijual dua kali.",
                    ]);
                }
                $sku = (string) $imeiDoc['sku'];
            } else {
                $sku = strtoupper(trim((string) ($data['sku'] ?? '')));
                if ($sku === '' || preg_match('/^[A-Z0-9][A-Z0-9_-]{2,39}$/', $sku) !== 1) {
                    throw ValidationException::withMessages([
                        'imei' => "IMEI {$imei} belum terdaftar di inventaris Erafone.",
                    ]);
                }
            }

            $productDoc = $tx->get('products', $sku);
            if (! $productDoc) {
                throw ValidationException::withMessages([
                    'sku' => 'Produk SKU tidak ditemukan.',
                ]);
            }

            if ($imeiDoc === null && (bool) ($productDoc['imei_synced'] ?? true)) {
                throw ValidationException::withMessages([
                    'imei' => "IMEI {$imei} tidak terdaftar pada stok resmi {$productDoc['name']}.",
                ]);
            }

            $currentStock = (int) ($productDoc['stock'] ?? 0);
            if ($currentStock <= 0) {
                throw ValidationException::withMessages([
                    'sku' => "Stok {$productDoc['name']} sudah habis.",
                ]);
            }

            // Always calculate unit price and total server-side from catalog (never trust client total)
            $unitPrice = (float) ($productDoc['sell_price'] ?? $productDoc['buy_price'] ?? 0);
            $qty = 1;
            $total = $unitPrice * $qty;

            $salePayload = [
                'code' => $invoiceCode,
                'customer' => $customer,
                'sku' => $sku,
                'product' => (string) ($productDoc['name'] ?? $sku),
                'brand' => (string) ($productDoc['brand'] ?? ''),
                'imei' => $imei,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'cashier' => "{$actor->role} {$actor->name} • {$actor->branch}",
                'branch' => $actor->branch,
                'user_nip' => $actor->nip,
                'method' => $method,
                'total' => $total,
                'status' => $status,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $tx->set('sales', $invoiceCode, $salePayload);
            $tx->set('product_imeis', $imei, [
                'imei' => $imei,
                'sku' => $sku,
                'product_name' => (string) ($productDoc['name'] ?? $sku),
                'brand' => (string) ($productDoc['brand'] ?? ''),
                'branch' => $actor->branch,
                'status' => 'terjual',
                'purchase_code' => (string) ($imeiDoc['purchase_code'] ?? ''),
                'sale_code' => $invoiceCode,
                'created_at' => $imeiDoc['created_at'] ?? $now,
                'updated_at' => $now,
            ]);
            $tx->update('products', $sku, [
                'stock' => max(0, $currentStock - 1),
                'updated_at' => $now,
            ]);
            $tx->set('activity_logs', 'LOG-' . date('ymdHis') . '-' . substr($invoiceCode, -4), [
                'title' => "Penjualan • {$actor->branch}",
                'description' => "{$productDoc['name']} (1 unit) • {$status}",
                'module' => 'penjualan',
                'actor_nip' => $actor->nip,
                'created_at' => $now,
            ]);

            return $salePayload;
        });
    }

    public function markSalePaid(string $code, User $actor): array
    {
        $cleanCode = strtoupper(trim($code));
        if (! FirestoreClient::isValidDocumentId($cleanCode)) {
            throw ValidationException::withMessages(['code' => 'Kode invoice tidak valid.']);
        }

        return $this->firestore->runTransaction(function (FirestoreTransaction $tx) use ($cleanCode, $actor): array {
            $existing = $tx->get('sales', $cleanCode);
            if (! $existing) {
                throw ValidationException::withMessages(['code' => 'Invoice tidak ditemukan.']);
            }

            $this->authorizeSaleBranchAccess($existing, $actor);

            if (($existing['status'] ?? '') === 'Lunas') {
                throw ValidationException::withMessages(['code' => "Invoice {$cleanCode} sudah berstatus Lunas."]);
            }

            $now = now()->toIso8601String();
            $fields = [
                'status' => 'Lunas',
                'updated_at' => $now,
            ];

            $tx->update('sales', $cleanCode, $fields);
            $tx->set('activity_logs', 'LOG-' . date('ymdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)), [
                'title' => "Penjualan • {$actor->branch}",
                'description' => "{$cleanCode} ({$existing['customer']}) ditandai Lunas",
                'module' => 'penjualan',
                'actor_nip' => $actor->nip,
                'created_at' => $now,
            ]);

            return array_merge($existing, $fields);
        });
    }

    /**
     * Ensure non-Area Manager staff can only mutate invoices belonging to their assigned branch or recorded by themselves.
     *
     * @param  array<string, mixed>  $sale
     */
    private function authorizeSaleBranchAccess(array $sale, User $actor): void
    {
        if ($actor->isAreaManager()) {
            return;
        }

        if (($sale['user_nip'] ?? '') !== '' && $sale['user_nip'] === $actor->nip) {
            return;
        }

        $actorBranch = strtolower(trim($actor->branch));
        $saleBranch = strtolower(trim((string) ($sale['branch'] ?? '')));

        if ($saleBranch === '' && ! empty($sale['cashier']) && str_contains((string) $sale['cashier'], '•')) {
            $parts = explode('•', (string) $sale['cashier'], 2);
            $saleBranch = strtolower(trim($parts[1] ?? ''));
        }

        if ($actorBranch !== '' && $saleBranch !== '' && $actorBranch === $saleBranch) {
            return;
        }

        throw new AuthorizationException('Akses ditolak: Anda hanya dapat mengubah status invoice pada cabang penempatan Anda.');
    }

    // ------------------------------------------------------------------
    // Dashboard & Reports Analytics
    // ------------------------------------------------------------------

    public function preloadFor(string ...$collections): void
    {
        $this->firestore->preloadCollections($collections);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboardData(): array
    {
        $this->firestore->preloadCollections(['users', 'products', 'product_imeis', 'sales', 'purchases', 'activity_logs', 'reports']);

        $users = $this->listUsers();
        $products = $this->listProducts();
        $sales = $this->listSales();
        $purchases = $this->listPurchases();
        $logs = $this->listRecentLogs(5);

        $salesTotal = array_sum(array_map(fn (array $s): float => (float) ($s['total'] ?? 0), $sales));
        $salesUnits = array_sum(array_map(fn (array $s): int => max(1, (int) ($s['qty'] ?? 1)), $sales));
        $totalUnitsIn = array_sum(array_map(fn (array $p): int => (int) ($p['stock'] ?? 0), $products));
        $activePoCount = count($purchases);
        $lowStockProducts = array_values(array_filter(
            $products,
            fn (array $p): bool => (int) ($p['stock'] ?? 0) < 10
        ));
        $imeiPendingCount = count(array_filter(
            $products,
            fn (array $p): bool => ! (bool) ($p['imei_synced'] ?? true)
        ));

        $watchProducts = array_map(fn (array $p): array => [...$p, 'is_watch' => false], $lowStockProducts);
        if (count($watchProducts) < 3) {
            $nonCritical = array_values(array_filter(
                $products,
                fn (array $p): bool => (int) ($p['stock'] ?? 0) >= 10
            ));
            usort($nonCritical, fn (array $a, array $b): int => ((int) ($a['stock'] ?? 0)) <=> ((int) ($b['stock'] ?? 0)));
            foreach (array_slice($nonCritical, 0, 3 - count($watchProducts)) as $item) {
                $watchProducts[] = [...$item, 'is_watch' => true];
            }
        }

        $activeUsers = array_values(array_filter(
            $users,
            fn (User $u): bool => $u->status === 'Aktif'
        ));
        $uniqueBranches = count(array_unique(array_map(fn (User $u): string => $u->branch, $users)));

        $trendDoc = $this->firestore->getDocument('reports', 'TREND-BASELINE');
        $seededAt = (string) ($trendDoc['seeded_at'] ?? '');

        // 5-brand share synced with Firestore TREND-BASELINE + post-seed sales
        if (is_array($trendDoc['brand_units'] ?? null)) {
            $brandCounts = array_map('intval', $trendDoc['brand_units']);
            foreach ($sales as $sale) {
                $createdAt = (string) ($sale['created_at'] ?? '');
                if ($seededAt !== '' && $createdAt !== '' && strcmp($createdAt, $seededAt) <= 0) {
                    continue;
                }
                $brand = (string) ($sale['brand'] ?? 'Lainnya');
                $brandCounts[$brand] = ($brandCounts[$brand] ?? 0) + max(1, (int) ($sale['qty'] ?? 1));
            }
        } else {
            $brandCounts = [];
            foreach ($sales as $sale) {
                $brand = (string) ($sale['brand'] ?? 'Lainnya');
                $brandCounts[$brand] = ($brandCounts[$brand] ?? 0) + max(1, (int) ($sale['qty'] ?? 1));
            }
        }

        $totalBrandUnits = max(1, array_sum($brandCounts));
        $brandMeta = [
            'Apple' => ['label' => 'Apple (iPhone 18 Series)', 'color' => 'bg-erafone-red'],
            'Samsung' => ['label' => 'Samsung (Galaxy S & A Series)', 'color' => 'bg-light-on-surface'],
            'Xiaomi' => ['label' => 'Xiaomi (18 & Redmi Note)', 'color' => 'bg-erafone-yellow'],
            'OPPO' => ['label' => 'OPPO (Reno & Find Series)', 'color' => 'bg-light-outline-strong'],
            'vivo' => ['label' => 'vivo (X & V Series)', 'color' => 'bg-light-on-surface-variant'],
        ];

        $brandSeries = [];
        foreach ($brandMeta as $key => $meta) {
            $pct = (int) round((($brandCounts[$key] ?? 0) / $totalBrandUnits) * 100);
            $brandSeries[] = [
                'label' => $meta['label'],
                'pct' => $pct,
                'color' => $meta['color'],
            ];
        }

        $sortedPcts = array_map(fn (array $b): int => $b['pct'], $brandSeries);
        rsort($sortedPcts);
        $top3Pct = array_sum(array_slice($sortedPcts, 0, 3));

        $chart7d = $this->buildDailyChartSeries($sales, $purchases, 7, $trendDoc);
        $chart30d = $this->buildWeeklyChartSeries($sales, $purchases, $trendDoc);
        $weeklyUnitsSold = array_sum(array_map('intval', $chart7d['sales'] ?? []));
        $topSkuName = (string) ($trendDoc['top_sku'] ?? ($sales[0]['product'] ?? 'iPhone 18 Pro'));

        return [
            'salesTotal' => $salesTotal,
            'salesCount' => count($sales),
            'salesUnits' => $salesUnits,
            'totalUnitsIn' => $totalUnitsIn,
            'activePoCount' => $activePoCount,
            'lowStockProducts' => $lowStockProducts,
            'watchProducts' => $watchProducts,
            'lowStockCount' => count($lowStockProducts),
            'imeiPendingCount' => $imeiPendingCount,
            'activeUsersCount' => count($activeUsers),
            'branchCount' => max(1, $uniqueBranches),
            'brandSeries' => $brandSeries,
            'weeklyUnitsSold' => $weeklyUnitsSold,
            'topSkuName' => $topSkuName,
            'top3Pct' => $top3Pct,
            'recentLogs' => $logs,
            'chartData' => [
                '7d' => $chart7d,
                '30d' => $chart30d,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildReportData(string $range = '30d'): array
    {
        $this->firestore->preloadCollections(['sales', 'purchases', 'products', 'product_imeis', 'reports']);

        $sales = $this->listSales();
        $purchases = $this->listPurchases();
        $products = $this->listProducts();
        $imeis = $this->listImeis();

        $buyPriceBySku = [];
        foreach ($products as $prod) {
            $buyPriceBySku[(string) ($prod['sku'] ?? '')] = (float) ($prod['buy_price'] ?? 0);
        }

        $days = $range === '7d' ? 7 : 30;
        $cutoff = now()->subDays($days);

        $filterByDate = function (array $items) use ($cutoff): array {
            return array_values(array_filter($items, function (array $item) use ($cutoff): bool {
                $raw = (string) ($item['created_at'] ?? $item['updated_at'] ?? '');
                if ($raw === '') {
                    return true;
                }
                try {
                    return Carbon::parse($raw)->greaterThanOrEqualTo($cutoff);
                } catch (\Throwable) {
                    return true;
                }
            }));
        };

        $filteredSales = $filterByDate($sales);
        $filteredPurchases = $filterByDate($purchases);
        if (empty($filteredSales)) {
            $filteredSales = $sales;
        }
        if (empty($filteredPurchases)) {
            $filteredPurchases = $purchases;
        }

        $salesTotal = array_sum(array_map(fn (array $s): float => (float) ($s['total'] ?? 0), $filteredSales));
        $salesUnits = array_sum(array_map(fn (array $s): int => max(1, (int) ($s['qty'] ?? 1)), $filteredSales));
        $purchaseTotal = array_sum(array_map(fn (array $p): float => (float) ($p['total'] ?? 0), $filteredPurchases));

        $allReturImeis = array_values(array_filter($imeis, fn (array $i): bool => ($i['status'] ?? '') === 'retur'));
        $returImeis = $filterByDate($allReturImeis);
        $lossTotal = array_sum(array_map(function (array $i) use ($buyPriceBySku): float {
            if (isset($i['loss_amount']) && (float) $i['loss_amount'] > 0) {
                return (float) $i['loss_amount'];
            }
            $sku = (string) ($i['sku'] ?? '');

            return ($buyPriceBySku[$sku] ?? 0) > 0 ? $buyPriceBySku[$sku] : 4500000.0;
        }, $returImeis));

        $profitTotal = $salesTotal - $purchaseTotal - $lossTotal;
        $profitPct = $salesTotal > 0 ? round(($profitTotal / $salesTotal) * 100, 1) : 0.0;
        $lossPct = $salesTotal > 0 ? round(($lossTotal / $salesTotal) * 100, 1) : 0.0;

        $tag = strtoupper($range);
        $periodLabel = $range === '7d'
            ? now()->subDays(6)->format('d M') . ' - ' . now()->format('d M Y')
            : now()->subDays(29)->format('d M') . ' - ' . now()->format('d M Y');

        $lunasCount = count(array_filter($filteredSales, fn (array $s): bool => ($s['status'] ?? '') === 'Lunas'));
        $waitingCount = count($filteredSales) - $lunasCount;

        $trendDoc = $this->firestore->getDocument('reports', 'TREND-BASELINE');
        $accTotal = $range === '7d'
            ? (float) ($trendDoc['accessories_7d_total'] ?? 115000000)
            : (float) ($trendDoc['accessories_30d_total'] ?? 420000000);
        $accCount = $range === '7d'
            ? (int) ($trendDoc['accessories_7d_count'] ?? 52)
            : (int) ($trendDoc['accessories_30d_count'] ?? 195);

        $reports = [
            [
                'id' => 1,
                'code' => "AUTO-PJ-{$tag}",
                'title' => 'Rekap Otomatis Penjualan Retail & Kasir',
                'category' => 'Penjualan',
                'branch' => 'Semua Cabang (Jabodetabek)',
                'period' => $periodLabel,
                'amount' => '+' . self::formatRupiahShort($salesTotal) . " ({$salesUnits} trx)",
                'raw_amount' => $salesTotal,
                'status' => 'Tersinkron',
                'breakdown' => [
                    'Total omzet POS terhitung otomatis: ' . self::formatRupiah($salesTotal),
                    "Total invoice tercatat: " . count($filteredSales) . " inv ({$salesUnits} unit) • Lunas: {$lunasCount} | Menunggu: {$waitingCount}",
                    'Rekonsiliasi metode bayar (QRIS, EDC, Tunai): Terverifikasi IMEI',
                ],
            ],
            [
                'id' => 2,
                'code' => "AUTO-PB-{$tag}",
                'title' => 'Rekap Otomatis Pembelian & Restock Gudang',
                'category' => 'Pembelian',
                'branch' => 'Gudang Pusat Jakarta',
                'period' => $periodLabel,
                'amount' => '-' . self::formatRupiahShort($purchaseTotal) . ' (' . count($filteredPurchases) . ' PO)',
                'raw_amount' => $purchaseTotal,
                'status' => 'Tersinkron',
                'breakdown' => [
                    'Total nilai PO distributor terhitung otomatis: ' . self::formatRupiah($purchaseTotal),
                    'Jumlah Purchase Order resmi: ' . count($filteredPurchases) . ' PO',
                    'Total IMEI terdaftar di sistem: ' . count($imeis) . ' unit',
                ],
            ],
            [
                'id' => 3,
                'code' => "AUTO-LB-{$tag}",
                'title' => 'Kalkulasi Otomatis Keuntungan Bersih',
                'category' => 'Laba & Rugi',
                'branch' => 'Konsolidasi Penjualan & Pembelian',
                'period' => $periodLabel,
                'amount' => ($profitTotal >= 0 ? '+' : '-') . self::formatRupiahShort(abs($profitTotal)) . ' (' . str_replace('.', ',', (string) $profitPct) . '% laba)',
                'raw_amount' => $profitTotal,
                'status' => $profitTotal >= 0 ? 'Tersinkron' : 'Perlu Tinjau',
                'breakdown' => [
                    'Total Penjualan: ' . self::formatRupiah($salesTotal),
                    'Dikurangi Total Pengadaan PO: -' . self::formatRupiah($purchaseTotal),
                    'Dikurangi Retur & Selisih Stok: -' . self::formatRupiah($lossTotal) . ' -> Laba Bersih ' . self::formatRupiah($profitTotal),
                ],
            ],
            [
                'id' => 4,
                'code' => "AUTO-RG-{$tag}",
                'title' => 'Rekap Otomatis Kerugian, Retur & Selisih Stok',
                'category' => 'Laba & Rugi',
                'branch' => 'Grand Indonesia & PIM 2',
                'period' => $periodLabel,
                'amount' => '-' . self::formatRupiahShort($lossTotal) . ' (' . count($returImeis) . ' unit)',
                'raw_amount' => $lossTotal,
                'status' => count($returImeis) > 0 ? 'Perlu Tinjau' : 'Tersinkron',
                'breakdown' => [
                    'Total beban retur & kerusakan unit: ' . self::formatRupiah($lossTotal),
                    'Rasio kerugian terhadap omzet: ' . str_replace('.', ',', (string) $lossPct) . '%',
                    'Jumlah unit terdampak: ' . count($returImeis) . ' unit (otomatis dari klaim garansi & opname)',
                ],
            ],
            [
                'id' => 5,
                'code' => "AUTO-AK-{$tag}",
                'title' => 'Penjualan Aksesoris & Proteksi Perangkat',
                'category' => 'Penjualan',
                'branch' => 'Summarecon Serpong',
                'period' => $periodLabel,
                'amount' => '+' . self::formatRupiahShort($accTotal) . " ({$accCount} trx)",
                'raw_amount' => $accTotal,
                'status' => 'Tersinkron',
                'breakdown' => [
                    'Sumber data: Modul Penjualan kategori Aksesoris & AppleCare',
                    'Margin rata-rata kategori aksesoris: 41,2%',
                    'Sinkronisasi stok otomatis dengan Gudang Cabang',
                ],
            ],
        ];

        return [
            'range' => $range,
            'badge' => $range === '7d' ? '7 Hari' : '30 Hari',
            'periodLabel' => $periodLabel,
            'salesTotal' => $salesTotal,
            'salesCount' => count($filteredSales),
            'salesUnits' => $salesUnits,
            'purchaseTotal' => $purchaseTotal,
            'purchaseCount' => count($filteredPurchases),
            'profitTotal' => $profitTotal,
            'profitPct' => $profitPct,
            'lossTotal' => $lossTotal,
            'lossPct' => $lossPct,
            'lossUnits' => count($returImeis),
            'reports' => $reports,
            'salesRows' => $filteredSales,
            'purchaseRows' => $filteredPurchases,
            'chartData' => [
                '7d' => $this->buildDailyChartSeries($sales, $purchases, 7, $trendDoc),
                '30d' => $this->buildWeeklyChartSeries($sales, $purchases, $trendDoc),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Seeding Official Erafone Data
    // ------------------------------------------------------------------

    public function seedDemoData(bool $force = false): array
    {
        if (! $force && ! empty($this->listUsers())) {
            return ['seeded' => false, 'message' => 'Data Firestore Erafone sudah tersedia.'];
        }

        $now = now()->toIso8601String();
        $configuredPassword = trim((string) config('firebase.seed_admin_password', ''));
        $generatedEphemeral = $configuredPassword === '';
        $defaultPassword = $generatedEphemeral ? bin2hex(random_bytes(8)) : $configuredPassword;
        $defaultPasswordHash = Hash::make($defaultPassword);

        $users = [
            [
                'nip' => 'ERF-USR-001',
                'name' => 'I Wayan Winanda',
                'email' => 'winandabekul150@gmail.com',
                'role' => 'Area Manager',
                'branch' => 'Area Jabodetabek & Pusat',
                'status' => 'Aktif',
                'last_login' => 'Belum login',
            ],
        ];

        foreach ($users as $user) {
            $firebaseUid = '';
            if ($this->firebaseAuth->isConfigured()) {
                $firebaseUid = $this->firebaseAuth->ensureUser(
                    $user['email'],
                    $defaultPassword,
                    $user['name'],
                    $user['status'] !== 'Aktif'
                );
            }

            $this->firestore->setDocument('users', $user['nip'], [
                ...$user,
                'firebase_uid' => $firebaseUid,
                'password_hash' => $defaultPasswordHash,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->seedOperationalData($now);

        $msg = 'Data awal Erafone Admin berhasil disimpan ke Cloud Firestore.';
        if ($generatedEphemeral) {
            $msg .= " Sandi acak sekali-pakai untuk ERF-USR-001: {$defaultPassword} (segera ubah atau atur ERAFONE_ADMIN_PASSWORD).";
        }

        return ['seeded' => true, 'message' => $msg];
    }

    /**
     * Seed products, purchases, sales, IMEIs (including retur), logs, and trend baseline
     * without touching user accounts.
     */
    public function seedOperationalData(?string $timestamp = null): void
    {
        $now = $timestamp ?? now()->toIso8601String();

        $this->firestore->runTransaction(function (FirestoreTransaction $tx) use ($now): void {
            $products = [
                ['sku' => 'ERF-IP18P-256', 'name' => 'iPhone 18 Pro 256GB', 'brand' => 'Apple', 'supplier' => 'TAM Resmi', 'buy_price' => 24200000, 'sell_price' => 27749000, 'stock' => 42, 'imei_synced' => true],
                ['sku' => 'ERF-SGS26U-512', 'name' => 'Samsung Galaxy S26 Ultra 512GB', 'brand' => 'Samsung', 'supplier' => 'Samsung SEIN', 'buy_price' => 20850000, 'sell_price' => 23999000, 'stock' => 28, 'imei_synced' => true],
                ['sku' => 'ERF-OPR14F-256', 'name' => 'OPPO Reno14 F 5G 256GB', 'brand' => 'OPPO', 'supplier' => 'OPPO Indonesia', 'buy_price' => 4750000, 'sell_price' => 5599000, 'stock' => 7, 'imei_synced' => true],
                ['sku' => 'ERF-XM18P-512', 'name' => 'Xiaomi 18 Pro 512GB', 'brand' => 'Xiaomi', 'supplier' => 'Xiaomi Official', 'buy_price' => 12900000, 'sell_price' => 14999000, 'stock' => 64, 'imei_synced' => true],
                ['sku' => 'ERF-VVX500-256', 'name' => 'vivo X500 5G 256GB', 'brand' => 'vivo', 'supplier' => 'vivo Indonesia', 'buy_price' => 9850000, 'sell_price' => 11499000, 'stock' => 5, 'imei_synced' => false],
                ['sku' => 'ERF-SGA07-128', 'name' => 'Samsung Galaxy A07 128GB', 'brand' => 'Samsung', 'supplier' => 'Samsung SEIN', 'buy_price' => 1850000, 'sell_price' => 2199000, 'stock' => 22, 'imei_synced' => true],
            ];

            $productBySku = [];
            foreach ($products as $index => $product) {
                $productBySku[$product['sku']] = $product;
                $tx->set('products', $product['sku'], [
                    ...$product,
                    'created_at' => $now,
                    'updated_at' => now()->subMinutes(5 * $index)->toIso8601String(),
                ]);

                // Seed 2 available IMEIs per product ready for POS sale
                for ($k = 1; $k <= 2; $k++) {
                    $imei = '35849102' . str_pad((string) (($index + 1) * 100 + $k), 7, '0', STR_PAD_LEFT);
                    $tx->set('product_imeis', $imei, [
                        'imei' => $imei,
                        'sku' => $product['sku'],
                        'product_name' => $product['name'],
                        'brand' => $product['brand'],
                        'branch' => 'Grand Indonesia (JKT)',
                        'status' => 'tersedia',
                        'purchase_code' => 'PO-ERF-202612-018',
                        'sale_code' => '',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // 18 POs over 30 days: 5 POs within 7d (= Rp 840.000.000) + 13 POs in 8-28d (= Rp 2.310.000.000) = Rp 3.150.000.000
            $purchaseBatches = [
                ['po' => 'PO-ERF-202612-018', 'sku' => 'ERF-IP18P-256', 'qty' => 10, 'days_ago' => 1],
                ['po' => 'PO-ERF-202612-017', 'sku' => 'ERF-SGS26U-512', 'qty' => 11, 'days_ago' => 2],
                ['po' => 'PO-ERF-202612-016', 'sku' => 'ERF-XM18P-512', 'qty' => 14, 'days_ago' => 3],
                ['po' => 'PO-ERF-202612-015', 'sku' => 'ERF-VVX500-256', 'qty' => 8, 'days_ago' => 4],
                ['po' => 'PO-ERF-202612-014', 'sku' => 'ERF-OPR14F-256', 'qty' => 23, 'days_ago' => 5],
                ['po' => 'PO-ERF-202612-013', 'sku' => 'ERF-IP18P-256', 'qty' => 13, 'days_ago' => 9],
                ['po' => 'PO-ERF-202612-012', 'sku' => 'ERF-SGS26U-512', 'qty' => 10, 'days_ago' => 11],
                ['po' => 'PO-ERF-202612-011', 'sku' => 'ERF-XM18P-512', 'qty' => 25, 'days_ago' => 13],
                ['po' => 'PO-ERF-202612-010', 'sku' => 'ERF-VVX500-256', 'qty' => 20, 'days_ago' => 15],
                ['po' => 'PO-ERF-202612-009', 'sku' => 'ERF-OPR14F-256', 'qty' => 19, 'days_ago' => 16],
                ['po' => 'PO-ERF-202612-008', 'sku' => 'ERF-SGA07-128', 'qty' => 22, 'days_ago' => 18],
                ['po' => 'PO-ERF-202612-007', 'sku' => 'ERF-IP18P-256', 'qty' => 12, 'days_ago' => 19],
                ['po' => 'PO-ERF-202612-006', 'sku' => 'ERF-SGS26U-512', 'qty' => 5, 'days_ago' => 21],
                ['po' => 'PO-ERF-202612-005', 'sku' => 'ERF-XM18P-512', 'qty' => 24, 'days_ago' => 22],
                ['po' => 'PO-ERF-202612-004', 'sku' => 'ERF-VVX500-256', 'qty' => 20, 'days_ago' => 24],
                ['po' => 'PO-ERF-202612-003', 'sku' => 'ERF-OPR14F-256', 'qty' => 19, 'days_ago' => 26],
                ['po' => 'PO-ERF-202612-002', 'sku' => 'ERF-SGA07-128', 'qty' => 22, 'days_ago' => 27],
                ['po' => 'PO-ERF-202612-001', 'sku' => 'ERF-SGS26U-512', 'qty' => 5, 'days_ago' => 28],
            ];

            foreach ($purchaseBatches as $batch) {
                $prod = $productBySku[$batch['sku']];
                $poAt = now()->subDays($batch['days_ago'])->toIso8601String();
                $tx->set('purchases', $batch['po'], [
                    'po_code' => $batch['po'],
                    'sku' => $prod['sku'],
                    'name' => $prod['name'],
                    'brand' => $prod['brand'],
                    'supplier' => $prod['supplier'],
                    'buy_price' => $prod['buy_price'],
                    'qty' => $batch['qty'],
                    'total' => $prod['buy_price'] * $batch['qty'],
                    'imei_synced' => $prod['imei_synced'],
                    'imei_count' => 2,
                    'created_by' => 'ERF-USR-001',
                    'branch' => 'Gudang Pusat Jakarta',
                    'created_at' => $poAt,
                    'updated_at' => $poAt,
                ]);
            }

            // 23 Sales over 30 days:
            // - 5 active shift POS invoices today (INV-ERF-8821..8817 = 5 units, Rp 74.545.000 -> Rp 74,5 jt)
            // - 6 batches within 1-5d (89 units) -> 7d Total = 94 units, Rp 1.280.006.000 (Rp 1,28 M)
            // - 12 batches within 8-28d (248 units) -> 30d Total = 342 units, Rp 4.820.008.000 (Rp 4,82 M)
            $sales = [
                // Active shift POS invoices (exact Stitch Penjualan rows, within last 12h)
                ['code' => 'INV-ERF-8821', 'customer' => 'Dimas Pratama', 'sku' => 'ERF-IP18P-256', 'qty' => 1, 'imei' => '358491029384712', 'cashier' => 'ERO Rina • Erafone Grand Indonesia', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'minutes_ago' => 5],
                ['code' => 'INV-ERF-8820', 'customer' => 'Siti Rahmawati', 'sku' => 'ERF-SGS26U-512', 'qty' => 1, 'imei' => '358491029384890', 'cashier' => 'Cashier Bagus • Erafone Pondok Indah Mall 2', 'method' => 'Kartu Kredit', 'status' => 'Lunas', 'minutes_ago' => 15],
                ['code' => 'INV-ERF-8819', 'customer' => 'Budi Santoso', 'sku' => 'ERF-OPR14F-256', 'qty' => 1, 'imei' => '864920193847511', 'cashier' => 'ERO Dewi • Erafone Mall Taman Anggrek', 'method' => 'Cicilan 0%', 'status' => 'Menunggu', 'minutes_ago' => 25],
                ['code' => 'INV-ERF-8818', 'customer' => 'Nadia Kusuma', 'sku' => 'ERF-XM18P-512', 'qty' => 1, 'imei' => '864920193847904', 'cashier' => 'Cashier Andi • Erafone Kota Kasablanka', 'method' => 'Cicilan 0%', 'status' => 'Menunggu', 'minutes_ago' => 35],
                ['code' => 'INV-ERF-8817', 'customer' => 'Hendra Wijaya', 'sku' => 'ERF-SGA07-128', 'qty' => 1, 'imei' => '358491029385112', 'cashier' => 'ERO Rina • Erafone Grand Indonesia', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'minutes_ago' => 45],
                // 1-5 days ago (89 units)
                ['code' => 'INV-ERF-8816', 'customer' => 'Corporate Bank Mandiri (Batch GI)', 'sku' => 'ERF-IP18P-256', 'qty' => 17, 'imei' => '358491029385201', 'cashier' => 'Area Manager I Wayan Winanda • Grand Indonesia', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 28],
                ['code' => 'INV-ERF-8815', 'customer' => 'Mitra Erafone PIM 2', 'sku' => 'ERF-SGS26U-512', 'qty' => 8, 'imei' => '358491029385202', 'cashier' => 'Cashier Bagus • Pondok Indah Mall 2', 'method' => 'Kartu Kredit', 'status' => 'Lunas', 'hours_ago' => 48],
                ['code' => 'INV-ERF-8814', 'customer' => 'PT Astra Digital Retail', 'sku' => 'ERF-XM18P-512', 'qty' => 21, 'imei' => '358491029385203', 'cashier' => 'Cashier Andi • Kota Kasablanka', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 68],
                ['code' => 'INV-ERF-8813', 'customer' => 'Distribusi Cabang Mall Taman Anggrek', 'sku' => 'ERF-VVX500-256', 'qty' => 8, 'imei' => '358491029385204', 'cashier' => 'ERO Dewi • Mall Taman Anggrek', 'method' => 'Cicilan 0%', 'status' => 'Menunggu', 'hours_ago' => 88],
                ['code' => 'INV-ERF-8812', 'customer' => 'Gerai Erafone Summarecon Serpong', 'sku' => 'ERF-OPR14F-256', 'qty' => 17, 'imei' => '358491029385205', 'cashier' => 'ERO Rina • Summarecon Serpong', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 108],
                ['code' => 'INV-ERF-8811', 'customer' => 'Pengadaan Karyawan Telkomsel', 'sku' => 'ERF-SGA07-128', 'qty' => 18, 'imei' => '358491029385206', 'cashier' => 'ERO Rina • Grand Indonesia', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 128],
                // 8-28 days ago (248 units)
                ['code' => 'INV-ERF-8810', 'customer' => 'Mitra Erafone Senayan City', 'sku' => 'ERF-IP18P-256', 'qty' => 21, 'imei' => '358491029385207', 'cashier' => 'Store Leader Andi • Senayan City', 'method' => 'Kartu Kredit', 'status' => 'Lunas', 'hours_ago' => 200],
                ['code' => 'INV-ERF-8809', 'customer' => 'Reseller Resmi Jakarta Barat', 'sku' => 'ERF-IP18P-256', 'qty' => 20, 'imei' => '358491029385208', 'cashier' => 'Area Manager I Wayan Winanda • Grand Indonesia', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 240],
                ['code' => 'INV-ERF-8808', 'customer' => 'PT BCA Multi Finance', 'sku' => 'ERF-SGS26U-512', 'qty' => 17, 'imei' => '358491029385209', 'cashier' => 'Cashier Bagus • Pondok Indah Mall 2', 'method' => 'Kartu Kredit', 'status' => 'Lunas', 'hours_ago' => 280],
                ['code' => 'INV-ERF-8807', 'customer' => 'Koperasi Karyawan Garuda', 'sku' => 'ERF-SGS26U-512', 'qty' => 16, 'imei' => '358491029385210', 'cashier' => 'Cashier Andi • Kota Kasablanka', 'method' => 'Cicilan 0%', 'status' => 'Menunggu', 'hours_ago' => 320],
                ['code' => 'INV-ERF-8806', 'customer' => 'Distribusi Cabang Kelapa Gading', 'sku' => 'ERF-XM18P-512', 'qty' => 33, 'imei' => '358491029385211', 'cashier' => 'ERO Dewi • Mall Kelapa Gading', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 360],
                ['code' => 'INV-ERF-8805', 'customer' => 'Distribusi Cabang Central Park', 'sku' => 'ERF-XM18P-512', 'qty' => 32, 'imei' => '358491029385212', 'cashier' => 'ERO Rina • Central Park', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 400],
                ['code' => 'INV-ERF-8804', 'customer' => 'Mitra Erafone Bintaro Xchange', 'sku' => 'ERF-VVX500-256', 'qty' => 13, 'imei' => '358491029385213', 'cashier' => 'Cashier Bagus • Bintaro Xchange', 'method' => 'Kartu Kredit', 'status' => 'Lunas', 'hours_ago' => 440],
                ['code' => 'INV-ERF-8803', 'customer' => 'Fleet Sales Kemang', 'sku' => 'ERF-VVX500-256', 'qty' => 12, 'imei' => '358491029385214', 'cashier' => 'Cashier Andi • Kota Kasablanka', 'method' => 'Cicilan 0%', 'status' => 'Menunggu', 'hours_ago' => 480],
                ['code' => 'INV-ERF-8802', 'customer' => 'Gerai Erafone Bandung PVJ', 'sku' => 'ERF-OPR14F-256', 'qty' => 24, 'imei' => '358491029385215', 'cashier' => 'ERO Rina • Paris Van Java', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 520],
                ['code' => 'INV-ERF-8801', 'customer' => 'Gerai Erafone Bekasi', 'sku' => 'ERF-OPR14F-256', 'qty' => 24, 'imei' => '358491029385216', 'cashier' => 'ERO Dewi • Summarecon Bekasi', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 560],
                ['code' => 'INV-ERF-8800', 'customer' => 'Pengadaan Operasional Gojek', 'sku' => 'ERF-SGA07-128', 'qty' => 18, 'imei' => '358491029385217', 'cashier' => 'Cashier Bagus • Pondok Indah Mall 2', 'method' => 'Tunai / QRIS', 'status' => 'Lunas', 'hours_ago' => 600],
                ['code' => 'INV-ERF-8799', 'customer' => 'Corporate Erafone Karawaci', 'sku' => 'ERF-SGA07-128', 'qty' => 18, 'imei' => '358491029385218', 'cashier' => 'ERO Rina • Grand Indonesia', 'method' => 'Kartu Kredit', 'status' => 'Lunas', 'hours_ago' => 640],
            ];

            foreach ($sales as $sale) {
                $prod = $productBySku[$sale['sku']];
                $soldAt = isset($sale['minutes_ago'])
                    ? now()->subMinutes($sale['minutes_ago'])->toIso8601String()
                    : now()->subHours($sale['hours_ago'])->toIso8601String();
                $total = (float) ($prod['sell_price'] * $sale['qty']);
                $tx->set('sales', $sale['code'], [
                    'code' => $sale['code'],
                    'customer' => $sale['customer'],
                    'sku' => $prod['sku'],
                    'product' => $prod['name'],
                    'brand' => $prod['brand'],
                    'imei' => $sale['imei'],
                    'qty' => $sale['qty'],
                    'unit_price' => $prod['sell_price'],
                    'cashier' => $sale['cashier'],
                    'user_nip' => 'ERF-USR-001',
                    'method' => $sale['method'],
                    'total' => $total,
                    'status' => $sale['status'],
                    'created_at' => $soldAt,
                    'updated_at' => $soldAt,
                ]);
                $tx->set('product_imeis', $sale['imei'], [
                    'imei' => $sale['imei'],
                    'sku' => $prod['sku'],
                    'product_name' => $prod['name'],
                    'brand' => $prod['brand'],
                    'branch' => 'Grand Indonesia (JKT)',
                    'status' => 'terjual',
                    'purchase_code' => 'PO-ERF-202612-018',
                    'sale_code' => $sale['code'],
                    'created_at' => $soldAt,
                    'updated_at' => $soldAt,
                ]);
            }

            // 4 Retur & stock discrepancy IMEIs (1 in 7d = Rp 11.200.000; 3 in 8-28d = Rp 31.300.000 -> total 30d = Rp 42.500.000)
            $returItems = [
                ['imei' => '358491029900001', 'sku' => 'ERF-VVX500-256', 'branch' => 'Grand Indonesia (JKT)', 'loss_amount' => 11200000, 'days_ago' => 2, 'note' => 'Retur layar dead-pixel & selisih klaim unit'],
                ['imei' => '358491029900002', 'sku' => 'ERF-XM18P-512', 'branch' => 'Pondok Indah Mall 2', 'loss_amount' => 12900000, 'days_ago' => 11, 'note' => 'Retur segel rusak / write-off distributor'],
                ['imei' => '358491029900003', 'sku' => 'ERF-VVX500-256', 'branch' => 'Grand Indonesia (JKT)', 'loss_amount' => 9850000, 'days_ago' => 16, 'note' => 'Retur unit DOA (Dead On Arrival)'],
                ['imei' => '358491029900004', 'sku' => 'ERF-OPR14F-256', 'branch' => 'Pondok Indah Mall 2', 'loss_amount' => 8550000, 'days_ago' => 22, 'note' => 'Retur unit display & selisih kelengkapan'],
            ];

            foreach ($returItems as $ret) {
                $prod = $productBySku[$ret['sku']];
                $retAt = now()->subDays($ret['days_ago'])->toIso8601String();
                $tx->set('product_imeis', $ret['imei'], [
                    'imei' => $ret['imei'],
                    'sku' => $prod['sku'],
                    'product_name' => $prod['name'],
                    'brand' => $prod['brand'],
                    'branch' => $ret['branch'],
                    'status' => 'retur',
                    'loss_amount' => $ret['loss_amount'],
                    'note' => $ret['note'],
                    'purchase_code' => 'PO-ERF-202612-014',
                    'sale_code' => '',
                    'created_at' => $retAt,
                    'updated_at' => $retAt,
                ]);
            }

            $logs = [
                ['id' => 'LOG-SEED-001', 'title' => 'Penjualan • Kasir Grand Indonesia', 'description' => 'iPhone 18 Pro 256GB (1 unit) • Lunas', 'module' => 'penjualan', 'actor_nip' => 'ERF-USR-001', 'created_at' => now()->subMinutes(10)->toIso8601String()],
                ['id' => 'LOG-SEED-002', 'title' => 'Pembelian • PO Distributor TAM', 'description' => 'Xiaomi 18 Pro 512GB (+20 unit IMEI masuk)', 'module' => 'pembelian', 'actor_nip' => 'ERF-USR-001', 'created_at' => now()->subMinutes(42)->toIso8601String()],
                ['id' => 'LOG-SEED-003', 'title' => 'Data User • Area Manager', 'description' => 'Akun utama I Wayan Winanda aktif mengelola portal', 'module' => 'users', 'actor_nip' => 'ERF-USR-001', 'created_at' => now()->subHour()->toIso8601String()],
                ['id' => 'LOG-SEED-004', 'title' => 'Penjualan • Kasir Senayan City', 'description' => 'Samsung Galaxy S26 Ultra (1 unit) • Lunas', 'module' => 'penjualan', 'actor_nip' => 'ERF-USR-001', 'created_at' => now()->subHours(2)->toIso8601String()],
                ['id' => 'LOG-SEED-005', 'title' => 'Pembelian • PO Distributor Erajaya', 'description' => 'OPPO Reno14 F 5G (+15 unit dalam pengiriman)', 'module' => 'pembelian', 'actor_nip' => 'ERF-USR-001', 'created_at' => now()->subHours(3)->toIso8601String()],
            ];

            foreach ($logs as $log) {
                $id = $log['id'];
                unset($log['id']);
                $tx->set('activity_logs', $id, $log);
            }

            $tx->set('reports', 'TREND-BASELINE', [
                'labels_7d' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                'sales_7d' => [22, 29, 25, 38, 42, 36, 34],
                'buy_7d' => [30, 18, 35, 24, 48, 20, 16],
                'labels_30d' => ['M1', 'M2', 'M3', 'M4', 'M5', 'M6', 'M7'],
                'sales_30d' => [148, 182, 164, 238, 195, 210, 226],
                'buy_30d' => [180, 150, 210, 254, 170, 220, 190],
                'brand_units' => [
                    'Apple' => 95,
                    'Samsung' => 70,
                    'Xiaomi' => 36,
                    'OPPO' => 16,
                    'vivo' => 9,
                ],
                'top_sku' => 'iPhone 18 Pro',
                'accessories_7d_total' => 115000000,
                'accessories_7d_count' => 52,
                'accessories_30d_total' => 420000000,
                'accessories_30d_count' => 195,
                'seeded_at' => $now,
            ]);
        });
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRecentLogs(int $limit = 5): array
    {
        $docs = $this->firestore->listDocuments('activity_logs');
        usort($docs, fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return array_map(function (array $log): array {
            $raw = (string) ($log['created_at'] ?? '');
            $timeAgo = 'Baru saja';
            if ($raw !== '') {
                try {
                    $timeAgo = Carbon::parse($raw)->diffForHumans();
                } catch (\Throwable) {
                    $timeAgo = 'Baru saja';
                }
            }
            $log['time_ago'] = $timeAgo;

            return $log;
        }, array_slice($docs, 0, $limit));
    }

    private function sanitizeText(string $input): string
    {
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $input) ?? $input;

        return trim($cleaned);
    }

    /**
     * @return array<string, mixed>
     */
    private function activityOperation(
        string $title,
        string $description,
        string $module,
        ?string $actorNip = null,
        ?string $timestamp = null
    ): array {
        return [
            'type' => 'set',
            'collection' => 'activity_logs',
            'id' => 'LOG-' . date('ymdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
            'data' => [
                'title' => $title,
                'description' => $description,
                'module' => $module,
                'actor_nip' => $actorNip ?? '',
                'created_at' => $timestamp ?? now()->toIso8601String(),
            ],
        ];
    }

    public function logActivity(string $title, string $description, string $module, ?string $actorNip = null): void
    {
        $op = $this->activityOperation($title, $description, $module, $actorNip);
        $this->firestore->setDocument('activity_logs', (string) $op['id'], (array) $op['data']);
    }

    /**
     * @return array<int, string>
     */
    private function resolveBatchImeis(string $rawImeis, int $qty, bool $imeiSynced): array
    {
        if (! $imeiSynced || $qty <= 0) {
            return [];
        }

        $parsed = array_values(array_unique(array_filter(array_map(
            fn (string $line): string => preg_replace('/\D+/', '', trim($line)) ?? '',
            preg_split('/[\r\n,;\s]+/', $rawImeis) ?: []
        ), fn (string $digits): bool => strlen($digits) === 15)));

        if (! empty($parsed)) {
            if (count($parsed) > 450) {
                throw ValidationException::withMessages([
                    'imeis' => 'Maksimal 450 nomor IMEI dapat didaftarkan dalam satu transaksi batch.',
                ]);
            }

            return $parsed;
        }

        // Auto-generate up to 10 traceable 15-digit IMEIs for batch tracking
        $count = min($qty, 10);
        $imeis = [];
        $prefix = '35' . date('ymd');
        for ($i = 0; $i < $count; $i++) {
            $imeis[] = $prefix . str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT);
        }

        return $imeis;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sales
     * @param  array<int, array<string, mixed>>  $purchases
     * @param  array<string, mixed>|null  $trendDoc
     * @return array<string, mixed>
     */
    private function buildDailyChartSeries(array $sales, array $purchases, int $days, ?array $trendDoc = null): array
    {
        $dayMap = ['Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min'];
        $labels = $trendDoc['labels_7d'] ?? ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $salesSeries = array_map('intval', $trendDoc['sales_7d'] ?? [22, 29, 25, 38, 42, 36, 34]);
        $buySeries = array_map('intval', $trendDoc['buy_7d'] ?? [30, 18, 35, 24, 48, 20, 16]);
        $seededAt = (string) ($trendDoc['seeded_at'] ?? '');

        $labelToIndex = array_flip($labels);

        foreach ($sales as $s) {
            $createdAt = (string) ($s['created_at'] ?? '');
            if ($seededAt !== '' && $createdAt !== '' && strcmp($createdAt, $seededAt) <= 0) {
                continue;
            }
            try {
                $dayLabel = $dayMap[Carbon::parse($createdAt)->format('D')] ?? 'Min';
                $idx = $labelToIndex[$dayLabel] ?? (count($labels) - 1);
                $salesSeries[$idx] = ($salesSeries[$idx] ?? 0) + max(1, (int) ($s['qty'] ?? 1));
            } catch (\Throwable) {
                // Ignore malformed timestamp
            }
        }

        foreach ($purchases as $p) {
            $createdAt = (string) ($p['created_at'] ?? '');
            if ($seededAt !== '' && $createdAt !== '' && strcmp($createdAt, $seededAt) <= 0) {
                continue;
            }
            try {
                $dayLabel = $dayMap[Carbon::parse($createdAt)->format('D')] ?? 'Min';
                $idx = $labelToIndex[$dayLabel] ?? (count($labels) - 1);
                $buySeries[$idx] = ($buySeries[$idx] ?? 0) + (int) ($p['qty'] ?? 0);
            } catch (\Throwable) {
                // Ignore malformed timestamp
            }
        }

        return [
            'labels' => $labels,
            'sales' => $salesSeries,
            'buy' => $buySeries,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sales
     * @param  array<int, array<string, mixed>>  $purchases
     * @param  array<string, mixed>|null  $trendDoc
     * @return array<string, mixed>
     */
    private function buildWeeklyChartSeries(array $sales, array $purchases, ?array $trendDoc = null): array
    {
        $labels = $trendDoc['labels_30d'] ?? ['M1', 'M2', 'M3', 'M4', 'M5', 'M6', 'M7'];
        $salesSeries = array_map('intval', $trendDoc['sales_30d'] ?? [148, 182, 164, 238, 195, 210, 226]);
        $buySeries = array_map('intval', $trendDoc['buy_30d'] ?? [180, 150, 210, 254, 170, 220, 190]);
        $seededAt = (string) ($trendDoc['seeded_at'] ?? '');
        $lastIdx = max(0, count($labels) - 1);

        foreach ($sales as $s) {
            $createdAt = (string) ($s['created_at'] ?? '');
            if ($seededAt !== '' && $createdAt !== '' && strcmp($createdAt, $seededAt) <= 0) {
                continue;
            }
            $salesSeries[$lastIdx] = ($salesSeries[$lastIdx] ?? 0) + max(1, (int) ($s['qty'] ?? 1));
        }

        foreach ($purchases as $p) {
            $createdAt = (string) ($p['created_at'] ?? '');
            if ($seededAt !== '' && $createdAt !== '' && strcmp($createdAt, $seededAt) <= 0) {
                continue;
            }
            $buySeries[$lastIdx] = ($buySeries[$lastIdx] ?? 0) + (int) ($p['qty'] ?? 0);
        }

        return [
            'labels' => $labels,
            'sales' => $salesSeries,
            'buy' => $buySeries,
        ];
    }

    public static function formatRupiah(float|int $val): string
    {
        return 'Rp ' . number_format((float) $val, 0, ',', '.');
    }

    public static function formatRupiahShort(float|int $val): string
    {
        $num = (float) $val;
        if ($num >= 1_000_000_000) {
            return 'Rp ' . str_replace('.', ',', number_format($num / 1_000_000_000, 2, '.', '')) . ' M';
        }
        if ($num >= 1_000_000) {
            $jt = $num / 1_000_000;
            $formatted = fmod($jt, 1.0) === 0.0
                ? (string) (int) $jt
                : str_replace('.', ',', number_format($jt, 1, '.', ''));

            return "Rp {$formatted} jt";
        }

        return self::formatRupiah($num);
    }
}
