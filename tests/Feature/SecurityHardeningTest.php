<?php

namespace Tests\Feature;

use App\Auth\FirestoreUserProvider;
use App\Models\User;
use App\Services\ExcelExportService;
use App\Services\FirestoreClient;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $store = [];

    private bool $simulateFirestoreFailure = false;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('firebase.web_api_key', '');

        $now = now()->toIso8601String();
        $hash = Hash::make('Rahasia#2026');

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
                    'remember_token' => 'valid-remember-token-001',
                ],
                'ERF-USR-002' => [
                    'nip' => 'ERF-USR-002',
                    'name' => 'Andi Wijaya',
                    'email' => 'andi.wijaya@erafone.co.id',
                    'role' => 'Store Leader',
                    'branch' => 'Grand Indonesia (JKT)',
                    'status' => 'Aktif',
                    'password_hash' => $hash,
                    'remember_token' => 'valid-remember-token-002',
                ],
                'ERF-USR-004' => [
                    'nip' => 'ERF-USR-004',
                    'name' => 'Bambang Hartono',
                    'email' => 'bambang.h@erafone.co.id',
                    'role' => 'Cashier',
                    'branch' => 'Summarecon Serpong',
                    'status' => 'Aktif',
                    'password_hash' => $hash,
                ],
                'ERF-USR-006' => [
                    'nip' => 'ERF-USR-006',
                    'name' => 'Deni Kurniawan',
                    'email' => 'deni.k@erafone.co.id',
                    'role' => 'ERO (Sales)',
                    'branch' => 'Mall Taman Anggrek',
                    'status' => 'Nonaktif',
                    'password_hash' => $hash,
                    'remember_token' => 'stale-remember-token',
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
            ],
            'purchases' => [],
            'sales' => [
                'INV-ERF-8821' => [
                    'code' => 'INV-ERF-8821',
                    'customer' => 'Dimas Pratama',
                    'sku' => 'ERF-IP18P-256',
                    'product' => 'iPhone 18 Pro 256GB',
                    'brand' => 'Apple',
                    'imei' => '358491020000999',
                    'cashier' => 'Store Leader Andi Wijaya • Grand Indonesia (JKT)',
                    'branch' => 'Grand Indonesia (JKT)',
                    'user_nip' => 'ERF-USR-002',
                    'method' => 'Cicilan 0%',
                    'total' => 27749000,
                    'status' => 'Menunggu',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            'reports' => [],
            'activity_logs' => [],
        ];

        $this->fakeFirestoreHttp();
    }

    private function fakeFirestoreHttp(): void
    {
        Http::fake(function (HttpRequest $request) {
            if ($this->simulateFirestoreFailure) {
                return Http::response([
                    'error' => [
                        'status' => 'PERMISSION_DENIED',
                        'message' => 'service-account-secret-detail',
                    ],
                ], 500);
            }

            $url = $request->url();
            $path = parse_url($url, PHP_URL_PATH) ?? '';

            if (str_ends_with($path, ':beginTransaction')) {
                return Http::response(['transaction' => 'tx-sec-1'], 200);
            }

            if (str_ends_with($path, ':rollback')) {
                return Http::response([], 200);
            }

            if (str_ends_with($path, ':commit')) {
                $writes = $request->data()['writes'] ?? [];
                foreach ($writes as $write) {
                    if (isset($write['update'])) {
                        $parts = explode('/', trim($write['update']['name'], '/'));
                        $id = array_pop($parts);
                        $col = array_pop($parts);
                        $decoded = $this->decodeFields($write['update']['fields'] ?? []);
                        if (isset($write['updateMask']['fieldPaths'])) {
                            $this->store[$col][$id] = array_merge($this->store[$col][$id] ?? [], $decoded);
                        } else {
                            $this->store[$col][$id] = $decoded;
                        }
                    } elseif (isset($write['delete'])) {
                        $parts = explode('/', trim($write['delete'], '/'));
                        $id = array_pop($parts);
                        $col = array_pop($parts);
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

    public function test_security_headers_and_nonce_csp_are_enforced(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_login_prevents_status_enumeration_leaks_and_throttles_brute_force(): void
    {
        // Inactive user with wrong password does NOT reveal 'Nonaktif' status
        $res = $this->followingRedirects()->from('/login')->post('/login', [
            'identity' => 'deni.k@erafone.co.id',
            'password' => 'wrong-password',
        ]);
        $res->assertOk();
        $this->assertGuest();
        $res->assertDontSee('Nonaktif');
        $res->assertSee('Email korporat, NIP, atau kata sandi tidak sesuai.');

        // Brute-force lockout triggers after 5 failed attempts for the same identity + IP
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'identity' => 'ERF-USR-001',
                'password' => 'wrong-pass-' . $i,
            ]);
        }

        // 6th attempt even with valid password is blocked by lockout
        $locked = $this->followingRedirects()->from('/login')->post('/login', [
            'identity' => 'ERF-USR-001',
            'password' => 'Rahasia#2026',
        ]);
        $locked->assertOk();
        $this->assertGuest();
        $locked->assertSee('Terlalu banyak percobaan masuk gagal.');
    }

    public function test_login_does_not_expose_internal_firestore_error_payloads(): void
    {
        $this->simulateFirestoreFailure = true;

        $res = $this->followingRedirects()->from('/login')->post('/login', [
            'identity' => 'ERF-USR-001',
            'password' => 'Rahasia#2026',
        ]);

        $res->assertOk();
        $res->assertDontSee('service-account-secret-detail');
        $res->assertDontSee('PERMISSION_DENIED');
        $res->assertSee('Layanan autentikasi sedang mengalami gangguan sementara.');
    }

    public function test_pos_sale_blocks_price_tampering_unregistered_imei_and_path_traversal(): void
    {
        $cashier = $this->user('ERF-USR-004');

        // 15-char path traversal string in IMEI is rejected at validation
        $this->actingAs($cashier)->from('/penjualan')->post('/penjualan', [
            'customer' => 'Attacker',
            'imei' => '../../users/001',
            'sku' => 'ERF-IP18P-256',
            'method' => 'Tunai / QRIS',
        ])->assertRedirect('/penjualan')->assertSessionHasErrors('imei');
        $this->assertArrayNotHasKey('001', $this->store['users']);

        // Unregistered 15-digit IMEI for an imei_synced product is rejected
        $this->actingAs($cashier)->post('/penjualan', [
            'customer' => 'Attacker',
            'imei' => '999999999999999',
            'sku' => 'ERF-IP18P-256',
            'method' => 'Tunai / QRIS',
        ])->assertRedirect('/penjualan')->assertSessionHas('error');

        // Tampered 'total' = 1 is ignored; server enforces authoritative catalog sell_price (27,749,000)
        $this->actingAs($cashier)->post('/penjualan', [
            'customer' => 'Pelanggan Resmi',
            'imei' => '358491020000101',
            'method' => 'Tunai / QRIS',
            'total' => 1,
        ])->assertRedirect('/penjualan')->assertSessionHas('success');

        $recordedSales = array_values(array_filter(
            $this->store['sales'],
            fn (array $s): bool => ($s['imei'] ?? '') === '358491020000101'
        ));
        $this->assertCount(1, $recordedSales);
        $this->assertEquals(27749000.0, (float) $recordedSales[0]['total']);
    }

    public function test_branch_level_authorization_prevents_cross_branch_invoice_idor(): void
    {
        $otherBranchCashier = $this->user('ERF-USR-004'); // Summarecon Serpong
        $sameBranchLeader = $this->user('ERF-USR-002');   // Grand Indonesia (JKT)

        // Cashier from Summarecon Serpong cannot mark Grand Indonesia invoice Lunas
        $this->actingAs($otherBranchCashier)
            ->patch('/penjualan/INV-ERF-8821/lunas')
            ->assertForbidden();
        $this->assertSame('Menunggu', $this->store['sales']['INV-ERF-8821']['status']);

        // Store Leader from Grand Indonesia CAN mark their branch's invoice Lunas
        $this->actingAs($sameBranchLeader)
            ->patch('/penjualan/INV-ERF-8821/lunas')
            ->assertRedirect('/penjualan');
        $this->assertSame('Lunas', $this->store['sales']['INV-ERF-8821']['status']);
    }

    public function test_area_manager_cannot_self_demote_or_self_deactivate_and_deactivation_revokes_remember_token(): void
    {
        $areaManager = $this->user('ERF-USR-001');

        // Self-toggle blocked
        $this->actingAs($areaManager)
            ->patch('/users/ERF-USR-001/toggle')
            ->assertRedirect('/users')
            ->assertSessionHas('error');
        $this->assertSame('Aktif', $this->store['users']['ERF-USR-001']['status']);

        // Self-demote blocked
        $this->actingAs($areaManager)
            ->put('/users/ERF-USR-001', [
                'name' => 'Raka Nugraha',
                'email' => 'raka.nugraha@erafone.co.id',
                'role' => 'Cashier',
                'branch' => 'Area Jabodetabek & Pusat',
                'status' => 'Aktif',
            ])
            ->assertRedirect('/users')
            ->assertSessionHasErrors('role');
        $this->assertSame('Area Manager', $this->store['users']['ERF-USR-001']['role']);

        // Deactivating another user clears their remember_token & blocks retrieveByToken
        $this->actingAs($areaManager)
            ->patch('/users/ERF-USR-002/toggle')
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertSame('Nonaktif', $this->store['users']['ERF-USR-002']['status']);
        $this->assertNull($this->store['users']['ERF-USR-002']['remember_token']);

        /** @var FirestoreUserProvider $provider */
        $provider = app('auth')->createUserProvider('users');
        $this->assertNull($provider->retrieveByToken('ERF-USR-006', 'stale-remember-token'));

        // Active session belonging to a deactivated user is terminated by TrackUserActivity
        $deactivated = $this->user('ERF-USR-006');
        $this->actingAs($deactivated)
            ->get('/dashboard')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_firestore_document_id_validation_and_export_protections(): void
    {
        $client = app(FirestoreClient::class);

        $this->assertFalse(FirestoreClient::isValidDocumentId('../users/ERF-USR-001'));
        $this->assertFalse(FirestoreClient::isValidDocumentId('..'));
        $this->assertFalse(FirestoreClient::isValidDocumentId('__reserved__'));
        $this->assertTrue(FirestoreClient::isValidDocumentId('ERF-USR-001'));

        $this->expectException(InvalidArgumentException::class);
        $client->documentPath('users', '../products/ERF-IP18P-256');
    }

    public function test_single_report_pdf_returns_404_for_unknown_code_and_excel_sanitizes_formulas(): void
    {
        $areaManager = $this->user('ERF-USR-001');

        $this->actingAs($areaManager)
            ->get('/laporan/pdf/AUTO-UNKNOWN-30D')
            ->assertNotFound();

        $this->assertSame("'=CMD|' /C calc'!A0", ExcelExportService::sanitizeCell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+SUM(A1:A2)", ExcelExportService::sanitizeCell('+SUM(A1:A2)'));
        $this->assertSame("'@IMPORTXML(A1,B1)", ExcelExportService::sanitizeCell('@IMPORTXML(A1,B1)'));
        $this->assertSame('+Rp 1,28 M (94 trx)', ExcelExportService::sanitizeCell('+Rp 1,28 M (94 trx)'));
        $this->assertSame('-', ExcelExportService::sanitizeCell('-'));
    }
}
