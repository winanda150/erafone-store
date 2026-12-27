<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>{{ $report['code'] }} - Erafone Admin</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1B1B1E; }
    .header { border-bottom: 2px solid #EA2327; padding-bottom: 10px; margin-bottom: 18px; }
    .brand { font-size: 18px; font-weight: bold; color: #EA2327; }
    .code { font-family: monospace; color: #C00014; font-size: 12px; margin-top: 4px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    td { border: 1px solid #E4E1E6; padding: 8px; }
    .label { color: #5F5E61; font-size: 11px; width: 35%; background: #F7F7F9; }
    .box { border: 1px solid #E4E1E6; background: #F7F7F9; padding: 12px; }
    ul { margin: 8px 0 0 18px; padding: 0; }
    li { margin-bottom: 6px; }
  </style>
</head>
<body>
  <div class="header">
    <div class="brand">ERAFONE ADMIN - DOKUMEN REKAP OTOMATIS</div>
    <div class="code">{{ $report['code'] }} &bull; Dicetak {{ $generatedAt }}</div>
  </div>

  <h3>{{ $report['title'] }}</h3>

  <table>
    <tr><td class="label">Kategori</td><td>{{ $report['category'] }}</td></tr>
    <tr><td class="label">Cabang / Cakupan</td><td>{{ $report['branch'] }}</td></tr>
    <tr><td class="label">Periode</td><td>{{ $report['period'] }}</td></tr>
    <tr><td class="label">Ringkasan Nilai</td><td><strong>{{ $report['amount'] }}</strong></td></tr>
    <tr><td class="label">Status Sinkron</td><td>{{ $report['status'] }}</td></tr>
  </table>

  <div class="box">
    <strong>Ringkasan Isi Dokumen:</strong>
    <ul>
      @foreach($report['breakdown'] as $line)
        <li>{{ $line }}</li>
      @endforeach
    </ul>
  </div>
</body>
</html>
