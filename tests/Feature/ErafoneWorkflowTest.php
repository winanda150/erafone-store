<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductImei;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\Services\ErafoneRepository;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ErafoneWorkflowTest extends TestCase
{
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $store = [];

    protected function setUp(): void
    {
        parent::setUp();

        $now = now()->toIso8601String();
        $hash = Hash::make('erafone2026');

        $this->store = [
            'users' => [
                'ERF-USR-001' => [
                    'nip' => 'ERF-USR-001',
                    'name' => 'Raka Nugraha',
                    'email' => 'raka.nugraha@erafone.co.id',
                    'role' => 'Area Manager',
                    'branch' => 'Area Jabodetabek & Pusat',
                    'status' => 'Aktif',
                    'password_hash' => $hash,
                    'last_login' => 'Hari ini, 08:42',
                ],
                'ERF-USR-002' => [
                    'nip' => 'ERF-USR-002',
                    'name' => 'Andi Wijaya',
                    'email' => 'andi.wijaya@erafone.co.id',
                    'role' => 'Store Leader',
                    'branch' => 'Grand Indonesia (JKT)',
                    'status' => 'Aktif',
                    'password_hash' => $hash,
                    'last_login' => 'Hari ini, 09:15',
                ],
                'ERF-USR-004' => [
                    'nip' => 'ERF-USR-004',
                    'name' => 'Bambang Hartono',
                    'email' => 'bambang.h@erafone.co.id',
                    'role' => 'Cashier',
                    'branch' => 'Summarecon Serpong',
                    'status' => 'Aktif',
                    'password_hash' => $hash,
                    'last_login' => 'Kemarin, 21:10',
                ],
                'ERF-USR-005' => [
                    'nip' => 'ERF-USR-005',
                    'name' => 'Rina Marlina',
                    'email' => 'rina.marlina@erafone.co.id',
                    'role' => 'Inventory',
                    'branch' => 'Paris Van Java (BDG)',
                    'status' => 'Aktif',
                    'password_hash' => $hash,
                    'last_login' => 'Hari ini, 07:50',
                ],
                'ERF-USR-006' => [
                    'nip' => 'ERF-USR-006',
                    'name' => 'Deni Kurniawan',
                    'email' => 'deni.k@erafone.co.id',
                    'role' => 'ERO (Sales)',
                    'branch' => 'Mall Taman Anggrek',
                    'status' => 'Nonaktif',
                    'password_hash' => $hash,
                    'last_login' => '12 Des 2026',
                ],
            ],
            'products' => [
                'ERF-IP18P-256' => [
                    'sku' => 'ERF-IP18P-256',
                    'name' => 'iPhone 18 Pro 256GB',
                    'brand' => 'Apple',
                    'supplier' => 'TAM Resmi',
                    'buy_price' => 24200000,
                    'sell_price' => 27749000,
                    'stock' => 5,
                    'imei_synced' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            'product_imeis' => [
                '358491020000101' => [
                    'imei' => '358491020000101',
                    'sku' => 'ERF-IP18P-256',
                    'product_name' => 'iPhone 18 Pro 256GB',
                    'brand' => 'Apple',
                    'branch' => 'Grand Indonesia (JKT)',
                    'status' => 'tersedia',
                    'purchase_code' => 'PO-ERF-001',
                    'sale_code' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                '358491020000102' => [
                    'imei' => '358491020000102',
                    'sku' => 'ERF-IP18P-256',
                    'product_name' => 'iPhone 18 Pro 256GB',
                    'brand' => 'Apple',
                    'branch' => 'Grand Indonesia (JKT)',
                    'status' => 'terjual',
                    'purchase_code' => 'PO-ERF-001',
                    'sale_code' => 'INV-ERF-8821',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            'purchases' => [
                'PO-ERF-001' => [
                    'po_code' => 'PO-ERF-001',
                    'sku' => 'ERF-IP18P-256',
                    'name' => 'iPhone 18 Pro 256GB',
                    'brand' => 'Apple',
                    'supplier' => 'TAM Resmi',
                    'buy_price' => 24200000,
                    'qty' => 5,
                    'total' => 121000000,
                    'imei_synced' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            'sales' => [
                'INV-ERF-8821' => [
                    'code' => 'INV-ERF-8821',
                    'customer' => 'Dimas Pratama',
                    'sku' => 'ERF-IP18P-256',
                    'product' => 'iPhone 18 Pro 256GB',
                    'brand' => 'Apple',
                    'imei' => '358491020000102',
                    'cashier' => 'Area Manager Raka Nugraha • Area Jabodetabek & Pusat',
                    'user_nip' => 'ERF-USR-001',
                    'method' => 'Cicilan 0%',
                    'total' => 27749000,
                    'status' => 'Menunggu',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            'activity_logs' => [],
        ];

        $this->fakeFirestoreHttp();
    }

    /** @var array<string, array<string, mixed>> */
    private array $authUsers = [];

    private function fakeFirestoreHttp(): void
    {
        $this->authUsers = [
            'raka.nugraha@erafone.co.id' => ['localId' => 'uid-raka', 'email' => 'raka.nugraha@erafone.co.id', 'password' => 'erafone2026', 'disabled' => false],
        ];

        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            $path = parse_url($url, PHP_URL_PATH) ?? '';

            if (str_contains($url, 'identitytoolkit.googleapis.com')) {
                $body = $request->data();
                if (str_ends_with($path, ':signInWithPassword')) {
                    $email = strtolower((string) ($body['email'] ?? ''));
                    $u = $this->authUsers[$email] ?? null;
                    if (! $u || $u['disabled'] || $u['password'] !== ($body['password'] ?? '')) {
                        return Http::response(['error' => ['message' => 'INVALID_LOGIN_CREDENTIALS']], 400);
                    }
                    return Http::response(['localId' => $u['localId'], 'email' => $email, 'idToken' => 'fake-id-token'], 200);
                }
                if (str_ends_with($path, ':lookup')) {
                    $email = strtolower((string) ($body['email'][0] ?? ''));
                    $u = $this->authUsers[$email] ?? null;
                    return Http::response(['users' => $u ? [$u] : []], 200);
                }
                if (str_ends_with($path, ':update')) {
                    return Http::response(['localId' => $body['localId'] ?? 'uid-updated'], 200);
                }
                if (str_ends_with($path, ':delete')) {
                    return Http::response([], 200);
                }
                if (str_ends_with($path, '/accounts')) {
                    $email = strtolower((string) ($body['email'] ?? ''));
                    $uid = 'uid-' . md5($email);
                    $this->authUsers[$email] = ['localId' => $uid, 'email' => $email, 'password' => $body['password'] ?? 'erafone2026', 'disabled' => (bool) ($body['disabled'] ?? false)];
                    return Http::response(['localId' => $uid, 'email' => $email], 200);
                }
            }

            if (str_ends_with($path, ':beginTransaction')) {
                return Http::response(['transaction' => 'tx-test-1'], 200);
            }

            if (str_ends_with($path, ':rollback')) {
                return Http::response([], 200);
            }

            if (str_ends_with($path, ':commit')) {
                $writes = $request->data()['writes'] ?? [];
                foreach ($writes as $write) {
                    if (isset($write['update'])) {
                        [$col, $id] = $this->extractColAndId($write['update']['name']);
                        $decoded = $this->decodeFields($write['update']['fields'] ?? []);
                        if (isset($write['updateMask']['fieldPaths'])) {
                            $this->store[$col][$id] = array_merge($this->store[$col][$id] ?? [], $decoded);
                        } else {
                            $this->store[$col][$id] = $decoded;
                        }
                    } elseif (isset($write['delete'])) {
                        [$col, $id] = $this->extractColAndId($write['delete']);
                        unset($this->store[$col][$id]);
                    }
                }
                return Http::response(['writeResults' => []], 200);
            }

            if (preg_match('#/documents/([^/]+)/([^/?]+)$#', $path, $m)) {
                $col = urldecode($m[1]);
                $id = urldecode($m[2]);

                if ($request->method() === 'GET') {
                    if (! isset($this->store[$col][$id])) {
                        return Http::response(['error' => ['status' => 'NOT_FOUND']], 404);
                    }
                    return Http::response($this->makeDoc($col, $id, $this->store[$col][$id]), 200);
                }

                if ($request->method() === 'PATCH') {
                    $decoded = $this->decodeFields($request->data()['fields'] ?? []);
                    if (str_contains($url, 'updateMask.fieldPaths')) {
                        $this->store[$col][$id] = array_merge($this->store[$col][$id] ?? [], $decoded);
                    } else {
                        $this->store[$col][$id] = $decoded;
                    }
                    return Http::response($this->makeDoc($col, $id, $this->store[$col][$id]), 200);
                }

                if ($request->method() === 'DELETE') {
                    unset($this->store[$col][$id]);
                    return Http::response([], 200);
                }
            }

            if (preg_match('#/documents/([^/?]+)$#', $path, $m)) {
                $col = urldecode($m[1]);
                if ($request->method() === 'GET') {
                    $docs = [];
                    foreach ($this->store[$col] ?? [] as $id => $fields) {
                        $docs[] = $this->makeDoc($col, (string) $id, $fields);
                    }
                    return Http::response(['documents' => $docs], 200);
                }
            }

            return Http::response([], 404);
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function extractColAndId(string $docName): array
    {
        $parts = explode('/', trim($docName, '/'));
        $id = array_pop($parts);
        $col = array_pop($parts);

        return [$col, $id];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function makeDoc(string $col, string $id, array $data): array
    {
        $fields = [];
        foreach ($data as $k => $v) {
            if ($v === null) {
                $fields[$k] = ['nullValue' => null];
            } elseif (is_bool($v)) {
                $fields[$k] = ['booleanValue' => $v];
            } elseif (is_int($v)) {
                $fields[$k] = ['integerValue' => (string) $v];
            } elseif (is_float($v)) {
                $fields[$k] = ['doubleValue' => $v];
            } else {
                $fields[$k] = ['stringValue' => (string) $v];
            }
        }

        return [
            'name' => "projects/erafone-admin-test/databases/(default)/documents/{$col}/{$id}",
            'fields' => $fields,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private function decodeFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $k => $typed) {
            if (array_key_exists('nullValue', $typed)) {
                $out[$k] = null;
            } elseif (array_key_exists('booleanValue', $typed)) {
                $out[$k] = (bool) $typed['booleanValue'];
            } elseif (array_key_exists('integerValue', $typed)) {
                $out[$k] = (int) $typed['integerValue'];
            } elseif (array_key_exists('doubleValue', $typed)) {
                $out[$k] = (float) $typed['doubleValue'];
            } else {
                $out[$k] = (string) ($typed['stringValue'] ?? '');
            }
        }

        return $out;
    }

    private function user(string $nip): User
    {
        return new User($this->store['users'][$nip]);
    }

    public function test_login_and_inactive_user_blocking(): void
    {
        // Inactive user blocked
        $this->post('/login', [
            'identity' => 'deni.k@erafone.co.id',
            'password' => 'erafone2026',
        ])->assertRedirect();
        $this->assertGuest();

        // Active Area Manager logs in via NIP
        $this->post('/login', [
            'identity' => 'ERF-USR-001',
            'password' => 'erafone2026',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_firebase_authentication_sign_in_and_user_sync(): void
    {
        config()->set('firebase.web_api_key', 'test-firebase-web-api-key');

        // Wrong password rejected by Firebase Auth
        $this->post('/login', [
            'identity' => 'ERF-USR-001',
            'password' => 'wrong-pass',
        ])->assertRedirect();
        $this->assertGuest();

        // Valid login verified via Firebase Auth signInWithPassword and stores firebase_uid
        $this->post('/login', [
            'identity' => 'raka.nugraha@erafone.co.id',
            'password' => 'erafone2026',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertSame('uid-raka', $this->store['users']['ERF-USR-001']['firebase_uid'] ?? '');

        // Creating user also provisions Firebase Auth account
        $this->actingAs($this->user('ERF-USR-001'))->post('/users', [
            'nip' => 'ERF-USR-010',
            'name' => 'Sinta Dewi',
            'email' => 'sinta.dewi@erafone.co.id',
            'role' => 'Cashier',
            'branch' => 'Grand Indonesia (JKT)',
            'status' => 'Aktif',
            'password' => 'rahasia123',
        ])->assertRedirect('/users');

        $this->assertArrayHasKey('sinta.dewi@erafone.co.id', $this->authUsers);
        $this->assertNotEmpty($this->store['users']['ERF-USR-010']['firebase_uid'] ?? '');
    }

    public function test_rbac_permissions_across_erafone_roles(): void
    {
        $areaManager = $this->user('ERF-USR-001');
        $storeLeader = $this->user('ERF-USR-002');
        $cashier = $this->user('ERF-USR-004');
        $inventory = $this->user('ERF-USR-005');

        $this->actingAs($areaManager)->get('/dashboard')->assertOk();
        $this->actingAs($areaManager)->get('/users')->assertOk();
        $this->actingAs($areaManager)->get('/penjualan')->assertOk();
        $this->actingAs($areaManager)->get('/pembelian')->assertOk();
        $this->actingAs($areaManager)->get('/laporan')->assertOk();

        $this->actingAs($storeLeader)->get('/penjualan')->assertOk();
        $this->actingAs($storeLeader)->get('/laporan')->assertOk();
        $this->actingAs($storeLeader)->get('/users')->assertForbidden();
        $this->actingAs($storeLeader)->get('/pembelian')->assertForbidden();

        $this->actingAs($cashier)->get('/penjualan')->assertOk();
        $this->actingAs($cashier)->get('/pembelian')->assertForbidden();
        $this->actingAs($cashier)->get('/laporan')->assertForbidden();

        $this->actingAs($inventory)->get('/pembelian')->assertOk();
        $this->actingAs($inventory)->get('/penjualan')->assertForbidden();
    }

    public function test_purchase_and_sale_with_imei_double_selling_prevention(): void
    {
        $areaManager = $this->user('ERF-USR-001');

        // Record new purchase
        $this->actingAs($areaManager)->post('/pembelian', [
            'name' => 'Xiaomi 18 Pro 512GB',
            'sku' => 'ERF-XM18P-512',
            'brand' => 'Xiaomi',
            'supplier' => 'Xiaomi Official',
            'buy_price' => 12900000,
            'stock' => 10,
            'imei_synced' => '1',
        ])->assertRedirect('/pembelian');

        $this->assertSame(10, $this->store['products']['ERF-XM18P-512']['stock']);

        // Reject selling an already sold IMEI
        $this->actingAs($areaManager)->post('/penjualan', [
            'customer' => 'Budi',
            'imei' => '358491020000102',
            'method' => 'Tunai / QRIS',
        ])->assertRedirect('/penjualan')->assertSessionHas('error');

        // Succeed selling an available IMEI and decrement stock
        $this->actingAs($areaManager)->post('/penjualan', [
            'customer' => 'Siti',
            'imei' => '358491020000101',
            'method' => 'Tunai / QRIS',
        ])->assertRedirect('/penjualan')->assertSessionHas('success');

        $this->assertSame('terjual', $this->store['product_imeis']['358491020000101']['status']);
        $this->assertSame(4, $this->store['products']['ERF-IP18P-256']['stock']);
    }

    public function test_user_crud_and_exports_work(): void
    {
        $areaManager = $this->user('ERF-USR-001');

        $this->actingAs($areaManager)->post('/users', [
            'nip' => 'ERF-USR-009',
            'name' => 'Nadia Putri',
            'email' => 'nadia.putri@erafone.co.id',
            'role' => 'Store Leader',
            'branch' => 'Grand Indonesia (JKT)',
            'status' => 'Aktif',
            'password' => 'Rahasia#2026',
        ])->assertRedirect('/users')->assertSessionHas('success');

        $this->assertArrayHasKey('ERF-USR-009', $this->store['users']);

        $this->actingAs($areaManager)->patch('/penjualan/INV-ERF-8821/lunas')
            ->assertRedirect('/penjualan');
        $this->assertSame('Lunas', $this->store['sales']['INV-ERF-8821']['status']);

        $this->actingAs($areaManager)->get('/laporan/pdf?range=30d')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($areaManager)->get('/laporan/excel?range=30d')->assertOk();
        $this->actingAs($areaManager)->get('/users/export-excel')->assertOk();
    }

    public function test_repository_hydrates_firestore_domain_models_for_mvc(): void
    {
        /** @var ErafoneRepository $repo */
        $repo = app(ErafoneRepository::class);

        $products = $repo->listProducts();
        $purchases = $repo->listPurchases();
        $sales = $repo->listSales();
        $imeis = $repo->listImeis();

        $this->assertNotEmpty($products);
        $this->assertInstanceOf(Product::class, $products[0]);
        $this->assertTrue($products[0]->isLowStock());
        $this->assertSame('Menipis', $products[0]->stockStatus());
        $this->assertSame($products[0]->sku, $products[0]['sku']);

        $this->assertNotEmpty($purchases);
        $this->assertInstanceOf(Purchase::class, $purchases[0]);
        $this->assertSame(121000000.0, $purchases[0]->calculateTotal());

        $this->assertNotEmpty($sales);
        $this->assertInstanceOf(Sale::class, $sales[0]);
        $this->assertTrue($sales[0]->isPending());

        $this->assertNotEmpty($imeis);
        $this->assertInstanceOf(ProductImei::class, $imeis[0]);

        $repo->logActivity('Test Log', 'Verifikasi model ActivityLog', 'users', 'ERF-USR-001');
        $logs = $repo->listRecentLogs(1);
        $this->assertNotEmpty($logs);
        $this->assertInstanceOf(ActivityLog::class, $logs[0]);
    }
}
