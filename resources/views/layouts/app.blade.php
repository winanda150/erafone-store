<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="@yield('meta_description', 'Panel administrasi operasional gerai Erafone untuk manajemen penjualan, pengadaan stok HP resmi, data user, dan laporan cabang.')">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Erafone Admin')</title>
  <link rel="icon" type="image/png" href="{{ asset('images/erafone-favicon.png') }}">
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  @stack('head')
</head>
<body class="bg-light-surface text-light-on-surface font-body min-h-screen antialiased">

@php
  /** @var \App\Models\User $currentUser */
  $currentUser = auth()->user();
  $navItems = [
    ['route' => 'dashboard', 'pattern' => 'dashboard', 'module' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard'],
    ['route' => 'users.index', 'pattern' => 'users.*', 'module' => 'users', 'icon' => 'group', 'label' => 'Data User'],
    ['route' => 'penjualan.index', 'pattern' => 'penjualan.*', 'module' => 'penjualan', 'icon' => 'receipt_long', 'label' => 'Penjualan'],
    ['route' => 'pembelian.index', 'pattern' => 'pembelian.*', 'module' => 'pembelian', 'icon' => 'shopping_bag', 'label' => 'Pembelian'],
    ['route' => 'laporan.index', 'pattern' => 'laporan.*', 'module' => 'laporan', 'icon' => 'assessment', 'label' => 'Laporan'],
  ];
@endphp

<div class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row">
  <!-- Persistent Desktop Sidebar -->
  <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:shrink-0 bg-light-surface-card border-r border-light-outline lg:h-full lg:overflow-hidden">
    <div class="shrink-0 px-gutter-lg pt-gutter-lg">
      <div class="flex flex-col items-start gap-gutter-xs pb-gutter-md border-b border-light-outline">
        <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-7 w-auto object-contain">
        <span class="font-label text-label-sm text-light-on-surface-variant">{{ $currentUser->role }}</span>
      </div>
    </div>

    <nav aria-label="Navigasi utama" class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-gutter-lg py-gutter-lg flex flex-col gap-gutter-xs">
      @foreach($navItems as $item)
        @if($currentUser->canAccessModule($item['module']))
          @php $active = request()->routeIs($item['pattern']); @endphp
          <a
            href="{{ route($item['route']) }}"
            @if($active) aria-current="page" @endif
            class="shrink-0 flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded transition-colors duration-state-change {{ $active ? 'bg-erafone-red-tint text-on-erafone-red-tint' : 'text-light-on-surface-variant hover:bg-light-surface-variant hover:text-light-on-surface' }}"
          >
            <span class="material-symbols-outlined text-title-md" aria-hidden="true" @if($active) style="font-variation-settings: 'FILL' 1;" @endif>{{ $item['icon'] }}</span>
            <span class="font-label text-label-lg">{{ $item['label'] }}</span>
          </a>
        @endif
      @endforeach
    </nav>

    <div class="shrink-0 p-gutter-lg border-t border-light-outline flex flex-col gap-gutter-md">
      <div class="flex items-center gap-gutter-sm">
        <div class="w-9 h-9 rounded-full bg-erafone-yellow text-on-erafone-yellow flex items-center justify-center shrink-0 font-label text-label-lg">{{ $currentUser->initials() }}</div>
        <div class="flex flex-col min-w-0">
          <span class="font-label text-label-lg text-light-on-surface truncate">{{ $currentUser->name }}</span>
          <span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $currentUser->branch }}</span>
        </div>
      </div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-xs rounded border border-light-outline-strong bg-light-surface text-light-on-surface hover:bg-error-container hover:text-on-error-container hover:border-error/30 transition-colors duration-state-change font-label text-label-sm">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">logout</span>
          <span>Keluar Akun</span>
        </button>
      </form>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="flex-1 flex flex-col min-w-0 lg:h-full lg:overflow-hidden">
    <!-- Mobile & Tablet Sticky Header -->
    <header class="lg:hidden bg-light-surface-card border-b border-light-outline px-gutter-md py-gutter-sm flex items-center justify-between gap-gutter-sm sticky top-0 z-20">
      <div class="flex items-center gap-gutter-sm">
        <button id="btn-open-drawer" type="button" aria-label="Buka menu" class="p-gutter-xs rounded text-light-on-surface hover:bg-light-surface-variant">
          <span class="material-symbols-outlined text-headline-md">menu</span>
        </button>
        <div class="flex items-center gap-gutter-xs">
          <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-6 w-auto object-contain">
        </div>
      </div>

      <div class="flex items-center gap-gutter-xs">
        @yield('mobile-header-action')
      </div>
    </header>

    <!-- Desktop Page Header -->
    <header class="hidden lg:flex shrink-0 bg-light-surface-card border-b border-light-outline px-gutter-lg py-gutter-md flex-wrap items-center justify-between gap-gutter-md">
      <div class="flex flex-col min-w-0">
        <h1 class="font-headline text-headline-lg text-light-on-surface">@yield('page-title')</h1>
        <p class="font-body text-body-sm text-light-on-surface-variant">@yield('page-subtitle')</p>
      </div>

      <div class="flex items-center gap-gutter-md">
        @yield('header-actions')
      </div>
    </header>

    <main id="main-content" class="flex-1 p-gutter-md pb-gutter-xl lg:p-gutter-lg lg:pb-gutter-lg lg:overflow-y-auto overscroll-contain flex flex-col gap-gutter-md lg:gap-gutter-lg">
      <!-- Mobile / Tablet Page Title -->
      <div class="lg:hidden flex flex-col gap-gutter-sm">
        <div class="flex items-start justify-between gap-gutter-sm">
          <div class="flex flex-col gap-gutter-xs min-w-0">
            <h1 class="font-headline text-display-md-mobile md:text-headline-lg text-light-on-surface">@yield('page-title')</h1>
            <p class="font-body text-body-sm text-light-on-surface-variant">@yield('page-subtitle')</p>
          </div>
          @hasSection('tablet-title-action')
            <div class="hidden md:flex items-center gap-gutter-xs shrink-0">
              @yield('tablet-title-action')
            </div>
          @endif
          @hasSection('mobile-title-action')
            <div class="flex md:hidden items-center shrink-0">
              @yield('mobile-title-action')
            </div>
          @endif
        </div>
        @hasSection('mobile-action-row')
          <div class="grid md:hidden grid-cols-2 gap-gutter-sm">
            @yield('mobile-action-row')
          </div>
        @endif
      </div>

      @if(session('error'))
        <div role="alert" class="bg-error-container text-on-error-container border border-error/20 rounded-md px-gutter-md py-gutter-sm flex items-center justify-between gap-gutter-sm">
          <div class="flex items-center gap-gutter-sm">
            <span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">error</span>
            <span class="font-body text-body-md">{{ session('error') }}</span>
          </div>
          <button type="button" data-dismiss-alert aria-label="Tutup pesan" class="p-gutter-xs rounded hover:bg-black/5">
            <span class="material-symbols-outlined text-body-md">close</span>
          </button>
        </div>
      @endif

      @if($errors->any())
        <div role="alert" class="bg-error-container text-on-error-container border border-error/20 rounded-md px-gutter-md py-gutter-sm flex flex-col gap-gutter-xs">
          <div class="flex items-center gap-gutter-sm font-label text-label-lg">
            <span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">error</span>
            <span>Periksa kembali input Anda:</span>
          </div>
          <ul class="list-disc pl-6 font-body text-body-sm">
            @foreach($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>

<!-- Mobile & Tablet Navigation Drawer -->
<dialog id="nav-drawer" aria-labelledby="drawer-title" class="lg:hidden bg-light-surface-card text-light-on-surface-card border-r border-light-outline m-0 mr-auto h-full max-h-none w-72 p-0 shadow-xl overflow-hidden">
  <div class="flex flex-col h-full min-h-0">
    <header class="shrink-0 flex items-center justify-between p-gutter-md border-b border-light-outline">
      <div class="flex flex-col gap-gutter-xs">
        <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-6 w-auto object-contain">
        <span class="font-label text-label-sm text-light-on-surface-variant">{{ $currentUser->role }}</span>
        <h2 id="drawer-title" class="sr-only">Menu navigasi erafone admin</h2>
      </div>
      <button id="btn-close-drawer" type="button" aria-label="Tutup menu" class="p-gutter-xs rounded text-light-on-surface-variant hover:bg-light-surface-variant">
        <span class="material-symbols-outlined text-title-md">close</span>
      </button>
    </header>

    <nav class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-gutter-md flex flex-col gap-gutter-xs">
      @foreach($navItems as $item)
        @if($currentUser->canAccessModule($item['module']))
          @php $active = request()->routeIs($item['pattern']); @endphp
          <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif class="shrink-0 flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded font-label text-label-lg {{ $active ? 'bg-erafone-red-tint text-on-erafone-red-tint' : 'text-light-on-surface-variant hover:bg-light-surface-variant' }}">
            <span class="material-symbols-outlined text-title-md">{{ $item['icon'] }}</span>
            <span>{{ $item['label'] }}</span>
          </a>
        @endif
      @endforeach
    </nav>

    <div class="shrink-0 p-gutter-lg border-t border-light-outline flex flex-col gap-gutter-md">
      <div class="flex items-center gap-gutter-sm">
        <div class="w-9 h-9 rounded-full bg-erafone-yellow text-on-erafone-yellow flex items-center justify-center shrink-0 font-label text-label-lg">{{ $currentUser->initials() }}</div>
        <div class="flex flex-col min-w-0">
          <span class="font-label text-label-lg text-light-on-surface truncate">{{ $currentUser->name }}</span>
          <span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $currentUser->branch }}</span>
        </div>
      </div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-xs rounded border border-light-outline-strong bg-light-surface text-light-on-surface hover:bg-error-container hover:text-on-error-container font-label text-label-sm">
          <span class="material-symbols-outlined text-body-md" aria-hidden="true">logout</span>
          <span>Keluar Akun</span>
        </button>
      </form>
    </div>
  </div>
