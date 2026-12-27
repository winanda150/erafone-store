@extends('layouts.app')

@section('title', 'Erafone Laporan - Erafone Admin')
@section('meta_description', 'Rekapitulasi laporan penjualan, pembelian stok, margin keuntungan, dan ekspor audit operasional Excel serta PDF cabang Erafone.')
@section('page-title', 'Laporan')
@section('page-subtitle', 'Rekapitulasi otomatis dari data penjualan, pembelian, keuntungan, dan kerugian cabang Erafone.')

@push('head')
<script nonce="{{ $cspNonce ?? '' }}" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('mobile-header-action')
  <a href="{{ route('laporan.exportPdf', ['range' => $range]) }}" class="inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-md py-gutter-xs rounded font-label text-label-sm">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">picture_as_pdf</span>
    <span>PDF</span>
  </a>
@endsection

@section('tablet-title-action')
  <a href="{{ route('laporan.exportExcel', ['range' => $range]) }}" class="inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant px-gutter-md py-gutter-xs rounded font-label text-label-sm whitespace-nowrap">
    <span class="material-symbols-outlined text-body-md text-success" aria-hidden="true">table_view</span>
    <span>Export Excel</span>
  </a>
  <a href="{{ route('laporan.exportPdf', ['range' => $range]) }}" class="inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant px-gutter-md py-gutter-xs rounded font-label text-label-sm whitespace-nowrap">
    <span class="material-symbols-outlined text-body-md text-light-primary" aria-hidden="true">picture_as_pdf</span>
    <span>Export PDF</span>
  </a>
@endsection

@section('mobile-action-row')
  <a href="{{ route('laporan.exportExcel', ['range' => $range]) }}" class="inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface px-gutter-md py-gutter-xs rounded font-label text-label-sm whitespace-nowrap">
    <span class="material-symbols-outlined text-body-md text-success" aria-hidden="true">table_view</span>
    <span>Export Excel</span>
  </a>
  <a href="{{ route('laporan.exportPdf', ['range' => $range]) }}" class="inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface px-gutter-md py-gutter-xs rounded font-label text-label-sm whitespace-nowrap">
    <span class="material-symbols-outlined text-body-md text-light-primary" aria-hidden="true">picture_as_pdf</span>
    <span>Export PDF</span>
  </a>
@endsection

@section('header-actions')
  <a href="{{ route('laporan.exportExcel', ['range' => $range]) }}" class="shrink-0 inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant transition-colors duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg whitespace-nowrap">
    <span class="material-symbols-outlined text-title-md text-success" aria-hidden="true">table_view</span>
    <span>Export Excel</span>
  </a>
  <a href="{{ route('laporan.exportPdf', ['range' => $range]) }}" class="shrink-0 inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant transition-colors duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg whitespace-nowrap">
    <span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">picture_as_pdf</span>
    <span>Export PDF</span>
  </a>
@endsection

@section('content')
@php
  use App\Services\ErafoneRepository;
@endphp

