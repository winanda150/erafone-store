@extends('layouts.app')

@section('title', 'Erafone Penjualan - Erafone Admin')
@section('meta_description', 'Catat dan pantau transaksi penjualan toko Erafone, nomor invoice pelanggan, validasi IMEI unit keluar, dan status pembayaran kasir.')
@section('page-title', 'Penjualan')
@section('page-subtitle', 'Catat transaksi penjualan toko, invoice pelanggan, nomor IMEI unit keluar, dan status pembayaran.')

@section('mobile-header-action')
  <button type="button" onclick="openSaleModal()" class="inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-md py-gutter-xs rounded font-label text-label-sm">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
    <span>Jual Unit</span>
  </button>
@endsection

@section('header-actions')
  @if(auth()->user()->canAccessModule('laporan'))
    <a href="{{ route('laporan.index') }}" class="shrink-0 inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant transition-colors duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg">
      <span class="material-symbols-outlined text-title-md text-light-primary" aria-hidden="true">assessment</span>
      <span>Rekap Penjualan</span>
    </a>
  @endif
  <button type="button" onclick="openSaleModal()" class="shrink-0 inline-flex items-center justify-center gap-gutter-sm bg-light-primary text-light-on-primary hover:opacity-90 transition-opacity duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
    <span>Catat Penjualan</span>
  </button>
@endsection

@section('content')
@php
  use App\Services\ErafoneRepository;
@endphp

