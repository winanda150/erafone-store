@extends('layouts.app')

@section('title', 'Erafone Pembelian - Erafone Admin')
@section('meta_description', 'Kelola pengadaan unit smartphone dari distributor resmi, harga beli, nomor batch IMEI, dan ketersediaan stok nasional gerai Erafone.')
@section('page-title', 'Pembelian & Stok Masuk')
@section('page-subtitle', 'Kelola pengadaan unit HP dari distributor resmi, harga beli, dan stok nasional.')

@section('mobile-header-action')
  <button type="button" data-open-create-purchase class="inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-md py-gutter-xs rounded font-label text-label-sm">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
    <span>Tambah</span>
  </button>
@endsection

@section('header-actions')
  <button id="btn-open-create" type="button" data-open-create-purchase class="shrink-0 inline-flex items-center justify-center gap-gutter-sm bg-light-primary text-light-on-primary hover:opacity-90 transition-opacity duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
    <span>Input Pembelian</span>
  </button>
@endsection

@section('content')
@php
  use App\Services\ErafoneRepository;
@endphp

<!-- 4 KPI Cards -->
<section aria-label="Ringkasan pembelian dan stok" class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-sm sm:gap-gutter-md items-stretch">
  <article class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">
        <span class="sm:hidden">Nilai Pembelian</span>
        <span class="hidden sm:inline">Nilai Pembelian (Batch)</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-red-tint text-on-erafone-red-tint items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_bag</span>
      </span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">{{ ErafoneRepository::formatRupiahShort($totalValue) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full shrink-0">{{ $totalSku }} SKU</span>
    </div>
    <span class="font-label text-label-xs sm:font-body sm:text-body-sm text-light-on-surface-variant">
      <span class="sm:hidden">{{ $totalSku }} SKU • 30H: {{ ErafoneRepository::formatRupiahShort($purchase30dValue) }}</span>
      <span class="hidden sm:inline">Rekap 30H: {{ ErafoneRepository::formatRupiahShort($purchase30dValue) }} ({{ $poCount }} PO)</span>
    </span>
  </article>

  <article class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">
        <span class="sm:hidden">Total Unit</span>
        <span class="hidden sm:inline">Total Unit Masuk</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-success-container text-on-success-container items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">inventory_2</span>
      </span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">{{ number_format($totalStock) }}</p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-success-container text-on-success-container px-gutter-sm py-gutter-xs rounded-full">Gudang Pusat</span>
    </div>
  </article>

  <article class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">
        <span class="sm:hidden">Perlu Restock</span>
        <span class="hidden sm:inline">Perlu Restock PO</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-warning-container text-on-warning-container items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">warning</span>
      </span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-warning tabular-nums">
        <span class="sm:hidden">{{ $lowStockCount }} SKU</span>
        <span class="hidden sm:inline">{{ $lowStockCount }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-warning-container text-on-warning-container px-gutter-sm py-gutter-xs rounded-full">&lt; 10 unit</span>
    </div>
  </article>

  <article class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant">
        <span class="sm:hidden">IMEI Terdaftar</span>
        <span class="hidden sm:inline">Batch IMEI Terdaftar</span>
      </h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-light-surface-variant text-light-on-surface items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">qr_code_scanner</span>
      </span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">
        <span class="sm:hidden">{{ $imeiSyncedCount }} Batch</span>
        <span class="hidden sm:inline">{{ $imeiSyncedCount }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full">PO Resmi</span>
    </div>
  </article>
</section>

<!-- CRUD Table / Card List -->
<section aria-label="Daftar pembelian stok Erafone" class="flex flex-col gap-gutter-sm md:gap-0 md:bg-light-surface-card md:border md:border-light-outline md:rounded-md">
  <div class="md:p-gutter-md md:border-b md:border-light-outline flex flex-col lg:flex-row-reverse lg:items-center lg:justify-between gap-gutter-sm lg:gap-gutter-md">
    <div class="flex items-center gap-gutter-xs md:gap-gutter-sm">
      <div class="relative flex items-center flex-1 min-w-0 lg:w-72">
        <label for="search-input" class="sr-only">Cari unit HP atau kode SKU</label>
        <span aria-hidden="true" class="material-symbols-outlined text-title-md text-light-on-surface-variant absolute left-3 pointer-events-none">search</span>
        <input id="search-input" type="search" autocomplete="off" placeholder="Cari unit HP, SKU, atau pemasok..." class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface placeholder:text-light-on-surface-variant font-body text-body-md pl-10 pr-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>

      <select id="status-filter" autocomplete="off" aria-label="Filter status stok" class="shrink-0 rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-sm md:pl-gutter-md pr-8 md:pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        <option value="Semua">Semua Status</option>
        <option value="Tersedia">Tersedia</option>
        <option value="Menipis">Stok Menipis</option>
        <option value="Habis">Habis</option>
      </select>
    </div>

    <div class="no-scrollbar flex items-center gap-gutter-xs overflow-x-auto md:flex-wrap" role="group" aria-label="Filter merek">
      <button type="button" data-brand="Semua" class="brand-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary transition-colors duration-state-change">Semua</button>
      @foreach(['Apple', 'Samsung', 'OPPO', 'Xiaomi', 'vivo'] as $brand)
        <button type="button" data-brand="{{ $brand }}" class="brand-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface transition-colors duration-state-change">{{ $brand }}</button>
      @endforeach
    </div>
  </div>

  <!-- Desktop & Tablet Table -->
  <div class="no-scrollbar hidden md:block w-full overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead class="bg-light-surface-variant border-b border-light-outline">
        <tr>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Unit &amp; Pemasok</span>
            <span class="font-label text-label-sm hidden lg:inline">Unit HP &amp; SKU</span>
          </th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Distributor</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Harga Beli</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Stok</span>
            <span class="font-label text-label-sm hidden lg:inline">Stok Masuk</span>
          </th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Status</span>
            <span class="font-label text-label-sm hidden lg:inline">Status &amp; IMEI</span>
          </th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-right text-light-on-surface-variant"><span class="font-label text-label-sm">Aksi</span></th>
        </tr>
      </thead>
      <tbody id="product-tbody" class="divide-y divide-light-outline"></tbody>
    </table>
  </div>

  <!-- Mobile Card Stack -->
  <div id="mobile-card-list" class="md:hidden flex flex-col gap-gutter-sm"></div>

  <div id="empty-state" hidden class="bg-light-surface-card border border-light-outline rounded-md md:border-0 md:rounded-none p-gutter-xl text-center flex flex-col items-center gap-gutter-sm">
    <span class="material-symbols-outlined text-display-md text-light-on-surface-variant" aria-hidden="true">inventory_2</span>
    <p class="font-title text-title-md text-light-on-surface">Tidak ada data pembelian yang cocok</p>
    <p class="font-body text-body-sm text-light-on-surface-variant">Coba ubah kata kunci pencarian atau pilih filter merek lain.</p>
  </div>

  <div class="bg-light-surface-card border border-light-outline rounded-md px-gutter-md py-gutter-sm md:bg-transparent md:border-0 md:border-t md:rounded-none flex flex-wrap items-center justify-between gap-gutter-sm text-light-on-surface-variant">
    <span id="table-count" class="font-body text-body-sm tabular-nums">Menampilkan {{ $totalSku }} batch</span>
    <nav id="table-pagination" aria-label="Paginasi data pembelian" class="flex flex-wrap items-center gap-gutter-xs"></nav>
  </div>
</section>

<!-- Create / Edit Purchase Modal -->
<dialog id="product-modal" aria-labelledby="modal-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-lg p-0 m-auto">
  <form id="product-form" method="POST" action="{{ route('pembelian.store') }}">
    @csrf
    <input type="hidden" name="_method" id="field-method" value="POST">

    <header class="flex items-start justify-between gap-gutter-md p-gutter-lg border-b border-light-outline">
      <div class="flex flex-col gap-gutter-xs">
        <h2 id="modal-title" class="font-headline text-headline-md text-light-on-surface">Input Pembelian Baru</h2>
        <p class="font-body text-body-sm text-light-on-surface-variant">Catat penerimaan unit dari distributor resmi agar stok dan IMEI langsung tersinkron.</p>
      </div>
      <button type="button" id="btn-close-modal" aria-label="Tutup dialog" class="p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant">
        <span class="material-symbols-outlined text-title-md">close</span>
      </button>
    </header>

    <div class="p-gutter-lg flex flex-col gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="field-name" class="w-fit font-label text-label-sm text-light-on-surface">Model Unit HP</label>
        <input id="field-name" name="name" type="text" autocomplete="off" required placeholder="Contoh: iPhone 18 Pro 256GB" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-sm focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs">
          <label for="field-sku" class="w-fit font-label text-label-sm text-light-on-surface">Kode SKU</label>
          <input id="field-sku" name="sku" type="text" autocomplete="off" required placeholder="ERF-IP18P-256" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-mono text-mono-sm uppercase px-gutter-md py-gutter-sm focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <label for="field-brand" class="w-fit font-label text-label-sm text-light-on-surface">Brand</label>
          <select id="field-brand" name="brand" autocomplete="off" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-md pr-10 py-gutter-sm focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            <option value="Apple">Apple</option>
            <option value="Samsung">Samsung</option>
            <option value="OPPO">OPPO</option>
            <option value="Xiaomi">Xiaomi</option>
            <option value="vivo">vivo</option>
          </select>
        </div>
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <label for="field-supplier" class="w-fit font-label text-label-sm text-light-on-surface">Distributor Resmi</label>
        <input id="field-supplier" name="supplier" type="text" autocomplete="off" required placeholder="Contoh: TAM Resmi / Samsung SEIN" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-sm focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs">
          <label for="field-price" class="w-fit font-label text-label-sm text-light-on-surface">Harga Beli (Rp)</label>
          <input id="field-price" name="buy_price" type="number" autocomplete="off" min="100000" step="1000" required placeholder="24200000" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-sm tabular-nums focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <div class="flex flex-col gap-gutter-xs">
          <label id="field-stock-label" for="field-stock" class="w-fit font-label text-label-sm text-light-on-surface">Jumlah Unit Masuk</label>
          <input id="field-stock" name="stock" type="number" autocomplete="off" min="0" required placeholder="25" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-sm tabular-nums focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
      </div>

      <div id="imei-input-wrap" class="flex flex-col gap-gutter-xs">
        <label for="field-imeis" class="w-fit font-label text-label-sm text-light-on-surface">Daftar IMEI 15 Digit (Opsional, pisahkan dengan koma/baris)</label>
        <textarea id="field-imeis" name="imeis" rows="2" autocomplete="off" placeholder="Kosongkan untuk generate batch IMEI otomatis..." class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-mono text-mono-sm px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary"></textarea>
      </div>

      <label class="inline-flex w-fit items-center gap-gutter-sm pt-gutter-xs cursor-pointer">
        <input id="field-imei" name="imei_synced" value="1" type="checkbox" checked class="rounded border-light-outline-strong text-light-primary focus:ring-light-primary">
        <span class="font-body text-body-md text-light-on-surface">Batch IMEI sudah terverifikasi di sistem ERP</span>
      </label>
    </div>

    <footer class="flex items-center justify-end gap-gutter-sm px-gutter-lg py-gutter-md bg-light-surface border-t border-light-outline rounded-b-lg">
      <button type="button" id="btn-cancel-modal" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg hover:bg-light-surface-variant">Batal</button>
      <button type="submit" class="px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-90">Simpan Pembelian</button>
    </footer>
  </form>
</dialog>

<!-- Delete Confirmation Modal -->
<dialog id="delete-modal" role="alertdialog" aria-labelledby="delete-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-md p-0 m-auto">
  <form id="delete-form" method="POST">
    @csrf
    @method('DELETE')
    <header class="p-gutter-lg pb-gutter-sm">
      <h2 id="delete-title" class="font-headline text-headline-md text-light-on-surface">Hapus Data Pembelian?</h2>
    </header>
    <div class="px-gutter-lg pb-gutter-lg">
      <p id="delete-desc" class="font-body text-body-md text-light-on-surface-variant">Batch pembelian ini akan dihapus dari daftar stok masuk.</p>
    </div>
    <footer class="flex items-center justify-end gap-gutter-sm px-gutter-lg py-gutter-md bg-light-surface border-t border-light-outline rounded-b-lg">
      <button type="button" id="btn-cancel-delete" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg">Batal</button>
      <button type="submit" class="px-gutter-md py-gutter-sm rounded bg-error text-on-error font-label text-label-lg">Ya, Hapus</button>
    </footer>
  </form>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
  const products = @json($products);
  const storeUrl = @json(route('pembelian.store'));
  const basePembelianUrl = @json(url('/pembelian'));
  const el = window.erafoneEl;

  let activeBrand = 'Semua';
  let currentPage = 1;
  const perPage = 10;
  const tbody = document.getElementById('product-tbody');
  const mobileList = document.getElementById('mobile-card-list');
  const paginationContainer = document.getElementById('table-pagination');
  const emptyState = document.getElementById('empty-state');
  const tableCount = document.getElementById('table-count');
  const searchInput = document.getElementById('search-input');
  const statusFilter = document.getElementById('status-filter');
  const productModal = document.getElementById('product-modal');
  const deleteModal = document.getElementById('delete-modal');

  function getStatus(stock) {
    if (stock <= 0) return { label: 'Habis', filterVal: 'Habis', cls: 'bg-error-container text-on-error-container' };
    if (stock < 10) return { label: 'Menipis', filterVal: 'Menipis', cls: 'bg-warning-container text-on-warning-container' };
    return { label: 'Tersedia', filterVal: 'Tersedia', cls: 'bg-success-container text-on-success-container' };
  }

  function formatRupiah(num) { return 'Rp ' + Number(num).toLocaleString('id-ID'); }

  function render() {
    const q = searchInput.value.trim().toLowerCase();
    const st = statusFilter.value;

    const filtered = products.filter(p => {
      const matchBrand = activeBrand === 'Semua' || p.brand === activeBrand;
      const matchQuery = !q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || p.brand.toLowerCase().includes(q) || p.supplier.toLowerCase().includes(q);
      const statusLabel = getStatus(Number(p.stock || 0)).filterVal;
      const matchStatus = st === 'Semua' || statusLabel === st;
      return matchBrand && matchQuery && matchStatus;
    });

    const { safePage, start, end } = window.renderTablePagination({
      container: paginationContainer,
      countEl: tableCount,
      totalFiltered: filtered.length,
      totalAll: products.length,
      noun: 'batch',
      page: currentPage,
      perPage,
      onPageChange: (nextPage) => { currentPage = nextPage; render(); },
    });
    currentPage = safePage;
    tbody.replaceChildren();
    mobileList.replaceChildren();
    emptyState.hidden = filtered.length > 0;

    filtered.slice(start, end).forEach(p => {
      const status = getStatus(Number(p.stock || 0));
      const tr = el('tr', 'hover:bg-light-surface transition-colors duration-state-change');

      const tdName = el('td', 'px-gutter-md py-gutter-md');
      const nameCol = el('div', 'flex flex-col gap-gutter-xs');
      nameCol.append(
        el('span', 'font-label text-label-lg text-light-on-surface', p.name),
        el('span', 'hidden lg:inline font-mono text-mono-sm text-light-on-surface-variant', p.sku),
        el('span', 'lg:hidden font-mono text-mono-sm text-light-on-surface-variant', `${p.supplier} • ${p.sku}`)
      );
      tdName.appendChild(nameCol);

      const tdDist = el('td', 'hidden lg:table-cell px-gutter-md py-gutter-md');
      const distCol = el('div', 'flex flex-col gap-gutter-xs');
      distCol.append(
        el('span', 'font-body text-body-md text-light-on-surface', p.supplier),
        el('span', 'font-body text-body-sm text-light-on-surface-variant', p.brand)
      );
      tdDist.appendChild(distCol);

      const tdPrice = el('td', 'px-gutter-md py-gutter-md tabular-nums');
      tdPrice.appendChild(el('span', 'font-label text-label-lg text-light-on-surface whitespace-nowrap', formatRupiah(p.buy_price)));

      const tdStock = el('td', 'px-gutter-md py-gutter-md tabular-nums');
      tdStock.appendChild(el('span', 'font-label text-label-lg text-light-on-surface whitespace-nowrap', `${Number(p.stock)} unit`));

      const tdStatus = el('td', 'px-gutter-md py-gutter-md');
      const stWrap = el('div', 'flex flex-col lg:flex-row lg:flex-wrap items-start lg:items-center gap-gutter-xs');
      stWrap.appendChild(el('span', `font-label text-label-sm ${status.cls} px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap`, status.label));
      if (p.imei_synced) {
        stWrap.appendChild(el('span', 'font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full whitespace-nowrap', 'IMEI Terdaftar'));
      }
      tdStatus.appendChild(stWrap);

      const tdActions = el('td', 'px-gutter-md py-gutter-md text-right');
      const actWrap = el('div', 'inline-flex items-center gap-gutter-xs');
      const editBtn = el('button', 'p-gutter-sm rounded text-light-on-surface-variant hover:bg-light-surface-variant hover:text-light-on-surface', null, {
        type: 'button',
        'aria-label': `Ubah ${p.name}`,
      });
      editBtn.appendChild(el('span', 'material-symbols-outlined text-title-md', 'edit'));
      editBtn.addEventListener('click', () => window.openEdit(p.sku));

      const delBtn = el('button', 'p-gutter-sm rounded text-error hover:bg-error-container', null, {
        type: 'button',
        'aria-label': `Hapus ${p.name}`,
      });
      delBtn.appendChild(el('span', 'material-symbols-outlined text-title-md', 'delete'));
      delBtn.addEventListener('click', () => window.openDelete(p.sku));

      actWrap.append(editBtn, delBtn);
      tdActions.appendChild(actWrap);

      tr.append(tdName, tdDist, tdPrice, tdStock, tdStatus, tdActions);
      tbody.appendChild(tr);

      const card = el('article', 'bg-light-surface-card border border-light-outline rounded-md p-gutter-md flex flex-col gap-gutter-sm');
      const cardHeader = el('header', 'flex items-start justify-between gap-gutter-sm');
      const cardTitleCol = el('div', 'flex flex-col min-w-0');
      cardTitleCol.append(
        el('span', 'font-mono text-mono-sm text-light-on-surface-variant truncate', `${p.sku} • ${p.supplier}`),
        el('h3', 'font-title text-title-md text-light-on-surface truncate', p.name)
      );
      cardHeader.append(
        cardTitleCol,
        el('span', `font-label text-label-sm ${status.cls} px-gutter-sm py-gutter-xs rounded-full shrink-0`, status.label)
      );

      const cardMeta = el('div', 'bg-light-surface rounded px-gutter-sm py-gutter-xs flex flex-col gap-gutter-xs');
      const buyRow = el('div', 'flex items-center justify-between gap-gutter-sm');
      buyRow.append(
        el('span', 'font-body text-body-sm text-light-on-surface-variant', 'Harga Beli'),
        el('span', 'font-label text-label-lg text-light-on-surface tabular-nums', formatRupiah(p.buy_price))
      );
      const stockRow = el('div', 'flex items-center justify-between gap-gutter-sm');
      stockRow.append(
        el('span', 'font-body text-body-sm text-light-on-surface-variant', 'Stok Masuk'),
        el('span', 'font-label text-label-lg text-light-on-surface tabular-nums', `${Number(p.stock)} unit`)
      );
      cardMeta.append(buyRow, stockRow);

      const cardFooter = el('footer', 'flex items-center justify-between gap-gutter-xs pt-gutter-xs border-t border-light-outline');
      const leftBadgeWrap = el('div');
      if (p.imei_synced) {
        leftBadgeWrap.appendChild(el('span', 'font-label text-label-xs bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full', 'IMEI Terdaftar'));
      }
      const mBtnWrap = el('div', 'flex items-center gap-gutter-xs');
      const mEditBtn = el('button', 'inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-sm', null, { type: 'button' });
      mEditBtn.append(
        el('span', 'material-symbols-outlined text-body-md', 'edit', { 'aria-hidden': 'true' }),
        el('span', '', 'Ubah')
      );
      mEditBtn.addEventListener('click', () => window.openEdit(p.sku));

      const mDelBtn = el('button', 'inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded bg-error-container text-on-error-container font-label text-label-sm', null, { type: 'button' });
      mDelBtn.append(
        el('span', 'material-symbols-outlined text-body-md', 'delete', { 'aria-hidden': 'true' }),
        el('span', '', 'Hapus')
      );
      mDelBtn.addEventListener('click', () => window.openDelete(p.sku));

      mBtnWrap.append(mEditBtn, mDelBtn);
      cardFooter.append(leftBadgeWrap, mBtnWrap);

      card.append(cardHeader, cardMeta, cardFooter);
      mobileList.appendChild(card);
    });
  }

  document.querySelectorAll('[data-open-create-purchase]').forEach(btn => {
    btn.addEventListener('click', () => window.openCreatePurchase());
  });

  window.openCreatePurchase = function() {
    document.getElementById('modal-title').textContent = 'Input Pembelian Baru';
    document.getElementById('product-form').action = storeUrl;
    document.getElementById('field-method').value = 'POST';
    document.getElementById('product-form').reset();
    document.getElementById('field-sku').readOnly = false;
    document.getElementById('field-sku').classList.remove('bg-light-surface-variant');
    document.getElementById('field-stock-label').textContent = 'Jumlah Unit Masuk';
    document.getElementById('field-stock').min = 1;
    document.getElementById('imei-input-wrap').hidden = false;
    document.getElementById('field-imei').checked = true;
    productModal.showModal();
  };

  window.openEdit = function(sku) {
    const item = products.find(p => p.sku === sku);
    if (!item) return;
    document.getElementById('modal-title').textContent = 'Ubah Data Pembelian';
    document.getElementById('product-form').action = `${basePembelianUrl}/${encodeURIComponent(item.sku)}`;
    document.getElementById('field-method').value = 'PUT';
    document.getElementById('field-name').value = item.name;
    document.getElementById('field-sku').value = item.sku;
    document.getElementById('field-sku').readOnly = true;
    document.getElementById('field-sku').classList.add('bg-light-surface-variant');
    document.getElementById('field-brand').value = item.brand;
    document.getElementById('field-supplier').value = item.supplier;
    document.getElementById('field-price').value = item.buy_price;
    document.getElementById('field-stock-label').textContent = 'Total Stok Saat Ini';
    document.getElementById('field-stock').min = 0;
    document.getElementById('field-stock').value = item.stock;
    document.getElementById('imei-input-wrap').hidden = true;
    document.getElementById('field-imei').checked = Boolean(item.imei_synced);
    productModal.showModal();
  };

  window.openDelete = function(sku) {
    const item = products.find(p => p.sku === sku);
    if (!item) return;
    document.getElementById('delete-form').action = `${basePembelianUrl}/${encodeURIComponent(item.sku)}`;
    document.getElementById('delete-desc').textContent = `Batch "${item.name}" (${item.sku}) akan dihapus dari daftar stok masuk.`;
    deleteModal.showModal();
  };

  document.getElementById('btn-close-modal').addEventListener('click', () => productModal.close());
  document.getElementById('btn-cancel-modal').addEventListener('click', () => productModal.close());
  document.getElementById('btn-cancel-delete').addEventListener('click', () => deleteModal.close());

  document.querySelectorAll('.brand-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      activeBrand = btn.dataset.brand;
      currentPage = 1;
      document.querySelectorAll('.brand-chip').forEach(b => {
        b.className = b.dataset.brand === activeBrand
          ? 'brand-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary transition-colors duration-state-change'
          : 'brand-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface transition-colors duration-state-change';
      });
      render();
    });
  });

  searchInput.addEventListener('input', () => { currentPage = 1; render(); });
  statusFilter.addEventListener('change', () => { currentPage = 1; render(); });
  render();
</script>
@endpush
