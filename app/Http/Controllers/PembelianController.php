<?php

namespace App\Http\Controllers;

use App\Services\ErafoneRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembelianController extends Controller
{
    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function index(): View
    {
        $this->repository->preloadFor('products', 'purchases');
        $products = $this->repository->listProducts();
        $purchases = $this->repository->listPurchases();

        $totalValue = array_sum(array_map(
            fn (array $p): float => (float) ($p['buy_price'] ?? 0) * (int) ($p['stock'] ?? 0),
            $products
        ));
        $totalStock = array_sum(array_map(fn (array $p): int => (int) ($p['stock'] ?? 0), $products));
        $lowStockCount = count(array_filter(
            $products,
            fn (array $p): bool => (int) ($p['stock'] ?? 0) > 0 && (int) ($p['stock'] ?? 0) < 10
        ));
        $imeiSyncedCount = count(array_filter($products, fn (array $p): bool => (bool) ($p['imei_synced'] ?? false)));
        $purchase30dValue = array_sum(array_map(fn (array $po): float => (float) ($po['total'] ?? 0), $purchases));

        return view('purchases.index', [
            'products' => $products,
            'totalValue' => $totalValue,
            'totalSku' => count($products),
            'totalStock' => $totalStock,
            'lowStockCount' => $lowStockCount,
            'imeiSyncedCount' => $imeiSyncedCount,
            'purchase30dValue' => $purchase30dValue,
            'poCount' => count($purchases),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{2,39}$/'],
            'brand' => ['required', Rule::in(['Apple', 'Samsung', 'OPPO', 'Xiaomi', 'vivo'])],
            'supplier' => ['required', 'string', 'max:150'],
            'buy_price' => ['required', 'numeric', 'min:100000', 'max:500000000'],
            'sell_price' => ['nullable', 'numeric', 'min:100000', 'max:500000000'],
            'stock' => ['required', 'integer', 'min:1', 'max:500'],
            'imeis' => ['nullable', 'string', 'max:10000'],
            'imei_synced' => ['nullable'],
        ]);

        $data['imei_synced'] = $request->boolean('imei_synced');

        try {
            $product = $this->repository->recordPurchase($data, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('pembelian.index')
                ->with('error', collect($e->errors())->flatten()->first())
                ->withInput();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('pembelian.index')
                ->with('error', 'Gagal mencatat pembelian stok. Silakan coba beberapa saat lagi.')
                ->withInput();
        }

        return redirect()->route('pembelian.index')
            ->with('success', "Pembelian {$product['name']} (+{$data['stock']} unit) berhasil dicatat ke Firestore.");
    }

    public function update(Request $request, string $sku): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['required', Rule::in(['Apple', 'Samsung', 'OPPO', 'Xiaomi', 'vivo'])],
            'supplier' => ['required', 'string', 'max:150'],
            'buy_price' => ['required', 'numeric', 'min:100000', 'max:500000000'],
            'sell_price' => ['nullable', 'numeric', 'min:100000', 'max:500000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'imei_synced' => ['nullable'],
        ]);

        $data['imei_synced'] = $request->boolean('imei_synced');

        try {
            $product = $this->repository->updateProductBatch($sku, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('pembelian.index')
                ->with('error', collect($e->errors())->flatten()->first());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('pembelian.index')
                ->with('error', 'Gagal memperbarui batch pembelian. Silakan coba beberapa saat lagi.');
        }

        return redirect()->route('pembelian.index')
            ->with('success', "Pembelian {$product['name']} berhasil diperbarui.");
    }

    public function destroy(Request $request, string $sku): RedirectResponse
    {
        try {
            $deletedSku = $this->repository->deleteProductBatch($sku, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('pembelian.index')
                ->with('error', collect($e->errors())->flatten()->first());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('pembelian.index')
                ->with('error', 'Gagal menghapus batch stok. Silakan coba beberapa saat lagi.');
        }

        return redirect()->route('pembelian.index')
            ->with('success', "Batch {$deletedSku} berhasil dihapus dari daftar stok.");
    }
}