</dialog>

<!-- Global Toast -->
<div id="toast" @if(!session('success')) hidden @endif role="status" aria-live="polite" class="fixed bottom-6 right-6 bg-light-on-surface text-light-surface-card px-gutter-md py-gutter-sm rounded-md shadow-lg flex items-center gap-gutter-sm z-50">
  <span class="material-symbols-outlined text-title-md text-erafone-yellow" aria-hidden="true">check_circle</span>
  <span id="toast-message" class="font-label text-label-lg">{{ session('success', '') }}</span>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
  window.erafoneEl = function (tag, className = '', text = null, attrs = {}) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null && text !== undefined) node.textContent = String(text);
    for (const [k, v] of Object.entries(attrs)) {
      if (v !== null && v !== undefined && v !== false) {
        node.setAttribute(k, v === true ? '' : String(v));
      }
    }
    return node;
  };

  document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('[role="alert"]')?.remove());
  });

  const navDrawer = document.getElementById('nav-drawer');
  const desktopMq = window.matchMedia('(min-width: 1024px)');
  const closeDrawerOnDesktop = () => {
    if (desktopMq.matches && navDrawer?.open) {
      navDrawer.close();
    }
  };
  desktopMq.addEventListener('change', closeDrawerOnDesktop);
  window.addEventListener('resize', closeDrawerOnDesktop);

  document.getElementById('btn-open-drawer')?.addEventListener('click', () => {
    if (!desktopMq.matches) navDrawer?.showModal();
  });
  document.getElementById('btn-close-drawer')?.addEventListener('click', () => navDrawer?.close());
  navDrawer?.addEventListener('click', (e) => { if (e.target === navDrawer) navDrawer.close(); });

  const mainContent = document.getElementById('main-content');
  document.querySelectorAll('nav a[aria-current="page"]').forEach((link) => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      if (navDrawer?.open) {
        navDrawer.close();
      }
      const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
      mainContent?.scrollTo({ top: 0, behavior });
      window.scrollTo({ top: 0, behavior });
    });
  });

  window.renderTablePagination = function ({ container, countEl, totalFiltered, totalAll, noun, page = 1, perPage = 10, onPageChange }) {
    const totalPages = Math.max(1, Math.ceil(totalFiltered / perPage));
    const safePage = Math.min(Math.max(1, page), totalPages);
    const start = (safePage - 1) * perPage;
    const end = Math.min(start + perPage, totalFiltered);

    if (countEl) {
      if (totalFiltered === 0) {
        countEl.textContent = `Menampilkan 0 dari ${totalAll} ${noun}`;
      } else if (totalFiltered < totalAll) {
        countEl.textContent = `Menampilkan ${start + 1}-${end} dari ${totalFiltered} ${noun} (total ${totalAll})`;
      } else {
        countEl.textContent = `Menampilkan ${start + 1}-${end} dari ${totalFiltered} ${noun}`;
      }
    }

    if (!container) return { safePage, start, end };
    container.replaceChildren();

    const makeBtn = (label, targetPage, { active = false, disabled = false, icon = null, ariaLabel = null } = {}) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.disabled = disabled;
      if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
      if (active) btn.setAttribute('aria-current', 'page');

      const base = 'inline-flex items-center justify-center min-w-8 h-8 px-gutter-sm rounded font-label text-label-sm tabular-nums transition-colors duration-state-change';
      if (active) {
        btn.className = `${base} bg-light-primary text-light-on-primary`;
      } else if (disabled) {
        btn.className = `${base} border border-light-outline bg-light-surface text-light-on-surface-variant opacity-45 cursor-not-allowed`;
      } else {
        btn.className = `${base} border border-light-outline-strong bg-light-surface-card text-light-on-surface hover:bg-light-surface-variant cursor-pointer`;
      }

      if (icon) {
        btn.appendChild(window.erafoneEl('span', 'material-symbols-outlined text-body-md', icon, { 'aria-hidden': 'true' }));
      } else {
        btn.textContent = String(label);
      }

      if (!disabled && !active) {
        btn.addEventListener('click', () => onPageChange(targetPage));
      }
      return btn;
    };

    container.appendChild(makeBtn('', safePage - 1, {
      disabled: safePage <= 1,
      icon: 'chevron_left',
      ariaLabel: 'Halaman sebelumnya',
    }));

    const pages = [];
    for (let p = 1; p <= totalPages; p++) {
      if (p === 1 || p === totalPages || Math.abs(p - safePage) <= 1) {
        pages.push(p);
      } else if (pages[pages.length - 1] !== '...') {
        pages.push('...');
      }
    }

    pages.forEach((item) => {
      if (item === '...') {
        const dots = document.createElement('span');
        dots.className = 'px-gutter-xs font-body text-body-sm text-light-on-surface-variant select-none';
        dots.textContent = '...';
        container.appendChild(dots);
      } else {
        container.appendChild(makeBtn(item, item, {
          active: item === safePage,
          ariaLabel: `Halaman ${item}`,
        }));
      }
    });

    container.appendChild(makeBtn('', safePage + 1, {
      disabled: safePage >= totalPages,
      icon: 'chevron_right',
      ariaLabel: 'Halaman berikutnya',
    }));

    return { safePage, start, end };
  };

  window.erafoneCreateComparisonChart = function (canvas, series) {
    if (!canvas || typeof Chart === 'undefined') return null;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let initialReveal = true;

    const chart = new Chart(canvas.getContext('2d'), {
      type: 'bar',
      data: {
        labels: series.labels,
        datasets: [
          {
            label: 'Penjualan (unit)',
            data: series.sales,
            backgroundColor: '#EA2327',
            hoverBackgroundColor: '#C00014',
            borderRadius: 6,
            borderSkipped: 'bottom',
            barPercentage: 0.72,
            categoryPercentage: 0.62,
          },
          {
            label: 'Pembelian (unit)',
            data: series.buy,
            backgroundColor: '#C8C5CA',
            hoverBackgroundColor: '#9E9BA2',
            borderRadius: 6,
            borderSkipped: 'bottom',
            barPercentage: 0.72,
            categoryPercentage: 0.62,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: 'index',
          intersect: false,
        },
        animation: reducedMotion ? false : {
          duration: 850,
          easing: 'easeOutQuart',
          delay: (ctx) => {
            if (!initialReveal || ctx.type !== 'data' || ctx.mode !== 'default') return 0;
            return (ctx.dataIndex * 55) + (ctx.datasetIndex * 110);
          },
          onComplete: () => {
            initialReveal = false;
          },
        },
        transitions: {
          active: {
            animation: {
              duration: reducedMotion ? 0 : 180,
              easing: 'easeOutQuad',
            },
          },
          resize: {
            animation: {
              duration: 0,
            },
          },
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            animation: reducedMotion ? false : { duration: 200, easing: 'easeOutQuad' },
            backgroundColor: '#1B1B1E',
            titleFont: { family: 'Instrument Sans', size: 12, weight: '600' },
            bodyFont: { family: 'Instrument Sans', size: 12 },
            padding: 10,
            cornerRadius: 8,
            boxPadding: 5,
            usePointStyle: true,
            callbacks: {
              label: (ctx) => ` ${ctx.dataset.label.replace(' (unit)', '')}: ${ctx.parsed.y} unit`,
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            border: { color: '#E4E1E6' },
            ticks: {
              color: '#1B1B1E',
              font: { family: 'Instrument Sans', size: 12, weight: '500' },
            },
          },
          y: {
            beginAtZero: true,
            grid: { color: '#EEEEF2' },
            border: { display: false },
            ticks: {
              color: '#5F5E61',
              font: { family: 'Spline Sans Mono', size: 11 },
              precision: 0,
            },
          },
        },
      },
    });

    if (document.fonts && document.fonts.status !== 'loaded') {
      document.fonts.ready.then(() => {
        if (!chart.animating) chart.draw();
      });
    }

    return chart;
  };

  window.showToast = function (msg) {
    const toast = document.getElementById('toast');
    document.getElementById('toast-message').textContent = msg;
    toast.hidden = false;
    clearTimeout(window._erafoneToast);
    window._erafoneToast = setTimeout(() => { toast.hidden = true; }, 3200);
  };

  @if(session('success'))
    window._erafoneToast = setTimeout(() => {
      document.getElementById('toast').hidden = true;
    }, 3600);
  @endif
</script>

@stack('scripts')
</body>
</html>
