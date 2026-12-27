<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan {{ $badge }} - Erafone Admin</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1B1B1E; }
    .header { border-bottom: 2px solid #EA2327; padding-bottom: 10px; margin-bottom: 16px; }
    .brand { font-size: 18px; font-weight: bold; color: #EA2327; }
    .subtitle { color: #5F5E61; font-size: 11px; margin-top: 4px; }
    h3 { font-size: 13px; margin: 14px 0 8px; color: #1B1B1E; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    th, td { border: 1px solid #E4E1E6; padding: 7px 8px; text-align: left; vertical-align: top; }
    th { background: #F7F7F9; color: #5F5E61; font-size: 10px; text-transform: uppercase; }
    .kpi-label { color: #5F5E61; font-size: 10px; }
    .kpi-value { font-size: 14px; font-weight: bold; margin-top: 3px; }
    .mono { font-family: monospace; color: #C00014; }
    .right { text-align: right; }
  </style>
</head>
<body>
@php
  use App\Services\ErafoneRepository;
@endphp
  <div class="header">
    <div class="brand">ERAFONE ADMIN - LAPORAN REKAPITULASI OTOMATIS</div>
    <div class="subtitle">Periode: {{ $badge }} ({{ $periodLabel }}) &bull; Dicetak {{ now()->format('d M Y H:i') }}</div>
  </div>

  <table>
    <tr>
      <td>
        <div class="kpi-label">Total Penjualan ({{ $salesUnits }} trx)</div>
        <div class="kpi-value">{{ ErafoneRepository::formatRupiah($salesTotal) }}</div>
      </td>
      <td>
        <div class="kpi-label">Total Pembelian ({{ $purchaseCount }} PO)</div>
        <div class="kpi-value">{{ ErafoneRepository::formatRupiah($purchaseTotal) }}</div>
      </td>
      <td>
        <div class="kpi-label">Keuntungan Bersih ({{ str_replace('.', ',', (string) $profitPct) }}% laba)</div>
        <div class="kpi-value">{{ ($profitTotal < 0 ? '-' : '') . ErafoneRepository::formatRupiah(abs($profitTotal)) }}</div>
      </td>
      <td>
        <div class="kpi-label">Kerugian &amp; Retur ({{ $lossUnits }} unit)</div>
        <div class="kpi-value">{{ ErafoneRepository::formatRupiah($lossTotal) }}</div>
      </td>
    </tr>
  </table>

  <h3>Daftar Rekap Otomatis Cabang</h3>
  <table>
    <thead>
      <tr>
        <th>Kode</th>
        <th>Sumber Otomatis</th>
        <th>Kategori</th>
        <th>Cabang / Cakupan</th>
        <th>Periode</th>
        <th>Nilai / Dampak</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach($reports as $report)
        <tr>
          <td class="mono">{{ $report['code'] }}</td>
          <td>{{ $report['title'] }}</td>
          <td>{{ $report['category'] }}</td>
          <td>{{ $report['branch'] }}</td>
          <td>{{ $report['period'] }}</td>
          <td><strong>{{ $report['amount'] }}</strong></td>
          <td>{{ $report['status'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
