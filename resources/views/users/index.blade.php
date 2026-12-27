@extends('layouts.app')

@section('title', 'Erafone Data User - Erafone Admin')
@section('meta_description', 'Kelola data user internal Erafone, peran akses admin dan kasir, penempatan cabang gerai, serta status akun aktif secara terpusat.')
@section('page-title', 'Data User')
@section('page-subtitle', 'Kelola akun pengelola internal Erafone, peran akses, penempatan cabang, dan status aktif.')

@section('mobile-header-action')
  <button type="button" data-open-create-user class="inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-md py-gutter-xs rounded font-label text-label-sm">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
    <span>Tambah</span>
  </button>
@endsection

@section('mobile-title-action')
  <button type="button" data-open-create-user class="inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-sm py-gutter-xs rounded font-label text-label-sm">
    <span class="material-symbols-outlined text-body-md" aria-hidden="true">person_add</span>
    <span>User</span>
  </button>
@endsection

@section('tablet-title-action')
  <a href="{{ route('users.exportExcel') }}" class="inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant px-gutter-md py-gutter-xs rounded font-label text-label-sm">
    <span class="material-symbols-outlined text-title-md text-success" aria-hidden="true">table_view</span>
    <span>Export Excel</span>
  </a>
@endsection

@section('header-actions')
  <a href="{{ route('users.exportExcel') }}" class="shrink-0 inline-flex items-center justify-center gap-gutter-xs border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant transition-colors duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg">
    <span class="material-symbols-outlined text-title-md text-success" aria-hidden="true">table_view</span>
    <span>Export Excel</span>
  </a>
  <button id="btn-new-user-top" type="button" data-open-create-user class="shrink-0 inline-flex items-center justify-center gap-gutter-sm bg-light-primary text-light-on-primary hover:opacity-90 transition-opacity duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg">
    <span class="material-symbols-outlined text-title-md" aria-hidden="true">person_add</span>
    <span>Tambah User</span>
  </button>
@endsection

