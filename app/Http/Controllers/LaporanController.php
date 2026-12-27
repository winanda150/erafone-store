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

        $pdf = Pdf::loadView('pdf.laporan_erafone', $data)->setPaper('a4', 'landscape');

        return $pdf->download("laporan-erafone-{$range}.pdf");
    }

    public function exportSinglePdf(Request $request, string $code)
    {
        $range = $request->input('range') === '7d' ? '7d' : '30d';
        $data = $this->repository->buildReportData($range);

        $report = collect($data['reports'])->firstWhere('code', $code) ?? $data['reports'][0];
        $pdf = Pdf::loadView('pdf.laporan_detail', [
            'report' => $report,
            'generatedAt' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("laporan-{$report['code']}.pdf");
    }
}
