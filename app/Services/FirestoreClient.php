<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Pure PHP Cloud Firestore REST API v1 client.
 *
 * Works seamlessly on Windows PHP 8.5 and Vercel serverless PHP without
 * requiring ext-grpc or ext-sodium.
 */
class FirestoreClient
{
    private string $projectId;
    private string $database;
    private ?string $emulatorHost;
    private ?array $serviceAccount = null;

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $collectionMemo = [];

    /** @var array<string, array<string, mixed>|null> */
    private array $docMemo = [];

    private const CACHE_TTL_SECONDS = 300;

    public function __construct()
    {
        $this->projectId = (string) config('firebase.project_id', 'erafone-admin-id');
        $this->database = (string) config('firebase.database', '(default)');
        $emulator = config('firebase.emulator_host');
        $this->emulatorHost = $emulator ? rtrim((string) $emulator, '/') : null;
    }

    public function isConfigured(): bool
    {
        if ($this->emulatorHost !== null && $this->emulatorHost !== '') {
            return true;
        }

        return $this->loadServiceAccount() !== null;
    }

    public function projectId(): string
    {
        return $this->projectId;
    }

    public function baseUrl(): string
    {
        $dbPath = "projects/{$this->projectId}/databases/{$this->database}";

        if ($this->emulatorHost) {
            $scheme = str_starts_with($this->emulatorHost, 'http') ? '' : 'http://';
            return "{$scheme}{$this->emulatorHost}/v1/{$dbPath}";
        }

        return "https://firestore.googleapis.com/v1/{$dbPath}";
    }

