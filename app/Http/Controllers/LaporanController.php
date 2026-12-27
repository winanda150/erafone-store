<?php

namespace App\Http\Controllers;

use App\Services\ErafoneRepository;
use App\Services\ExcelExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function index(Request $request): View
    {
        $range = $request->input('range') === '7d' ? '7d' : '30d';
        $data = $this->repository->buildReportData($range);

        return view('reports.index', $data);
    }

    public function exportExcel(Request $request)
    {
        $range = $request->input('range') === '7d' ? '7d' : '30d';
        $data = $this->repository->buildReportData($range);

        $rows = array_map(fn (array $r): array => [
            'Kode' => $r['code'],
            'Sumber Otomatis' => $r['title'],
            'Kategori' => $r['category'],
            'Cabang' => $r['branch'],
            'Periode' => $r['period'],
            'Nilai / Dampak' => $r['amount'],
            'Status Sinkron' => $r['status'],
        ], $data['reports']);

        return ExcelExportService::download("laporan-erafone-{$range}.xlsx", $rows);
    }

    public function exportPdf(Request $request)
    {
        $range = $request->input('range') === '7d' ? '7d' : '30d';
        $data = $this->repository->buildReportData($range);

        $pdf = $this->buildHardenedPdf('pdf.laporan_erafone', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download(
            ExcelExportService::sanitizeFilename("laporan-erafone-{$range}.pdf", 'laporan-erafone.pdf')
        );
    }

    public function exportSinglePdf(Request $request, string $code)
    {
        $normalizedCode = strtoupper(trim($code));
        if (preg_match('/^AUTO-[A-Z0-9]{2,6}-(7D|30D)$/', $normalizedCode) !== 1) {
            abort(404, 'Kode dokumen laporan tidak valid.');
        }

        $range = $request->input('range') === '7d' ? '7d' : '30d';
        $data = $this->repository->buildReportData($range);

        $report = collect($data['reports'])->firstWhere('code', $normalizedCode);
        if (! is_array($report)) {
            abort(404, 'Dokumen laporan tidak ditemukan.');
        }

        $pdf = $this->buildHardenedPdf('pdf.laporan_detail', [
            'report' => $report,
            'generatedAt' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download(
            ExcelExportService::sanitizeFilename("laporan-{$report['code']}.pdf", 'laporan-detail.pdf')
        );
    }

    /**
     * @param  array<string, mixed>  $viewData
     */
    private function buildHardenedPdf(string $view, array $viewData): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView($view, $viewData)->setOptions([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'chroot' => public_path(),
        ]);
    }
}