<!-- 4 KPI Cards -->
<section aria-label="Ringkasan penjualan" class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-sm sm:gap-gutter-md items-stretch">
  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">
        <span class="sm:hidden">Nilai Penjualan</span>
        <span class="hidden sm:inline">Nilai Penjualan (Shift)</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-red-tint text-on-erafone-red-tint items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">receipt_long</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">{{ ErafoneRepository::formatRupiahShort($totalValue) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full shrink-0">{{ $totalInvoices }} inv</span>
    </div>
    <span class="font-label text-label-xs sm:font-body sm:text-body-sm text-light-on-surface-variant">
      <span class="sm:hidden">30H: {{ ErafoneRepository::formatRupiahShort($rekap30Value) }}</span>
      <span class="hidden sm:inline">Rekap 30H: {{ ErafoneRepository::formatRupiahShort($rekap30Value) }} ({{ $rekap30Units }} trx)</span>
    </span>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">Pembayaran Lunas</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-success-container text-on-success-container items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">check_circle</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-success tabular-nums">
        <span class="sm:hidden">{{ $lunasCount }} lunas</span>
        <span class="hidden sm:inline">{{ $lunasCount }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-success-container text-on-success-container px-gutter-sm py-gutter-xs rounded-full shrink-0">{{ ErafoneRepository::formatRupiahShort($lunasValue) }}</span>
    </div>
    <span class="font-label text-label-xs sm:font-body sm:text-body-sm">
      <span class="sm:hidden text-success tabular-nums">{{ ErafoneRepository::formatRupiahShort($lunasValue) }}</span>
      <span class="hidden sm:inline text-light-on-surface-variant">Masuk omzet terverifikasi</span>
    </span>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">
        <span class="sm:hidden">Menunggu Lunas</span>
        <span class="hidden sm:inline">Menunggu Pelunasan</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-warning-container text-on-warning-container items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">schedule</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-warning tabular-nums">
        <span class="sm:hidden">{{ $waitingCount }} inv</span>
        <span class="hidden sm:inline">{{ $waitingCount }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-erafone-yellow text-on-erafone-yellow px-gutter-sm py-gutter-xs rounded-full shrink-0">{{ ErafoneRepository::formatRupiahShort($waitingValue) }}</span>
    </div>
    <span class="font-label text-label-xs sm:font-body sm:text-body-sm">
      <span class="sm:hidden text-warning tabular-nums">{{ ErafoneRepository::formatRupiahShort($waitingValue) }}</span>
      <span class="hidden sm:inline text-light-on-surface-variant">Piutang cicilan &amp; konfirmasi</span>
    </span>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">Unit IMEI Keluar</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-light-surface-variant text-light-on-surface items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">smartphone</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">
        <span class="sm:hidden">{{ $totalUnits }} unit</span>
        <span class="hidden sm:inline">{{ $totalUnits }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full shrink-0">Sinkron</span>
    </div>
    <span class="font-label text-label-xs sm:font-body sm:text-body-sm text-light-on-surface-variant">
      <span class="sm:hidden">Sinkron Laporan</span>
      <span class="hidden sm:inline">{{ count($availableImeis) }} IMEI siap jual • Anti double-selling</span>
    </span>
  </article>
</section>

<!-- Sales Table Card -->
<section aria-label="Daftar transaksi penjualan Erafone" class="flex flex-col gap-gutter-sm md:gap-0 md:bg-light-surface-card md:border md:border-light-outline md:rounded-md">
  <div class="md:p-gutter-md md:border-b md:border-light-outline flex flex-col lg:flex-row-reverse lg:items-center lg:justify-between gap-gutter-sm lg:gap-gutter-md">
    <div class="flex items-center gap-gutter-xs md:gap-gutter-sm">
      <div class="relative flex items-center flex-1 min-w-0 lg:w-72">
        <label for="search-input" class="sr-only">Cari nomor invoice atau pelanggan</label>
        <span aria-hidden="true" class="material-symbols-outlined text-title-md text-light-on-surface-variant absolute left-3 pointer-events-none">search</span>
        <input id="search-input" type="search" autocomplete="off" placeholder="Cari invoice, pelanggan, IMEI..." class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface placeholder:text-light-on-surface-variant font-body text-body-md pl-10 pr-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>

      <select id="status-filter" autocomplete="off" aria-label="Filter status pembayaran" class="shrink-0 rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-sm md:pl-gutter-md pr-8 md:pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        <option value="Semua">Semua Status</option>
        <option value="Lunas">Lunas</option>
        <option value="Menunggu">Menunggu</option>
      </select>
    </div>

    <div class="no-scrollbar flex items-center gap-gutter-xs overflow-x-auto md:flex-wrap" role="group" aria-label="Filter metode pembayaran">
      <button type="button" data-method="Semua" class="method-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary">Semua</button>
      <button type="button" data-method="Tunai / QRIS" class="method-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant">Tunai / QRIS</button>
      <button type="button" data-method="Kartu Kredit" class="method-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant">Kartu Kredit</button>
      <button type="button" data-method="Cicilan 0%" class="method-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant">Cicilan 0%</button>
    </div>
  </div>

  <!-- Desktop & Tablet Table -->
  <div class="no-scrollbar hidden md:block w-full overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead class="bg-light-surface-variant border-b border-light-outline">
        <tr>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Invoice &amp; Pelanggan</span>
            <span class="font-label text-label-sm hidden lg:inline">No. Invoice &amp; Pelanggan</span>
          </th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Produk &amp; IMEI</span></th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">ERO / Cashier &amp; Gerai</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Pembayaran &amp; Kasir</span>
            <span class="font-label text-label-sm hidden lg:inline">Metode &amp; Total</span>
          </th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Status</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-right text-light-on-surface-variant"><span class="font-label text-label-sm">Aksi</span></th>
        </tr>
      </thead>
      <tbody id="order-tbody" class="divide-y divide-light-outline"></tbody>
    </table>
  </div>

  <!-- Mobile Card Stack -->
  <div id="order-mobile-list" class="md:hidden flex flex-col gap-gutter-sm"></div>

  <div class="bg-light-surface-card border border-light-outline rounded-md px-gutter-md py-gutter-sm md:bg-transparent md:border-0 md:border-t md:rounded-none flex flex-wrap items-center justify-between gap-gutter-sm text-light-on-surface-variant">
    <span id="table-count" class="font-body text-body-sm tabular-nums">Menampilkan {{ $totalInvoices }} transaksi</span>
    <nav id="table-pagination" aria-label="Paginasi data penjualan" class="flex flex-wrap items-center gap-gutter-xs"></nav>
  </div>
</section>

<!-- Record New Sale (POS) Modal -->
<dialog id="sale-create-modal" aria-labelledby="sale-create-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-lg p-0 m-auto">
  <header class="flex items-start justify-between gap-gutter-md p-gutter-lg border-b border-light-outline">
    <div class="flex flex-col gap-gutter-xs">
      <h2 id="sale-create-title" class="font-headline text-headline-md text-light-on-surface">Catat Transaksi Penjualan (POS)</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">Pilih unit berdasarkan IMEI 15 digit yang masih tersedia untuk mencegah double-selling.</p>
    </div>
    <button type="button" id="btn-close-create" aria-label="Tutup dialog" class="p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant"><span class="material-symbols-outlined text-title-md">close</span></button>
  </header>

  <form method="POST" action="{{ route('penjualan.store') }}" class="p-gutter-lg flex flex-col gap-gutter-md">
    @csrf
    <div class="flex flex-col gap-gutter-xs">
      <label for="sale-customer" class="w-fit font-label text-label-sm text-light-on-surface">Nama Pelanggan</label>
      <input id="sale-customer" name="customer" type="text" autocomplete="off" required value="{{ old('customer') }}" placeholder="Contoh: Dimas Pratama" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
    </div>

    <div class="flex flex-col gap-gutter-xs">
      <label for="sale-imei-select" class="w-fit font-label text-label-sm text-light-on-surface">Pilih IMEI Tersedia (15 Digit)</label>
      <select id="sale-imei-select" autocomplete="off" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-md pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        <option value="">-- Pilih dari stok IMEI tersedia --</option>
        @foreach($availableImeis as $item)
          <option value="{{ $item['imei'] }}" data-sku="{{ $item['sku'] }}">{{ $item['imei'] }} - {{ $item['product_name'] }} ({{ $item['sku'] }})</option>
        @endforeach
      </select>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="sale-imei-input" class="w-fit font-label text-label-sm text-light-on-surface">Nomor IMEI (15 Digit)</label>
        <input id="sale-imei-input" name="imei" type="text" autocomplete="off" minlength="15" maxlength="15" required value="{{ old('imei') }}" placeholder="358491029384712" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-mono text-mono-sm px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <label for="sale-method" class="w-fit font-label text-label-sm text-light-on-surface">Metode Pembayaran</label>
        <select id="sale-method" name="method" autocomplete="off" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-md pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <option value="Tunai / QRIS">Tunai / QRIS (Langsung Lunas)</option>
          <option value="Kartu Kredit">Kartu Kredit (Langsung Lunas)</option>
          <option value="Cicilan 0%">Cicilan 0% (Menunggu Pelunasan)</option>
        </select>
      </div>
    </div>

    <input type="hidden" id="sale-sku-input" name="sku" value="{{ old('sku') }}">

    <footer class="flex items-center justify-end gap-gutter-sm pt-gutter-md border-t border-light-outline">
      <button type="button" id="btn-cancel-create" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg">Batal</button>
      <button type="submit" class="px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg">Simpan Transaksi</button>
    </footer>
  </form>
</dialog>

<!-- Sale Detail Modal -->
<dialog id="order-modal" aria-labelledby="order-modal-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-lg p-0 m-auto">
  <header class="flex items-start justify-between gap-gutter-md p-gutter-lg border-b border-light-outline">
    <div class="flex flex-col gap-gutter-xs">
      <span id="detail-code" class="font-mono text-mono-sm text-light-on-surface-variant">INV-ERF-8821</span>
      <h2 id="order-modal-title" class="font-headline text-headline-md text-light-on-surface">Detail Transaksi Penjualan</h2>
    </div>
    <button type="button" id="btn-close-modal" aria-label="Tutup dialog" class="p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant"><span class="material-symbols-outlined text-title-md">close</span></button>
  </header>
  <div id="detail-body" class="p-gutter-lg flex flex-col gap-gutter-md"></div>
  <footer class="flex items-center justify-end gap-gutter-sm px-gutter-lg py-gutter-md bg-light-surface border-t border-light-outline rounded-b-lg">
    <button type="button" id="btn-close-footer" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg">Tutup</button>
    <form id="detail-lunas-form" method="POST" class="inline">
      @csrf
      @method('PATCH')
      <button type="submit" id="btn-advance-status" class="px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg">Lunaskan</button>
    </form>
  </footer>
</dialog>
@endsection

@push('scripts')
<script>
  const orders = @json($sales);
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const basePenjualanUrl = @json(url('/penjualan'));

  let activeMethod = 'Semua';
  let currentPage = 1;
  const perPage = 10;
  const tbody = document.getElementById('order-tbody');
  const mobileList = document.getElementById('order-mobile-list');
  const paginationContainer = document.getElementById('table-pagination');
  const tableCount = document.getElementById('table-count');
  const searchInput = document.getElementById('search-input');
  const statusFilter = document.getElementById('status-filter');
  const orderModal = document.getElementById('order-modal');
  const createModal = document.getElementById('sale-create-modal');

  function statusBadge(status) {
    return status === 'Lunas' ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container';
  }
  function formatRupiah(num) { return 'Rp ' + Number(num).toLocaleString('id-ID'); }
  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
  }

  function render() {
    const q = searchInput.value.trim().toLowerCase();
    const st = statusFilter.value;
    const filtered = orders.filter(o => {
      const matchM = activeMethod === 'Semua' || o.method === activeMethod;
      const matchQ = !q || o.code.toLowerCase().includes(q) || o.customer.toLowerCase().includes(q) || o.cashier.toLowerCase().includes(q) || String(o.imei).includes(q) || o.product.toLowerCase().includes(q);
      const matchS = st === 'Semua' || o.status === st;
      return matchM && matchQ && matchS;
    });

    const { safePage, start, end } = window.renderTablePagination({
      container: paginationContainer,
      countEl: tableCount,
      totalFiltered: filtered.length,
      totalAll: orders.length,
      noun: 'transaksi',
      page: currentPage,
      perPage,
      onPageChange: (nextPage) => { currentPage = nextPage; render(); },
    });
    currentPage = safePage;
    tbody.innerHTML = '';
    mobileList.innerHTML = '';

    filtered.slice(start, end).forEach(o => {
      const isWaiting = o.status === 'Menunggu';
      const lunasAction = isWaiting
        ? `<form method="POST" action="${basePenjualanUrl}/${encodeURIComponent(o.code)}/lunas" class="inline"><input type="hidden" name="_token" value="${csrfToken}"><input type="hidden" name="_method" value="PATCH"><button type="submit" class="px-gutter-sm py-gutter-xs rounded bg-light-primary text-light-on-primary font-label text-label-sm hover:opacity-90">Lunaskan</button></form>`
        : '';

      const tr = document.createElement('tr');
      tr.className = 'hover:bg-light-surface transition-colors duration-state-change';
      tr.innerHTML = `
        <td class="px-gutter-md py-gutter-md">
          <div class="flex flex-col gap-gutter-xs">
            <span class="font-mono text-mono-sm text-light-on-surface-variant">${escapeHtml(o.code)}</span>
            <span class="font-label text-label-lg text-light-on-surface">${escapeHtml(o.customer)}</span>
            <span class="lg:hidden font-body text-body-sm text-light-on-surface-variant">${escapeHtml(o.product)}${Number(o.qty || 1) > 1 ? ' (' + Number(o.qty) + ' unit)' : ''}</span>
            <span class="lg:hidden font-mono text-mono-sm text-light-on-surface-variant">IMEI: ${escapeHtml(o.imei)}</span>
          </div>
        </td>
        <td class="hidden lg:table-cell px-gutter-md py-gutter-md">
          <div class="flex flex-col gap-gutter-xs">
            <span class="font-body text-body-md text-light-on-surface">${escapeHtml(o.product)}${Number(o.qty || 1) > 1 ? ' (' + Number(o.qty) + ' unit)' : ''}</span>
            <span class="font-mono text-mono-sm text-light-on-surface-variant">IMEI: ${escapeHtml(o.imei)}</span>
          </div>
        </td>
        <td class="hidden lg:table-cell px-gutter-md py-gutter-md"><span class="font-body text-body-sm text-light-on-surface">${escapeHtml(o.cashier)}</span></td>
        <td class="px-gutter-md py-gutter-md">
          <div class="flex flex-col gap-gutter-xs">
            <span class="font-label text-label-lg text-light-on-surface tabular-nums whitespace-nowrap">${formatRupiah(o.total)}</span>
            <span class="hidden lg:inline font-body text-body-sm text-light-on-surface-variant">${escapeHtml(o.method)}</span>
            <span class="lg:hidden font-body text-body-sm text-light-on-surface-variant">${escapeHtml(o.method)} • ${escapeHtml(o.cashier)}</span>
          </div>
        </td>
        <td class="px-gutter-md py-gutter-md"><span class="font-label text-label-sm ${statusBadge(o.status)} px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap">${escapeHtml(o.status)}</span></td>
        <td class="px-gutter-md py-gutter-md text-right">
          <div class="inline-flex items-center gap-gutter-xs">
            ${lunasAction}
            <button type="button" onclick="openDetail('${escapeHtml(o.code)}')" class="px-gutter-sm py-gutter-xs rounded border border-light-outline-strong text-light-on-surface font-label text-label-sm hover:bg-light-surface-variant">Detail</button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);

      const card = document.createElement('article');
      card.className = 'bg-light-surface-card border border-light-outline rounded-md p-gutter-md flex flex-col gap-gutter-sm';
      card.innerHTML = `
        <header class="flex items-start justify-between gap-gutter-sm">
          <div class="flex flex-col min-w-0">
            <span class="font-mono text-mono-sm text-light-on-surface-variant">${escapeHtml(o.code)}</span>
            <h3 class="font-title text-title-md text-light-on-surface truncate">${escapeHtml(o.customer)}</h3>
          </div>
          <span class="font-label text-label-sm ${statusBadge(o.status)} px-gutter-sm py-gutter-xs rounded-full shrink-0">${escapeHtml(o.status)}</span>
        </header>
        <div class="flex items-baseline justify-between gap-gutter-sm">
          <span class="font-label text-label-lg text-light-on-surface truncate">${escapeHtml(o.product)}${Number(o.qty || 1) > 1 ? ' (' + Number(o.qty) + ' unit)' : ''}</span>
          <span class="font-label text-label-lg text-light-on-surface tabular-nums shrink-0">${formatRupiah(o.total)}</span>
        </div>
        <div class="bg-light-surface rounded px-gutter-sm py-gutter-xs flex flex-col gap-gutter-xs">
          <div class="flex items-center justify-between gap-gutter-sm">
            <span class="font-body text-body-sm text-light-on-surface-variant">IMEI</span>
            <span class="font-mono text-mono-sm text-light-on-surface tabular-nums">${escapeHtml(o.imei)}</span>
          </div>
          <div class="flex items-center justify-between gap-gutter-sm">
            <span class="font-body text-body-sm text-light-on-surface-variant shrink-0">Kasir / Gerai</span>
            <span class="font-body text-body-sm text-light-on-surface truncate">${escapeHtml(o.cashier)}</span>
          </div>
        </div>
        <footer class="flex items-center justify-between gap-gutter-xs pt-gutter-xs border-t border-light-outline">
          <span class="font-body text-body-sm text-light-on-surface-variant">${escapeHtml(o.method)}</span>
          <div class="flex items-center gap-gutter-xs">
            <button type="button" onclick="openDetail('${escapeHtml(o.code)}')" class="px-gutter-sm py-gutter-xs rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-sm">Detail</button>
            ${lunasAction}
          </div>
        </footer>
      `;
      mobileList.appendChild(card);
    });
  }

  window.openSaleModal = () => createModal.showModal();
  document.getElementById('btn-close-create').addEventListener('click', () => createModal.close());
  document.getElementById('btn-cancel-create').addEventListener('click', () => createModal.close());

  document.getElementById('sale-imei-select').addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    if (opt && opt.value) {
      document.getElementById('sale-imei-input').value = opt.value;
      document.getElementById('sale-sku-input').value = opt.dataset.sku || '';
    }
  });

  window.openDetail = (code) => {
    const o = orders.find(x => x.code === code);
    if (!o) return;
    document.getElementById('detail-code').textContent = o.code;
    document.getElementById('detail-body').innerHTML = `
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <div><span class="font-body text-body-sm text-light-on-surface-variant">Pelanggan</span><p class="font-label text-label-lg">${escapeHtml(o.customer)}</p></div>
        <div><span class="font-body text-body-sm text-light-on-surface-variant">Status</span><p class="font-label text-label-lg">${escapeHtml(o.status)}</p></div>
        <div><span class="font-body text-body-sm text-light-on-surface-variant">Produk</span><p class="font-label text-label-lg">${escapeHtml(o.product)}${Number(o.qty || 1) > 1 ? ' (' + Number(o.qty) + ' unit)' : ''}</p></div>
        <div><span class="font-body text-body-sm text-light-on-surface-variant">Nomor IMEI</span><p class="font-mono text-mono-sm">${escapeHtml(o.imei)}</p></div>
        <div><span class="font-body text-body-sm text-light-on-surface-variant">ERO / Cashier &amp; Gerai</span><p class="font-label text-label-lg">${escapeHtml(o.cashier)}</p></div>
        <div><span class="font-body text-body-sm text-light-on-surface-variant">Total (${escapeHtml(o.method)})</span><p class="font-label text-label-lg tabular-nums">${formatRupiah(o.total)}</p></div>
      </div>
    `;
    const form = document.getElementById('detail-lunas-form');
    const btnAdv = document.getElementById('btn-advance-status');
    if (o.status === 'Menunggu') {
      form.action = `${basePenjualanUrl}/${encodeURIComponent(o.code)}/lunas`;
      btnAdv.hidden = false;
    } else {
      btnAdv.hidden = true;
    }
    orderModal.showModal();
  };

  document.getElementById('btn-close-modal').addEventListener('click', () => orderModal.close());
  document.getElementById('btn-close-footer').addEventListener('click', () => orderModal.close());

  document.querySelectorAll('.method-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      activeMethod = btn.dataset.method;
      currentPage = 1;
      document.querySelectorAll('.method-chip').forEach(b => {
        b.className = b.dataset.method === activeMethod
          ? 'method-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary'
          : 'method-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant';
      });
      render();
    });
  });

  searchInput.addEventListener('input', () => { currentPage = 1; render(); });
  statusFilter.addEventListener('change', () => { currentPage = 1; render(); });
  render();
</script>
@endpush