    public static function isValidCollection(string $collection): bool
    {
        return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,63}$/', $collection) === 1;
    }

    public static function isValidDocumentId(string $id): bool
    {
        if ($id === '' || $id === '.' || $id === '..' || strlen($id) > 128) {
            return false;
        }

        if (preg_match('/^__.*__$/', $id) === 1) {
            return false;
        }

        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._@-]{0,127}$/', $id) === 1;
    }

    private function assertValidCollection(string $collection): void
    {
        if (! self::isValidCollection($collection)) {
            throw new \InvalidArgumentException('Nama koleksi Firestore tidak valid.');
        }
    }

    private function assertValidDocumentId(string $id): void
    {
        if (! self::isValidDocumentId($id)) {
            throw new \InvalidArgumentException('ID dokumen Firestore tidak valid.');
        }
    }

    public function documentPath(string $collection, string $id): string
    {
        $this->assertValidCollection($collection);
        $this->assertValidDocumentId($id);

        return "projects/{$this->projectId}/databases/{$this->database}/documents/{$collection}/{$id}";
    }

    /**
     * Preload multiple collections in parallel when not already cached.
     *
     * @param  array<int, string>  $collections
     */
    public function preloadCollections(array $collections, int $pageSize = 200): void
    {
        $missing = [];
        foreach ($collections as $collection) {
            $this->assertValidCollection($collection);
            if (isset($this->collectionMemo[$collection])) {
                continue;
            }
            $cached = Cache::get($this->collectionCacheKey($collection));
            if (is_array($cached)) {
                $this->collectionMemo[$collection] = $cached;
                continue;
            }
            $missing[] = $collection;
        }

        if (count($missing) < 2) {
            foreach ($missing as $col) {
                $this->listDocuments($col, $pageSize);
            }
            return;
        }

        $token = $this->accessToken();
        $options = $this->httpOptions();
        $baseUrl = $this->baseUrl();

        $responses = Http::pool(function (Pool $pool) use ($missing, $token, $options, $baseUrl, $pageSize) {
            $calls = [];
            foreach ($missing as $col) {
                $calls[$col] = $pool->as($col)
                    ->withToken($token)
                    ->withOptions($options)
                    ->acceptJson()
                    ->connectTimeout(8)
                    ->timeout(15)
                    ->get("{$baseUrl}/documents/{$col}", ['pageSize' => $pageSize]);
            }
            return $calls;
        });

        foreach ($missing as $col) {
            $response = $responses[$col] ?? null;
            if (! $response || $response instanceof \Throwable || $response->failed()) {
                continue;
            }

            $json = $response->json();
            if (! empty($json['nextPageToken'])) {
                // Fall back to paginated fetch for large collections (>200 docs)
                $this->listDocuments($col, $pageSize);
                continue;
            }

            $items = [];
            foreach ($json['documents'] ?? [] as $doc) {
                $items[] = $this->decodeDocument($doc);
            }

            $this->collectionMemo[$col] = $items;
            Cache::put($this->collectionCacheKey($col), $items, self::CACHE_TTL_SECONDS);
        }
    }

    /**
     * List all documents in a collection (cached with write-through invalidation).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listDocuments(string $collection, int $pageSize = 200): array
    {
        $this->assertValidCollection($collection);

        if (isset($this->collectionMemo[$collection])) {
            return $this->collectionMemo[$collection];
        }

        $cacheKey = $this->collectionCacheKey($collection);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $this->collectionMemo[$collection] = $cached;
            return $cached;
        }

        $items = [];
        $pageToken = null;

        do {
            $query = ['pageSize' => $pageSize];
            if ($pageToken !== null) {
                $query['pageToken'] = $pageToken;
            }

            $response = $this->http()->get($this->baseUrl() . "/documents/{$collection}", $query);

            if ($response->status() === 404) {
                $this->collectionMemo[$collection] = [];
                Cache::put($cacheKey, [], self::CACHE_TTL_SECONDS);
                return [];
            }

            if ($response->failed()) {
                $this->throwApiError("Gagal membaca koleksi {$collection}", $response->status(), $response->body());
            }

            $json = $response->json();
            foreach ($json['documents'] ?? [] as $doc) {
                $items[] = $this->decodeDocument($doc);
            }

            $pageToken = $json['nextPageToken'] ?? null;
        } while ($pageToken !== null && $pageToken !== '');

        $this->collectionMemo[$collection] = $items;
        Cache::put($cacheKey, $items, self::CACHE_TTL_SECONDS);

        return $items;
    }

    /**
     * Get a single document by ID, or null if not found (cached).
     *
     * @return array<string, mixed>|null
     */
    public function getDocument(string $collection, string $id): ?array
    {
        $this->assertValidCollection($collection);
        if (! self::isValidDocumentId($id)) {
            return null;
        }

        $docKey = "{$collection}/{$id}";
        if (array_key_exists($docKey, $this->docMemo)) {
            return $this->docMemo[$docKey];
        }

        // Reuse already-loaded collection cache (memory or Laravel Cache) to avoid extra network calls
        if (! isset($this->collectionMemo[$collection])) {
            $cachedCollection = Cache::get($this->collectionCacheKey($collection));
            if (is_array($cachedCollection)) {
                $this->collectionMemo[$collection] = $cachedCollection;
            }
        }

        if (isset($this->collectionMemo[$collection])) {
            foreach ($this->collectionMemo[$collection] as $item) {
                if (($item['id'] ?? '') === $id) {
                    return $this->docMemo[$docKey] = $item;
                }
            }
        }

        $cacheKey = $this->documentCacheKey($collection, $id);
        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            $this->docMemo[$docKey] = $cached;
            return $cached;
        }

        $response = $this->http()->get($this->baseUrl() . "/documents/{$collection}/" . rawurlencode($id));

        if ($response->status() === 404) {
            $this->docMemo[$docKey] = null;
            return null;
        }

        if ($response->failed()) {
            $this->throwApiError("Gagal membaca dokumen {$collection}/{$id}", $response->status(), $response->body());
        }

        $decoded = $this->decodeDocument($response->json());
        $this->docMemo[$docKey] = $decoded;
        Cache::put($cacheKey, $decoded, self::CACHE_TTL_SECONDS);

        return $decoded;
    }

    /**
     * Create or overwrite a document at a specific ID.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function setDocument(string $collection, string $id, array $data): array
    {
        $this->assertValidCollection($collection);
        $this->assertValidDocumentId($id);

        $url = $this->baseUrl() . "/documents/{$collection}/" . rawurlencode($id);
        $response = $this->http()->patch($url, [
            'fields' => $this->encodeFields($data),
        ]);

        if ($response->failed()) {
            $this->throwApiError("Gagal menyimpan dokumen {$collection}/{$id}", $response->status(), $response->body());
        }

        $decoded = $this->decodeDocument($response->json());
        $this->upsertCacheDocument($collection, $id, $decoded);

        return $decoded;
    }

    /**
     * Create a document with an auto-generated or explicit ID.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createDocument(string $collection, array $data, ?string $id = null): array
    {
        $this->assertValidCollection($collection);

        $url = $this->baseUrl() . "/documents/{$collection}";
        if ($id !== null && $id !== '') {
            $this->assertValidDocumentId($id);
            $url .= '?documentId=' . rawurlencode($id);
        }

        $response = $this->http()->post($url, [
            'fields' => $this->encodeFields($data),
        ]);

        if ($response->failed()) {
            $this->throwApiError("Gagal membuat dokumen di {$collection}", $response->status(), $response->body());
        }

        $decoded = $this->decodeDocument($response->json());
        $docId = (string) ($decoded['id'] ?? $id ?? '');
        if ($docId !== '') {
            $this->upsertCacheDocument($collection, $docId, $decoded);
        } else {
            $this->invalidateCache($collection);
        }

        return $decoded;
    }

    /**
     * Partially update specific fields of a document.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function updateDocument(string $collection, string $id, array $fields): array
    {
        $this->assertValidCollection($collection);
        $this->assertValidDocumentId($id);

        $maskParams = collect(array_keys($fields))
            ->map(fn (string $field): string => 'updateMask.fieldPaths=' . rawurlencode($field))
            ->implode('&');

        $url = $this->baseUrl() . "/documents/{$collection}/" . rawurlencode($id) . '?' . $maskParams;

        $response = $this->http()->patch($url, [
            'fields' => $this->encodeFields($fields),
        ]);

        if ($response->failed()) {
            $this->throwApiError("Gagal memperbarui dokumen {$collection}/{$id}", $response->status(), $response->body());
        }

        $decoded = $this->decodeDocument($response->json());
        $this->upsertCacheDocument($collection, $id, $decoded);

        return $decoded;
    }

    public function deleteDocument(string $collection, string $id): void
    {
        $this->assertValidCollection($collection);
        $this->assertValidDocumentId($id);

        $url = $this->baseUrl() . "/documents/{$collection}/" . rawurlencode($id);
        $response = $this->http()->delete($url);

        $this->removeCacheDocument($collection, $id);

        if ($response->status() === 404) {
            return;
        }

        if ($response->failed()) {
            $this->throwApiError("Gagal menghapus dokumen {$collection}/{$id}", $response->status(), $response->body());
        }
    }

    /**
     * Atomically commit multiple writes/deletes in a single HTTP request (no beginTransaction needed).
     *
     * @param  array<int, array<string, mixed>>  $operations
     */
    public function commitBatch(array $operations): void
    {
        if (empty($operations)) {
            return;
        }

        $writes = [];
        foreach ($operations as $op) {
            $col = (string) $op['collection'];
            $id = (string) $op['id'];
            $type = (string) $op['type'];
            $docName = $this->documentPath($col, $id);

            if ($type === 'delete') {
                $writes[] = ['delete' => $docName];
            } elseif ($type === 'update') {
                $fields = (array) $op['data'];
                $writes[] = [
                    'update' => [
                        'name' => $docName,
                        'fields' => $this->encodeFields($fields),
                    ],
                    'updateMask' => [
                        'fieldPaths' => array_keys($fields),
                    ],
                ];
            } else {
                $writes[] = [
                    'update' => [
                        'name' => $docName,
                        'fields' => $this->encodeFields((array) $op['data']),
                    ],
                ];
            }
        }

        $commit = $this->http()->post($this->baseUrl() . '/documents:commit', [
            'writes' => $writes,
        ]);

        if ($commit->failed()) {
            $this->throwApiError('Gagal menyimpan batch ke Firestore', $commit->status(), $commit->body());
        }

        $this->applyCacheOperations($operations);
    }

    /**
     * Execute an atomic Firestore transaction.
     *
     * @template T
     * @param  callable(FirestoreTransaction): T  $callback
     * @return T
     */
    public function runTransaction(callable $callback): mixed
    {
        $begin = $this->http()->post($this->baseUrl() . '/documents:beginTransaction', [
            'options' => [
                'readWrite' => new \stdClass(),
            ],
        ]);

        if ($begin->failed()) {
            $this->throwApiError('Gagal memulai transaksi Firestore', $begin->status(), $begin->body());
        }

        $transactionId = (string) ($begin->json()['transaction'] ?? '');
        $tx = new FirestoreTransaction($this, $transactionId);

        try {
            $result = $callback($tx);
            $writes = $tx->pendingWrites();

            $commit = $this->http()->post($this->baseUrl() . '/documents:commit', [
                'transaction' => $transactionId,
                'writes' => $writes,
            ]);

            if ($commit->failed()) {
                $this->throwApiError('Gagal commit transaksi Firestore', $commit->status(), $commit->body());
            }

            $this->applyCacheOperations($tx->pendingOperations());

            return $result;
        } catch (\Throwable $e) {
            if ($transactionId !== '') {
                $this->http()->post($this->baseUrl() . '/documents:rollback', [
                    'transaction' => $transactionId,
                ]);
            }

            throw $e;
        }
    }

    /**
     * Read a document bound to an active transaction.
     *
     * @return array<string, mixed>|null
     */
    public function getDocumentInTransaction(string $collection, string $id, string $transactionId): ?array
    {
        $this->assertValidCollection($collection);
        $this->assertValidDocumentId($id);

        $response = $this->http()->get(
            $this->baseUrl() . "/documents/{$collection}/" . rawurlencode($id),
            ['transaction' => $transactionId]
        );

        if ($response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            $this->throwApiError("Gagal membaca dokumen transaksi {$collection}/{$id}", $response->status(), $response->body());
        }

        return $this->decodeDocument($response->json());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function encodeFields(array $data): array
    {
        $encoded = [];
        foreach ($data as $key => $value) {
            $encoded[(string) $key] = $this->encodeValue($value);
        }

        return $encoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function encodeValue(mixed $value): array
    {
        if ($value === null) {
            return ['nullValue' => null];
        }
        if (is_bool($value)) {
            return ['booleanValue' => $value];
        }
        if (is_int($value)) {
            return ['integerValue' => (string) $value];
        }
        if (is_float($value)) {
            return ['doubleValue' => $value];
        }
        if (is_array($value)) {
            if (array_is_list($value)) {
                return [
                    'arrayValue' => [
                        'values' => array_map(fn (mixed $item): array => $this->encodeValue($item), $value),
                    ],
                ];
            }

            return [
                'mapValue' => [
                    'fields' => $this->encodeFields($value),
                ],
            ];
        }

        return ['stringValue' => (string) $value];
    }

    /**
     * @param  array<string, mixed>  $doc
     * @return array<string, mixed>
     */
    public function decodeDocument(array $doc): array
    {
        $name = (string) ($doc['name'] ?? '');
        $id = $name !== '' ? basename($name) : '';

        $result = ['id' => $id];
        foreach ($doc['fields'] ?? [] as $key => $typedValue) {
            $result[(string) $key] = $this->decodeValue($typedValue);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $typedValue
     */
    private function decodeValue(array $typedValue): mixed
    {
        if (array_key_exists('nullValue', $typedValue)) {
            return null;
        }
        if (array_key_exists('booleanValue', $typedValue)) {
            return (bool) $typedValue['booleanValue'];
        }
        if (array_key_exists('integerValue', $typedValue)) {
            return (int) $typedValue['integerValue'];
        }
        if (array_key_exists('doubleValue', $typedValue)) {
            return (float) $typedValue['doubleValue'];
        }
        if (array_key_exists('timestampValue', $typedValue)) {
            return (string) $typedValue['timestampValue'];
        }
        if (array_key_exists('stringValue', $typedValue)) {
            return (string) $typedValue['stringValue'];
        }
        if (array_key_exists('arrayValue', $typedValue)) {
            $values = $typedValue['arrayValue']['values'] ?? [];
            return array_map(fn (array $v): mixed => $this->decodeValue($v), $values);
        }
        if (array_key_exists('mapValue', $typedValue)) {
            $fields = $typedValue['mapValue']['fields'] ?? [];
            $out = [];
            foreach ($fields as $k => $v) {
                $out[(string) $k] = $this->decodeValue($v);
            }
            return $out;
        }

        return null;
    }

    public function resilientHttp(?string $token = null): PendingRequest
    {
        $request = Http::withOptions($this->httpOptions())
            ->acceptJson()
            ->connectTimeout(8)
            ->timeout(15)
            ->retry(
                3,
                250,
                static fn (\Exception $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()),
                false
            );

        return $token !== null && $token !== '' ? $request->withToken($token) : $request;
    }

    /**
     * @return array<string, mixed>
     */
    public function httpOptions(): array
    {
        return [
            'verify' => $this->resolveCaVerify(),
            'version' => '1.1',
        ];
    }

    private function http(): PendingRequest
    {
        return $this->resilientHttp($this->accessToken());
    }

    public function resolveCaVerify(): string|bool
    {
        $configured = config('firebase.ca_bundle');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        if ((string) ini_get('curl.cainfo') !== '' || (string) ini_get('openssl.cafile') !== '') {
            return true;
        }

        foreach ([
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
            'C:/php/extras/ssl/cacert.pem',
            '/etc/ssl/certs/ca-certificates.crt',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return true;
    }

    public function accessToken(): string
    {
        if ($this->emulatorHost) {
            return 'owner';
        }

        $sa = $this->loadServiceAccount();
        if ($sa === null) {
            throw new RuntimeException(
                'Kredensial Firebase Service Account (FIREBASE_CREDENTIALS) belum dikonfigurasi.'
            );
        }

        $cacheKey = 'firebase_oauth_token_v2_' . md5($sa['client_email'] ?? $this->projectId);

        return Cache::remember($cacheKey, 3000, function () use ($sa): string {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $sa['client_email'],
                'scope' => 'https://www.googleapis.com/auth/datastore https://www.googleapis.com/auth/identitytoolkit',
                'aud' => $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ], JSON_THROW_ON_ERROR));

            $signingInput = "{$header}.{$claims}";
            $signature = '';
            $ok = openssl_sign($signingInput, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256);

            if (! $ok) {
                throw new RuntimeException('Gagal menandatangani JWT Service Account Firebase.');
            }

            $jwt = "{$signingInput}." . $this->base64UrlEncode($signature);

            $response = $this->resilientHttp()
                ->asForm()
                ->post(
                $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]
            );

            if ($response->failed() || ! $response->json('access_token')) {
                $errCode = (string) ($response->json('error') ?? 'oauth_error');
                throw new RuntimeException("Gagal memperoleh OAuth access token Firebase (HTTP {$response->status()}: {$errCode}).");
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadServiceAccount(): ?array
    {
        if ($this->serviceAccount !== null) {
            return $this->serviceAccount;
        }

        $raw = config('firebase.credentials');
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);
        $jsonString = null;

        if (str_starts_with($raw, '{')) {
            $jsonString = $raw;
        } else {
            $resolvedPath = str_starts_with($raw, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $raw)
                ? $raw
                : base_path($raw);

            if (is_file($resolvedPath)) {
                $jsonString = (string) file_get_contents($resolvedPath);
            } else {
                $decoded = base64_decode($raw, true);
                if ($decoded !== false && str_starts_with(trim($decoded), '{')) {
                    $jsonString = $decoded;
                }
            }
        }

        if ($jsonString === null) {
            return null;
        }

        $parsed = json_decode($jsonString, true);
        if (! is_array($parsed) || empty($parsed['client_email']) || empty($parsed['private_key'])) {
            return null;
        }

        $this->serviceAccount = $parsed;
        if (! empty($parsed['project_id']) && ! env('FIREBASE_PROJECT_ID')) {
            $this->projectId = (string) $parsed['project_id'];
        }

        return $this->serviceAccount;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function collectionCacheKey(string $collection): string
    {
        return "firestore_col_{$this->projectId}_{$collection}";
    }

    private function documentCacheKey(string $collection, string $id): string
    {
        return "firestore_doc_{$this->projectId}_{$collection}_" . md5($id);
    }

    /**
     * @param  array<int, array<string, mixed>>  $operations
     */
    private function applyCacheOperations(array $operations): void
    {
        foreach ($operations as $op) {
            $col = (string) $op['collection'];
            $id = (string) $op['id'];
            $type = (string) $op['type'];

            if ($type === 'delete') {
                $this->removeCacheDocument($col, $id);
            } elseif ($type === 'update') {
                $this->mergeCacheDocument($col, $id, (array) $op['data']);
            } else {
                $doc = array_merge(['id' => $id], (array) $op['data']);
                $this->upsertCacheDocument($col, $id, $doc);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    private function upsertCacheDocument(string $collection, string $id, array $doc): void
    {
        $doc['id'] = $doc['id'] ?? $id;
        $this->docMemo["{$collection}/{$id}"] = $doc;
        Cache::put($this->documentCacheKey($collection, $id), $doc, self::CACHE_TTL_SECONDS);

        $colKey = $this->collectionCacheKey($collection);
        if (! isset($this->collectionMemo[$collection])) {
            $cached = Cache::get($colKey);
            if (is_array($cached)) {
                $this->collectionMemo[$collection] = $cached;
            }
        }

        if (isset($this->collectionMemo[$collection])) {
            $replaced = false;
            foreach ($this->collectionMemo[$collection] as $idx => $item) {
                if (($item['id'] ?? '') === $id) {
                    $this->collectionMemo[$collection][$idx] = $doc;
                    $replaced = true;
                    break;
                }
            }
            if (! $replaced) {
                $this->collectionMemo[$collection][] = $doc;
            }
            Cache::put($colKey, $this->collectionMemo[$collection], self::CACHE_TTL_SECONDS);
        }
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function mergeCacheDocument(string $collection, string $id, array $fields): void
    {
        $docKey = "{$collection}/{$id}";
        $existing = $this->docMemo[$docKey] ?? null;

        if ($existing === null) {
            $colKey = $this->collectionCacheKey($collection);
            $col = $this->collectionMemo[$collection] ?? Cache::get($colKey);
            if (is_array($col)) {
                $this->collectionMemo[$collection] = $col;
                foreach ($col as $item) {
                    if (($item['id'] ?? '') === $id) {
                        $existing = $item;
                        break;
                    }
                }
            }
        }

        if ($existing === null) {
            $existing = Cache::get($this->documentCacheKey($collection, $id));
        }

        if (is_array($existing)) {
            $this->upsertCacheDocument($collection, $id, array_merge($existing, $fields));
        } else {
            $this->invalidateCache($collection, $id);
        }
    }

    private function removeCacheDocument(string $collection, string $id): void
    {
        unset($this->docMemo["{$collection}/{$id}"]);
        Cache::forget($this->documentCacheKey($collection, $id));

        $colKey = $this->collectionCacheKey($collection);
        if (! isset($this->collectionMemo[$collection])) {
            $cached = Cache::get($colKey);
            if (is_array($cached)) {
                $this->collectionMemo[$collection] = $cached;
            }
        }

        if (isset($this->collectionMemo[$collection])) {
            $this->collectionMemo[$collection] = array_values(array_filter(
                $this->collectionMemo[$collection],
                fn (array $item): bool => ($item['id'] ?? '') !== $id
            ));
            Cache::put($colKey, $this->collectionMemo[$collection], self::CACHE_TTL_SECONDS);
        }
    }

    private function invalidateCache(string $collection, ?string $id = null): void
    {
        unset($this->collectionMemo[$collection]);
        Cache::forget($this->collectionCacheKey($collection));

        if ($id !== null && $id !== '') {
            unset($this->docMemo["{$collection}/{$id}"]);
            Cache::forget($this->documentCacheKey($collection, $id));
        }
    }

    private function throwApiError(string $context, int $status, string $body): never
    {
        $decoded = json_decode($body, true);
        $reason = is_array($decoded)
            ? (string) ($decoded['error']['status'] ?? $decoded['error']['message'] ?? 'upstream_error')
            : 'upstream_error';
        $safeReason = substr(preg_replace('/[\r\n\t]+/', ' ', $reason) ?? 'upstream_error', 0, 180);

        throw new RuntimeException("{$context} (HTTP {$status}: {$safeReason})");
    }
}
