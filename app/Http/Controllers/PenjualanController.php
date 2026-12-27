<?php

namespace App\Http\Controllers;

use App\Services\ErafoneRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PenjualanController extends Controller
{
    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function index(): View
    {
        $this->repository->preloadFor('sales', 'products', 'product_imeis');
        $sales = $this->repository->listSales();
        $products = $this->repository->listProducts();
        $availableImeis = $this->repository->listImeis('tersedia');

        $shiftCutoff = now()->subHours(12);
        $shiftSales = array_values(array_filter($sales, function (array $s) use ($shiftCutoff): bool {
            $raw = (string) ($s['created_at'] ?? '');
            if ($raw === '') {
                return false;
            }
            try {
                return \Carbon\Carbon::parse($raw)->greaterThanOrEqualTo($shiftCutoff);
            } catch (\Throwable) {
                return false;
            }
        }));
        if (empty($shiftSales)) {
            $shiftSales = array_slice($sales, 0, 5);
        }

        $totalValue = array_sum(array_map(fn (array $s): float => (float) ($s['total'] ?? 0), $shiftSales));
        $totalUnits = array_sum(array_map(fn (array $s): int => max(1, (int) ($s['qty'] ?? 1)), $shiftSales));
        $lunasSales = array_values(array_filter($shiftSales, fn (array $s): bool => ($s['status'] ?? '') === 'Lunas'));
        $waitingSales = array_values(array_filter($shiftSales, fn (array $s): bool => ($s['status'] ?? '') === 'Menunggu'));

        $rekap30Value = array_sum(array_map(fn (array $s): float => (float) ($s['total'] ?? 0), $sales));
        $rekap30Units = array_sum(array_map(fn (array $s): int => max(1, (int) ($s['qty'] ?? 1)), $sales));

        return view('sales.index', [
            'sales' => $sales,
            'products' => $products,
            'availableImeis' => $availableImeis,
            'totalValue' => $totalValue,
            'totalInvoices' => count($shiftSales),
            'totalUnits' => $totalUnits,
            'lunasCount' => count($lunasSales),
            'lunasValue' => array_sum(array_map(fn (array $s): float => (float) ($s['total'] ?? 0), $lunasSales)),
            'waitingCount' => count($waitingSales),
            'waitingValue' => array_sum(array_map(fn (array $s): float => (float) ($s['total'] ?? 0), $waitingSales)),
            'rekap30Value' => $rekap30Value,
            'rekap30Units' => $rekap30Units,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer' => ['required', 'string', 'max:120'],
            'imei' => ['required', 'string', 'regex:/^\d{15}$/'],
            'sku' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{2,39}$/'],
            'method' => ['required', Rule::in(['Tunai / QRIS', 'Kartu Kredit', 'Cicilan 0%'])],
        ]);

        try {
            $sale = $this->repository->recordSale($data, $request->user());
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (ValidationException $e) {
            return redirect()->route('penjualan.index')
                ->with('error', collect($e->errors())->flatten()->first())
                ->withInput();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('penjualan.index')
                ->with('error', 'Gagal mencatat transaksi penjualan. Silakan coba beberapa saat lagi.')
                ->withInput();
        }

        return redirect()->route('penjualan.index')
            ->with('success', "Transaksi {$sale['code']} (IMEI {$sale['imei']}) berhasil dicatat.");
    }

    public function markPaid(Request $request, string $code): RedirectResponse
    {
        try {
            $updated = $this->repository->markSalePaid($code, $request->user());
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (ValidationException $e) {
            return redirect()->route('penjualan.index')
                ->with('error', collect($e->errors())->flatten()->first());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('penjualan.index')
                ->with('error', 'Gagal memperbarui status pembayaran invoice. Silakan coba lagi.');
        }

        return redirect()->route('penjualan.index')
            ->with('success', "{$updated['code']} ditandai Lunas.");
    }
}