@section('content')
<!-- 4 KPI Cards -->
<section aria-label="Ringkasan data user" class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-sm sm:gap-gutter-md items-stretch">
  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">Total User</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-red-tint text-on-erafone-red-tint items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">group</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">
        <span class="sm:hidden">{{ $totalUsers }} user</span>
        <span class="hidden sm:inline">{{ $totalUsers }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full">Internal Erafone</span>
    </div>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">User Aktif</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-success-container text-on-success-container items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">verified_user</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-success tabular-nums">
        <span class="sm:hidden">{{ $activeUsers }} aktif</span>
        <span class="hidden sm:inline">{{ $activeUsers }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-success-container text-on-success-container px-gutter-sm py-gutter-xs rounded-full">Akses Aktif</span>
    </div>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">Store Leader</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-yellow text-on-erafone-yellow items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">badge</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface tabular-nums">
        <span class="sm:hidden">{{ $storeLeaders }} PIC</span>
        <span class="hidden sm:inline">{{ $storeLeaders }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full">PIC Gerai</span>
    </div>
  </article>

  <article class="h-full bg-light-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
    <header class="flex items-center justify-between gap-gutter-sm">
      <h2 class="font-label text-label-sm text-light-on-surface-variant truncate">Nonaktif</h2>
      <span class="hidden sm:inline-flex w-8 h-8 rounded bg-warning-container text-on-warning-container items-center justify-center shrink-0"><span class="material-symbols-outlined text-title-md">person_off</span></span>
    </header>
    <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
      <p class="font-headline text-headline-md sm:text-headline-lg text-warning tabular-nums">
        <span class="sm:hidden">{{ $inactiveUsers }} akun</span>
        <span class="hidden sm:inline">{{ $inactiveUsers }}</span>
      </p>
      <span class="hidden sm:inline-block font-label text-label-sm bg-warning-container text-on-warning-container px-gutter-sm py-gutter-xs rounded-full">Ditangguhkan</span>
    </div>
  </article>
</section>

<!-- Data User CRUD Card -->
<section aria-label="Daftar akun pengelola" class="flex flex-col gap-gutter-sm md:gap-0 md:bg-light-surface-card md:border md:border-light-outline md:rounded-md">
  <div class="md:p-gutter-md md:border-b md:border-light-outline flex flex-col lg:flex-col-reverse gap-gutter-sm">
    <div class="flex items-center gap-gutter-xs md:gap-gutter-sm">
      <div class="relative flex items-center flex-1 min-w-0 lg:max-w-sm">
        <label for="search-input" class="sr-only">Cari nama, NIP, email, atau cabang</label>
        <span aria-hidden="true" class="material-symbols-outlined text-title-md text-light-on-surface-variant absolute left-3 pointer-events-none">search</span>
        <input id="search-input" type="search" autocomplete="off" placeholder="Cari nama, NIP, atau cabang..." class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface placeholder:text-light-on-surface-variant font-body text-body-md pl-10 pr-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>

      <select id="status-filter" autocomplete="off" aria-label="Filter status akun" class="shrink-0 rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-sm md:pl-gutter-md pr-8 md:pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        <option value="Semua">Semua Status</option>
        <option value="Aktif">Aktif</option>
        <option value="Nonaktif">Nonaktif</option>
      </select>

      <button type="button" data-open-create-user class="hidden md:inline-flex lg:hidden shrink-0 items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary hover:opacity-90 px-gutter-md py-gutter-xs rounded font-label text-label-sm whitespace-nowrap">
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">person_add</span>
        <span>Tambah User</span>
      </button>
    </div>

    <div class="no-scrollbar flex items-center gap-gutter-xs overflow-x-auto md:flex-wrap" role="group" aria-label="Filter peran user">
      <button type="button" data-role="Semua" class="role-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary">Semua Role</button>
      @foreach($roles as $role)
        <button type="button" data-role="{{ $role }}" class="role-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface">{{ $role }}</button>
      @endforeach
    </div>
  </div>

  <!-- Desktop & Tablet Table -->
  <div class="no-scrollbar hidden md:block w-full overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead class="bg-light-surface-variant border-b border-light-outline">
        <tr>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">NIP &amp; Nama User</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant">
            <span class="font-label text-label-sm lg:hidden">Role &amp; Cabang</span>
            <span class="font-label text-label-sm hidden lg:inline">Role Akses</span>
          </th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Penempatan Cabang</span></th>
          <th scope="col" class="hidden lg:table-cell px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Login Terakhir</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-light-on-surface-variant"><span class="font-label text-label-sm">Status</span></th>
          <th scope="col" class="px-gutter-md py-gutter-sm text-right text-light-on-surface-variant"><span class="font-label text-label-sm">Aksi</span></th>
        </tr>
      </thead>
      <tbody id="user-tbody" class="divide-y divide-light-outline"></tbody>
    </table>
  </div>

  <!-- Mobile Card Stack -->
  <div id="user-mobile-list" class="md:hidden flex flex-col gap-gutter-sm"></div>

  <div class="bg-light-surface-card border border-light-outline rounded-md px-gutter-md py-gutter-sm md:bg-transparent md:border-0 md:border-t md:rounded-none flex flex-wrap items-center justify-between gap-gutter-sm text-light-on-surface-variant">
    <span id="table-count" class="font-body text-body-sm tabular-nums">Menampilkan {{ $totalUsers }} dari {{ $totalUsers }} user</span>
    <nav id="table-pagination" aria-label="Paginasi data user" class="flex flex-wrap items-center gap-gutter-xs"></nav>
  </div>
</section>

<!-- Create / Edit User Modal -->
<dialog id="user-modal" aria-labelledby="user-modal-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-lg p-0 m-auto">
  <header class="flex items-start justify-between gap-gutter-md p-gutter-lg border-b border-light-outline">
    <div class="flex flex-col gap-gutter-xs">
      <h2 id="user-modal-title" class="font-headline text-headline-md text-light-on-surface">Tambah User Pengelola</h2>
      <p class="font-body text-body-sm text-light-on-surface-variant">Atur identitas akun, peran akses, dan penempatan gerai Erafone.</p>
    </div>
    <button type="button" id="btn-close-modal" aria-label="Tutup dialog" class="p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant"><span class="material-symbols-outlined text-title-md">close</span></button>
  </header>

  <form id="user-form" method="POST" action="{{ route('users.store') }}" class="p-gutter-lg flex flex-col gap-gutter-md">
    @csrf
    <input type="hidden" name="_method" id="f-method" value="POST">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="f-nip" class="w-fit font-label text-label-sm text-light-on-surface">NIP / ID Karyawan</label>
        <input id="f-nip" name="nip" type="text" autocomplete="off" required placeholder="ERF-USR-007" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-mono text-mono-sm uppercase px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <label for="f-role" class="w-fit font-label text-label-sm text-light-on-surface">Role Akses</label>
        <select id="f-role" name="role" autocomplete="off" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-md pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          @foreach($roles as $role)
            <option value="{{ $role }}">{{ $role }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div class="flex flex-col gap-gutter-xs">
      <label for="f-name" class="w-fit font-label text-label-sm text-light-on-surface">Nama Lengkap</label>
      <input id="f-name" name="name" type="text" autocomplete="off" required placeholder="Nadia Putri" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="f-email" class="w-fit font-label text-label-sm text-light-on-surface">Email Korporat</label>
        <input id="f-email" name="email" type="email" autocomplete="off" required placeholder="nadia.putri@erafone.co.id" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <label for="f-branch" class="w-fit font-label text-label-sm text-light-on-surface">Cabang Penempatan</label>
        <input id="f-branch" name="branch" type="text" autocomplete="off" required placeholder="Grand Indonesia (JKT)" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
      <div class="flex flex-col gap-gutter-xs">
        <label for="f-status" class="w-fit font-label text-label-sm text-light-on-surface">Status Akun</label>
        <select id="f-status" name="status" autocomplete="off" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md pl-gutter-md pr-10 py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <option value="Aktif">Aktif</option>
          <option value="Nonaktif">Nonaktif</option>
        </select>
      </div>
      <div class="flex flex-col gap-gutter-xs">
        <label id="f-password-label" for="f-password" class="w-fit font-label text-label-sm text-light-on-surface">Kata Sandi</label>
        <input id="f-password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="128" placeholder="Min. 8 karakter" class="rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-body text-body-md px-gutter-md py-gutter-xs focus:border-light-primary focus:ring-1 focus:ring-light-primary">
      </div>
    </div>

    <footer class="flex items-center justify-end gap-gutter-sm pt-gutter-md border-t border-light-outline">
      <button type="button" id="btn-cancel-modal" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg">Batal</button>
      <button type="submit" class="px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-label text-label-lg">Simpan User</button>
    </footer>
  </form>
</dialog>

<!-- Delete Confirmation Modal -->
<dialog id="delete-modal" role="alertdialog" aria-labelledby="delete-title" class="bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-lg shadow-xl w-full max-w-sm p-0 m-auto">
  <form id="delete-form" method="POST">
    @csrf
    @method('DELETE')
    <div class="p-gutter-lg flex flex-col gap-gutter-sm">
      <div class="w-10 h-10 rounded-full bg-error-container text-on-error-container flex items-center justify-center"><span class="material-symbols-outlined text-headline-md">delete</span></div>
      <h2 id="delete-title" class="font-headline text-headline-md text-light-on-surface">Hapus User?</h2>
      <p id="delete-desc" class="font-body text-body-md text-light-on-surface-variant">Akun pengelola akan dicabut dari akses sistem Erafone.</p>
    </div>
    <footer class="flex items-center justify-end gap-gutter-sm px-gutter-lg py-gutter-md bg-light-surface border-t border-light-outline rounded-b-lg">
      <button type="button" id="btn-cancel-delete" class="px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-lg">Batal</button>
      <button type="submit" class="px-gutter-md py-gutter-sm rounded bg-error text-on-error font-label text-label-lg">Hapus</button>
    </footer>
  </form>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
  const users = @json($users);
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const storeUrl = @json(route('users.store'));
  const baseUserUrl = @json(url('/users'));
  const el = window.erafoneEl;

  let activeRole = 'Semua';
  let currentPage = 1;
  const perPage = 10;
  const tbody = document.getElementById('user-tbody');
  const mobileList = document.getElementById('user-mobile-list');
  const paginationContainer = document.getElementById('table-pagination');
  const tableCount = document.getElementById('table-count');
  const searchInput = document.getElementById('search-input');
  const statusFilter = document.getElementById('status-filter');
  const userModal = document.getElementById('user-modal');
  const deleteModal = document.getElementById('delete-modal');

  function statusBadge(st) {
    return st === 'Aktif' ? 'bg-success-container text-on-success-container' : 'bg-warning-container text-on-warning-container';
  }

  function roleBadge(rl) {
    if (rl === 'Area Manager') return 'bg-erafone-red-tint text-on-erafone-red-tint';
    if (rl === 'Store Leader') return 'bg-erafone-yellow text-on-erafone-yellow';
    return 'bg-light-surface-variant text-light-on-surface-variant';
  }

  function buildToggleForm(u, btnClass) {
    const form = el('form', 'inline', null, {
      method: 'POST',
      action: `${baseUserUrl}/${encodeURIComponent(u.nip)}/toggle`,
    });
    form.append(
      el('input', '', null, { type: 'hidden', name: '_token', value: csrfToken }),
      el('input', '', null, { type: 'hidden', name: '_method', value: 'PATCH' }),
      el('button', btnClass, u.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan', { type: 'submit' })
    );
    return form;
  }

  function render() {
    const q = searchInput.value.trim().toLowerCase();
    const st = statusFilter.value;
    const filtered = users.filter(u =>
      (activeRole === 'Semua' || u.role === activeRole) &&
      (!q || u.nip.toLowerCase().includes(q) || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q) || u.branch.toLowerCase().includes(q)) &&
      (st === 'Semua' || u.status === st)
    );

    const { safePage, start, end } = window.renderTablePagination({
      container: paginationContainer,
      countEl: tableCount,
      totalFiltered: filtered.length,
      totalAll: users.length,
      noun: 'user',
      page: currentPage,
      perPage,
      onPageChange: (nextPage) => { currentPage = nextPage; render(); },
    });
    currentPage = safePage;
    tbody.replaceChildren();
    mobileList.replaceChildren();

    filtered.slice(start, end).forEach(u => {
      const tr = el('tr', 'hover:bg-light-surface transition-colors duration-state-change');

      const tdUser = el('td', 'px-gutter-md py-gutter-md');
      const userCol = el('div', 'flex flex-col gap-gutter-xs');
      userCol.append(
        el('span', 'font-mono text-mono-sm text-light-on-surface-variant', u.nip),
        el('span', 'font-label text-label-lg text-light-on-surface', u.name),
        el('span', 'font-body text-body-sm text-light-on-surface-variant', u.email)
      );
      tdUser.appendChild(userCol);

      const tdRole = el('td', 'px-gutter-md py-gutter-md');
      const roleCol = el('div', 'flex flex-col items-start gap-gutter-xs');
      roleCol.append(
        el('span', `inline-block whitespace-nowrap font-label text-label-sm ${roleBadge(u.role)} px-gutter-sm py-gutter-xs rounded-full`, u.role),
        el('span', 'lg:hidden font-body text-body-sm text-light-on-surface-variant', u.branch)
      );
      tdRole.appendChild(roleCol);

      const tdBranch = el('td', 'hidden lg:table-cell px-gutter-md py-gutter-md');
      tdBranch.appendChild(el('span', 'font-body text-body-md text-light-on-surface', u.branch));

      const tdLogin = el('td', 'hidden lg:table-cell px-gutter-md py-gutter-md whitespace-nowrap');
      tdLogin.appendChild(el('span', 'font-body text-body-sm text-light-on-surface-variant', u.lastLogin));

      const tdStatus = el('td', 'px-gutter-md py-gutter-md');
      tdStatus.appendChild(el('span', `inline-block whitespace-nowrap font-label text-label-sm ${statusBadge(u.status)} px-gutter-sm py-gutter-xs rounded-full`, u.status));

      const tdActions = el('td', 'px-gutter-md py-gutter-md text-right');
      const actionWrap = el('div', 'inline-flex items-center gap-gutter-xs');
      const editBtn = el('button', 'p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant', null, {
        type: 'button',
        'aria-label': `Edit ${u.nip}`,
      });
      editBtn.appendChild(el('span', 'material-symbols-outlined text-title-md', 'edit'));
      editBtn.addEventListener('click', () => window.editUser(u.nip));

      const delBtn = el('button', 'p-gutter-xs rounded text-error hover:bg-error-container', null, {
        type: 'button',
        'aria-label': `Hapus ${u.nip}`,
      });
      delBtn.appendChild(el('span', 'material-symbols-outlined text-title-md', 'delete'));
      delBtn.addEventListener('click', () => window.askDelete(u.nip));

      actionWrap.append(
        buildToggleForm(u, 'whitespace-nowrap px-gutter-sm py-gutter-xs rounded border border-light-outline-strong text-light-on-surface font-label text-label-sm hover:bg-light-surface-variant'),
        editBtn,
        delBtn
      );
      tdActions.appendChild(actionWrap);

      tr.append(tdUser, tdRole, tdBranch, tdLogin, tdStatus, tdActions);
      tbody.appendChild(tr);

      const card = el('article', 'bg-light-surface-card border border-light-outline rounded-md p-gutter-md flex flex-col gap-gutter-sm');
      const cardHeader = el('header', 'flex items-start justify-between gap-gutter-sm');
      const cardInfo = el('div', 'flex flex-col min-w-0');
      cardInfo.append(
        el('span', 'font-mono text-mono-sm text-light-on-surface-variant truncate', `${u.nip} • ${u.role}`),
        el('h3', 'font-title text-title-md text-light-on-surface truncate', u.name),
        el('span', 'font-body text-body-sm text-light-on-surface-variant truncate', u.branch)
      );
      cardHeader.append(
        cardInfo,
        el('span', `font-label text-label-sm ${statusBadge(u.status)} px-gutter-sm py-gutter-xs rounded-full shrink-0`, u.status)
      );

      const cardFooter = el('footer', 'flex items-center justify-between gap-gutter-xs pt-gutter-xs border-t border-light-outline');
      const cardBtns = el('div', 'flex items-center gap-gutter-xs');
      const mEditBtn = el('button', 'p-gutter-xs rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface-variant hover:text-light-on-surface', null, {
        type: 'button',
        'aria-label': `Edit ${u.nip}`,
      });
      mEditBtn.appendChild(el('span', 'material-symbols-outlined text-body-md', 'edit'));
      mEditBtn.addEventListener('click', () => window.editUser(u.nip));

      const mDelBtn = el('button', 'p-gutter-xs rounded bg-error-container text-on-error-container', null, {
        type: 'button',
        'aria-label': `Hapus ${u.nip}`,
      });
      mDelBtn.appendChild(el('span', 'material-symbols-outlined text-body-md', 'delete'));
      mDelBtn.addEventListener('click', () => window.askDelete(u.nip));

      cardBtns.append(mEditBtn, mDelBtn);
      cardFooter.append(
        cardBtns,
        buildToggleForm(u, 'px-gutter-sm py-gutter-xs rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface font-label text-label-sm')
      );

      card.append(cardHeader, cardFooter);
      mobileList.appendChild(card);
    });
  }

  document.querySelectorAll('[data-open-create-user]').forEach(btn => {
    btn.addEventListener('click', () => window.openCreateUser());
  });

  window.openCreateUser = () => {
    document.getElementById('user-modal-title').textContent = 'Tambah User Pengelola';
    document.getElementById('user-form').action = storeUrl;
    document.getElementById('f-method').value = 'POST';
    document.getElementById('user-form').reset();
    document.getElementById('f-nip').readOnly = false;
    document.getElementById('f-nip').classList.remove('bg-light-surface-variant');
    document.getElementById('f-password-label').textContent = 'Kata Sandi';
    document.getElementById('f-password').required = true;
    userModal.showModal();
  };

  window.editUser = (nip) => {
    const u = users.find(x => x.nip === nip);
    if (!u) return;
    document.getElementById('user-modal-title').textContent = 'Edit Data User';
    document.getElementById('user-form').action = `${baseUserUrl}/${encodeURIComponent(u.nip)}`;
    document.getElementById('f-method').value = 'PUT';
    document.getElementById('f-nip').value = u.nip;
    document.getElementById('f-nip').readOnly = true;
    document.getElementById('f-nip').classList.add('bg-light-surface-variant');
    document.getElementById('f-role').value = u.role;
    document.getElementById('f-name').value = u.name;
    document.getElementById('f-email').value = u.email;
    document.getElementById('f-branch').value = u.branch;
    document.getElementById('f-status').value = u.status;
    document.getElementById('f-password').value = '';
    document.getElementById('f-password').required = false;
    document.getElementById('f-password-label').textContent = 'Kata Sandi Baru (Opsional)';
    userModal.showModal();
  };

  window.askDelete = (nip) => {
    const u = users.find(x => x.nip === nip);
    if (!u) return;
    document.getElementById('delete-form').action = `${baseUserUrl}/${encodeURIComponent(u.nip)}`;
    document.getElementById('delete-desc').textContent = `${u.name} (${u.nip}) akan dihapus dari sistem.`;
    deleteModal.showModal();
  };

  document.getElementById('btn-close-modal').addEventListener('click', () => userModal.close());
  document.getElementById('btn-cancel-modal').addEventListener('click', () => userModal.close());
  document.getElementById('btn-cancel-delete').addEventListener('click', () => deleteModal.close());

  document.querySelectorAll('.role-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      activeRole = btn.dataset.role;
      currentPage = 1;
      document.querySelectorAll('.role-chip').forEach(b => {
        b.className = b.dataset.role === activeRole
          ? 'role-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-primary text-light-on-primary'
          : 'role-chip shrink-0 whitespace-nowrap px-gutter-md py-gutter-xs rounded-full font-label text-label-sm bg-light-surface-card md:bg-light-surface-variant border border-light-outline md:border-0 text-light-on-surface-variant hover:text-light-on-surface';
      });
      render();
    });
  });

  searchInput.addEventListener('input', () => { currentPage = 1; render(); });
  statusFilter.addEventListener('change', () => { currentPage = 1; render(); });
  render();
</script>
@endpush