<!-- 4 KPI Cards (Otomatis dari Penjualan & Pembelian) -->
<section aria-label="Ringkasan laporan otomatis" class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-sm sm:gap-gutter-md items-stretch">
  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">
        <span class="sm:hidden">Penjualan</span>
        <span class="hidden sm:inline">Total Penjualan</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-success-container text-on-success-container items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">payments</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-success tabular-nums whitespace-nowrap">{{ ErafoneRepository::formatRupiahShort($salesTotal) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-success-container text-on-success-container px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap">{{ $badge }}</span>
    </div>
    <p class="font-label text-label-xs sm:font-body sm:text-body-sm text-light-on-surface-variant">
      <span class="sm:hidden">{{ $salesUnits }} trx POS</span>
      <span class="hidden sm:inline">Otomatis • {{ $salesUnits }} transaksi POS</span>
    </p>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">
        <span class="sm:hidden">Pembelian</span>
        <span class="hidden sm:inline">Total Pembelian</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-red-tint text-on-erafone-red-tint items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">shopping_bag</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums whitespace-nowrap">{{ ErafoneRepository::formatRupiahShort($purchaseTotal) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap">Restock</span>
    </div>
    <p class="font-label text-label-xs sm:font-body sm:text-body-sm text-light-on-surface-variant">
      <span class="sm:hidden">{{ $purchaseCount }} PO masuk</span>
      <span class="hidden sm:inline">Otomatis • {{ $purchaseCount }} PO distributor</span>
    </p>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">
        <span class="sm:hidden">Keuntungan</span>
        <span class="hidden sm:inline">Keuntungan Bersih</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-yellow text-on-erafone-yellow items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">trending_up</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums whitespace-nowrap">{{ ($profitTotal < 0 ? '-' : '') . ErafoneRepository::formatRupiahShort(abs($profitTotal)) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm {{ $profitTotal >= 0 ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container' }} px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap">{{ str_replace('.', ',', (string) $profitPct) }}% laba</span>
    </div>
    <p class="font-label text-label-xs sm:font-body sm:text-body-sm">
      <span class="sm:hidden {{ $profitTotal >= 0 ? 'text-success' : 'text-warning' }}">Laba {{ str_replace('.', ',', (string) $profitPct) }}%</span>
      <span class="hidden sm:inline text-light-on-surface-variant">Penjualan - Pembelian - Rugi</span>
    </p>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">Kerugian &amp; Retur</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-red-tint text-on-erafone-red-tint items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">trending_down</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-error tabular-nums whitespace-nowrap">{{ ErafoneRepository::formatRupiahShort($lossTotal) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-warning-container text-on-warning-container px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap">{{ str_replace('.', ',', (string) $lossPct) }}% omzet</span>
    </div>
    <p class="font-label text-label-xs sm:font-body sm:text-body-sm text-light-on-surface-variant">
      <span class="sm:hidden">{{ $lossUnits }} unit retur</span>
      <span class="hidden sm:inline">{{ $lossUnits }} unit retur &amp; selisih stok</span>
    </p>
  </article>
</section>

<!-- Synchronized Chart.js Trend Summary -->
<section aria-label="Tren penjualan dan pembelian" class="bg-light-surface-card border border-light-outline rounded-md p-gutter-md lg:p-gutter-lg flex flex-col gap-gutter-sm sm:gap-gutter-md">
  <header class="flex flex-wrap items-center justify-between gap-gutter-sm">
    <div class="flex flex-col gap-gutter-xs">
      <h2 class="font-title text-title-md text-light-on-surface">
        <span class="sm:hidden">Tren Penjualan</span>
        <span class="hidden sm:inline">Tren Penjualan vs Pembelian</span>
      </h2>
      <p class="hidden sm:block font-body text-body-sm text-light-on-surface-variant">Sinkron dengan metrik Dashboard • Perbandingan unit terjual &amp; restock distributor</p>
    </div>
    <div class="flex flex-wrap items-center gap-gutter-sm sm:gap-gutter-md">
      <div class="hidden sm:flex items-center gap-gutter-sm">
        <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span class="w-2.5 h-2.5 rounded-sm bg-erafone-red"></span>Penjualan</span>
        <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span class="w-2.5 h-2.5 rounded-sm bg-light-outline-strong"></span>Pembelian</span>
      </div>
      <div class="inline-flex items-center bg-light-surface-variant p-gutter-xs rounded" role="group" aria-label="Rentang waktu laporan">
        <a href="{{ route('laporan.index', ['range' => '7d']) }}" class="px-gutter-sm sm:px-gutter-md py-gutter-xs rounded font-label text-label-sm {{ $range === '7d' ? 'bg-light-surface-card text-light-on-surface' : 'text-light-on-surface-variant' }}">7 Hari</a>
        <a href="{{ route('laporan.index', ['range' => '30d']) }}" class="px-gutter-sm sm:px-gutter-md py-gutter-xs rounded font-label text-label-sm {{ $range === '30d' ? 'bg-light-surface-card text-light-on-surface' : 'text-light-on-surface-variant' }}">30 Hari</a>
      </div>
    </div>
  </header>
  <div class="flex sm:hidden items-center justify-end gap-gutter-sm">
    <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span class="w-2 h-2 rounded-sm bg-erafone-red"></span>Penjualan</span>
    <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span class="w-2 h-2 rounded-sm bg-light-outline-strong"></span>Pembelian</span>
  </div>
  <div class="relative w-full h-40 sm:h-52">
    <canvas id="report-chart" aria-label="Grafik tren penjualan dan pembelian"></canvas>
  </div>
</section>

<!-- Laporan Otomatis Table Card -->
<section aria-label="Daftar laporan otomatis" class="flex flex-col gap-gutter-sm md:gap-0 md:bg-light-surface-card md:border md:border-light-outline md:rounded-md">
  <div class="md:p-gutter-md md:border-b md:border-light-outline flex flex-col lg:flex-row-reverse lg:items-center lg:justify-between gap-gutter-sm lg:gap-gutter-md">
    <div class="flex items-center gap-gutter-xs md:gap-gutter-sm">
      <div class="relative flex items-center flex-1 min-w-0 lg:w-64">
        <label for="search-input" class="sr-only">Cari kode, sumber laporan, atau cabang</label>
        <span aria-hidden="true" class="material-symbols-outlined text-title-md text-light-on-surface-variant absolute left-3 pointer-events-none">search</span>
        <input id="search-input" type="search" autocomplete="off" placeholder="Cari sumber atau cabang..." class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface placeholder:text-light-on-surface-variant font-body text-body-md pl-10 pr-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>

      <select id="status-filter" autocomplete="off" aria-label="Filter status sinkronisasi" class="shrink-0 rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-sm md:pl-gutter-md pr-8 md:pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        <option value="Semua">Semua Status</option>
        <option value="Tersinkron">Tersinkron</option>
        <option value="Perlu Tinjau">Perlu Tinjau</option>
      </select>
    </div>

    <div class="no-scrollbar flex items-center gap-gutter-xs overflow-x-auto md:flex-wrap" role="group" aria-label="Filter kategori laporan">
      <button type="button" data-cat="Semua" class="cat-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary">Semua</button>
      <button type="button" data-cat="Penjualan" class="cat-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface">Penjualan</button>
      <button type="button" data-cat="Pembelian" class="cat-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface">Pembelian</button>
      <button type="button" data-cat="Laba &amp; Rugi" class="cat-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface">Laba &amp; Rugi</button>
    </div>
  </div>

  <!-- Desktop & Tablet Table -->
  <div class="no-scrollbar hidden md:block w-full overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead class="bg-light-surface-variant border-b border-light-outline">
        <tr>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Kode &amp; Sumber</span>
            <span class="font-label text-label-sm hidden lg:inline">Kode &amp; Sumber Otomatis</span>
          </th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Kategori &amp; Cabang</span></th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Periode</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Periode &amp; Nilai</span>
            <span class="font-label text-label-sm hidden lg:inline">Nilai / Dampak</span>
          </th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Status</span>
            <span class="font-label text-label-sm hidden lg:inline">Status Sinkron</span>
          </th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-right text-light-on-surface-variant"><span class="font-label text-label-sm">Aksi</span></th>
        </tr>
      </thead>
      <tbody id="report-tbody" class="divide-y divide-light-outline"></tbody>
    </table>
  </div>

  <!-- Mobile Card Stack -->
  <div id="report-mobile-list" class="md:hidden flex flex-col gap-gutter-sm"></div>

  <div class="bg-light-surface-card border border-light-outline rounded-md px-gutter-md py-gutter-sm md:bg-transparent md:border-0 md:border-t md:rounded-none flex flex-wrap items-center justify-between gap-gutter-sm text-light-on-surface-variant">
    <span id="table-count" class="font-body text-body-sm tabular-nums">Menampilkan {{ count($reports) }} rekap otomatis</span>
    <nav id="table-pagination" aria-label="Paginasi data laporan" class="flex flex-wrap items-center gap-gutter-xs"></nav>
  </div>
</section>

<!-- PDF Detail Preview Modal -->
<dialog id="preview-modal" aria-labelledby="pv-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-xl p-0 m-auto">
  <header class="flex items-start justify-between gap-gutter-md p-gutter-lg border-b border-light-outline">
    <div class="flex flex-col gap-gutter-xs min-w-0">
      <span id="pv-code" class="font-mono text-mono-sm text-light-primary">AUTO-PJ-30D</span>
      <h2 id="pv-title" class="font-headline text-headline-md text-light-on-surface">Rekap Otomatis Penjualan Retail &amp; Kasir</h2>
    </div>
    <button type="button" id="btn-close-preview" aria-label="Tutup pratinjau" class="p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant shrink-0"><span class="material-symbols-outlined text-title-md">close</span></button>
  </header>

  <div class="p-gutter-lg flex flex-col gap-gutter-md">
    <div class="bg-light-surface border border-light-outline rounded-md p-gutter-md flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline">
        <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-5 w-auto object-contain">
        <span id="pv-status" class="inline-block whitespace-nowrap font-label text-label-sm bg-success-container text-on-success-container px-gutter-sm py-gutter-xs rounded-full">Tersinkron</span>
      </div>

      <div class="grid grid-cols-2 gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs">
          <span class="font-label text-label-sm text-light-on-surface-variant">Kategori</span>
          <span id="pv-category" class="font-label text-label-lg text-light-on-surface">Penjualan</span>
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <span class="font-label text-label-sm text-light-on-surface-variant">Cabang / Cakupan</span>
          <span id="pv-branch" class="font-body text-body-md text-light-on-surface">Semua Cabang</span>
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <span class="font-label text-label-sm text-light-on-surface-variant">Periode</span>
          <span id="pv-period" class="font-body text-body-md text-light-on-surface">{{ $periodLabel }}</span>
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <span class="font-label text-label-sm text-light-on-surface-variant">Ringkasan Nilai</span>
          <span id="pv-amount" class="font-label text-label-lg text-light-primary tabular-nums">-</span>
        </div>
      </div>

      <div class="pt-gutter-sm border-t border-light-outline flex flex-col gap-gutter-xs">
        <span class="font-label text-label-sm text-light-on-surface-variant">Ringkasan Isi Dokumen</span>
        <ul id="pv-breakdown" class="flex flex-col gap-gutter-xs font-body text-body-sm text-light-on-surface"></ul>
      </div>
    </div>

    <footer class="flex items-center justify-end gap-gutter-sm pt-gutter-sm border-t border-light-outline">
      <button type="button" id="btn-close-preview-footer" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg">Tutup</button>
      <a id="btn-download-preview-pdf" href="#" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">picture_as_pdf</span>
        <span>Unduh PDF</span>
      </a>
    </footer>
  </div>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
  const reports = @json($reports);
  const chartData = @json($chartData);
  const activeRange = @json($range);
  const singlePdfBase = @json(url('/laporan/pdf'));
  const el = window.erafoneEl;

  let activeCat = 'Semua';
  let currentPage = 1;
  const perPage = 10;
  const tbody = document.getElementById('report-tbody');
  const mobileList = document.getElementById('report-mobile-list');
  const paginationContainer = document.getElementById('table-pagination');
  const tableCount = document.getElementById('table-count');
  const searchInput = document.getElementById('search-input');
  const statusFilter = document.getElementById('status-filter');
  const previewModal = document.getElementById('preview-modal');

  function statusBadge(st) {
    return st === 'Tersinkron' ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container';
  }
  function catBadge(cat) {
    if (cat === 'Penjualan') return 'bg-erafone-red-tint text-on-erafone-red-tint';
    if (cat === 'Pembelian') return 'bg-erafone-yellow text-on-erafone-yellow';
    return 'bg-light-surface-variant text-light-on-surface-variant';
  }

  function openPreview(id) {
    const r = reports.find(x => x.id === id);
    if (!r) return;
    document.getElementById('pv-code').textContent = r.code;
    document.getElementById('pv-title').textContent = r.title;
    const pvStatus = document.getElementById('pv-status');
    pvStatus.textContent = r.status;
    pvStatus.className = `inline-block whitespace-nowrap font-label text-label-sm ${statusBadge(r.status)} px-gutter-sm py-gutter-xs rounded-full`;
    document.getElementById('pv-category').textContent = r.category;
    document.getElementById('pv-branch').textContent = r.branch;
    document.getElementById('pv-period').textContent = r.period;
    document.getElementById('pv-amount').textContent = r.amount;

    const breakdownList = document.getElementById('pv-breakdown');
    const items = (Array.isArray(r.breakdown) ? r.breakdown : []).map(item => el('li', '', `• ${item}`));
    breakdownList.replaceChildren(...items);

    document.getElementById('btn-download-preview-pdf').href = `${singlePdfBase}/${encodeURIComponent(r.code)}?range=${encodeURIComponent(activeRange)}`;
    previewModal.showModal();
  }

  function buildPdfButton(cls, id) {
    const btn = el('button', cls, null, { type: 'button' });
    btn.append(
      el('span', 'material-symbols-outlined text-body-md text-light-primary', 'picture_as_pdf', { 'aria-hidden': 'true' }),
      el('span', '', 'PDF')
    );
    btn.addEventListener('click', () => openPreview(id));
    return btn;
  }

  function render() {
    const q = searchInput.value.trim().toLowerCase();
    const st = statusFilter.value;
    const filtered = reports.filter(r =>
      (activeCat === 'Semua' || r.category === activeCat) &&
      (!q || r.code.toLowerCase().includes(q) || r.title.toLowerCase().includes(q) || r.branch.toLowerCase().includes(q)) &&
      (st === 'Semua' || r.status === st)
    );

    const { safePage, start, end } = window.renderTablePagination({
      container: paginationContainer,
      countEl: tableCount,
      totalFiltered: filtered.length,
      totalAll: reports.length,
      noun: 'rekap otomatis',
      page: currentPage,
      perPage,
      onPageChange: (nextPage) => { currentPage = nextPage; render(); },
    });
    currentPage = safePage;
    tbody.replaceChildren();
    mobileList.replaceChildren();

    filtered.slice(start, end).forEach(r => {
      const tr = el('tr', 'hover:bg-light-surface transition-colors duration-state-change cursor-pointer');

      const tdCode = el('td', 'px-gutter-md py-gutter-md');
      const codeCol = el('div', 'flex flex-col gap-gutter-xs');
      codeCol.append(
        el('span', 'font-mono text-mono-sm text-light-primary', r.code),
        el('span', 'font-label text-label-lg text-light-on-surface', r.title),
        el('span', 'lg:hidden font-body text-body-sm text-light-on-surface-variant', r.branch)
      );
      tdCode.appendChild(codeCol);

      const tdCat = el('td', 'hidden lg:table-cell px-gutter-md py-gutter-md');
      const catCol = el('div', 'flex flex-col items-start gap-gutter-xs');
      catCol.append(
        el('span', `inline-block whitespace-nowrap font-label text-label-sm ${catBadge(r.category)} px-gutter-sm py-gutter-xs rounded-full`, r.category),
        el('span', 'font-body text-body-sm text-light-on-surface-variant', r.branch)
      );
      tdCat.appendChild(catCol);

      const tdPeriod = el('td', 'hidden lg:table-cell px-gutter-md py-gutter-md whitespace-nowrap');
      tdPeriod.appendChild(el('span', 'font-body text-body-md text-light-on-surface', r.period));

      const tdAmount = el('td', 'px-gutter-md py-gutter-md whitespace-nowrap');
      const amtCol = el('div', 'flex flex-col gap-gutter-xs');
      amtCol.append(
        el('span', 'font-label text-label-lg lg:text-label-lg text-light-on-surface tabular-nums', r.amount),
        el('span', 'lg:hidden font-body text-body-sm text-light-on-surface-variant', r.period)
      );
      tdAmount.appendChild(amtCol);

      const tdStatus = el('td', 'px-gutter-md py-gutter-md');
      tdStatus.appendChild(el('span', `inline-block whitespace-nowrap font-label text-label-sm ${statusBadge(r.status)} px-gutter-sm py-gutter-xs rounded-full`, r.status));

      const tdAction = el('td', 'px-gutter-md py-gutter-md text-right');
      tdAction.appendChild(buildPdfButton('whitespace-nowrap inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded border border-light-outline-strong text-light-on-surface font-label text-label-sm hover:bg-light-surface-variant', r.id));

      tr.append(tdCode, tdCat, tdPeriod, tdAmount, tdStatus, tdAction);
      tr.addEventListener('click', (e) => {
        if (e.target.closest('button')) return;
        openPreview(r.id);
      });
      tbody.appendChild(tr);

      const card = el('article', 'bg-light-surface-card border border-light-outline rounded-md p-gutter-md flex flex-col gap-gutter-sm cursor-pointer');
      const cardHeader = el('header', 'flex items-start justify-between gap-gutter-sm');
      const cardTitleCol = el('div', 'flex flex-col min-w-0');
      cardTitleCol.append(
        el('span', 'font-mono text-mono-sm text-light-primary', r.code),
        el('h3', 'font-title text-title-md text-light-on-surface', r.title)
      );
      cardHeader.append(
        cardTitleCol,
        el('span', `font-label text-label-sm ${statusBadge(r.status)} px-gutter-sm py-gutter-xs rounded-full shrink-0`, r.status)
      );

      const cardBody = el('div', 'flex flex-col gap-gutter-xs');
      cardBody.append(
        el('span', 'font-body text-body-sm text-light-on-surface-variant', `${r.category} • ${r.branch}`),
        el('span', 'font-label text-label-lg text-light-on-surface tabular-nums', r.amount)
      );

      const cardFooter = el('footer', 'flex items-center justify-between pt-gutter-xs border-t border-light-outline gap-gutter-sm');
      cardFooter.append(
        el('span', 'font-body text-body-sm text-light-on-surface-variant truncate', r.period),
        buildPdfButton('whitespace-nowrap inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-sm', r.id)
      );

      card.append(cardHeader, cardBody, cardFooter);
      card.addEventListener('click', (e) => {
        if (e.target.closest('button')) return;
        openPreview(r.id);
      });
      mobileList.appendChild(card);
    });
  }

  document.getElementById('btn-close-preview').addEventListener('click', () => previewModal.close());
  document.getElementById('btn-close-preview-footer').addEventListener('click', () => previewModal.close());

  document.querySelectorAll('.cat-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      activeCat = btn.dataset.cat;
      currentPage = 1;
      document.querySelectorAll('.cat-chip').forEach(b => {
        b.className = b.dataset.cat === activeCat
          ? 'cat-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary'
          : 'cat-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface';
      });
      render();
    });
  });

  searchInput.addEventListener('input', () => { currentPage = 1; render(); });
  statusFilter.addEventListener('change', () => { currentPage = 1; render(); });
  render();

  new Chart(document.getElementById('report-chart').getContext('2d'), {
    type: 'bar',
    data: {
      labels: chartData[activeRange].labels,
      datasets: [
        { label: 'Penjualan (unit)', data: chartData[activeRange].sales, backgroundColor: '#EA2327', borderRadius: 4, barPercentage: 0.72, categoryPercentage: 0.62 },
        { label: 'Pembelian (unit)', data: chartData[activeRange].buy, backgroundColor: '#C8C5CA', borderRadius: 4, barPercentage: 0.72, categoryPercentage: 0.62 }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: false,
      plugins: {
        legend: { display: false },
        tooltip: { backgroundColor: '#1B1B1E', padding: 10, cornerRadius: 6 }
      },
      scales: {
        x: { grid: { display: false }, border: { color: '#E4E1E6' }, ticks: { color: '#1B1B1E', font: { family: 'Instrument Sans', size: 12, weight: '500' } } },
        y: { beginAtZero: true, grid: { color: '#EEEEF2' }, border: { display: false }, ticks: { color: '#5F5E61', font: { family: 'Spline Sans Mono', size: 11 }, precision: 0 } }
      }
    }
  });
</script>
@endpush
