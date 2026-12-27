<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Masuk ke portal Erafone Admin untuk mengelola transaksi penjualan kasir, pengadaan stok distributor resmi, pelacakan IMEI, dan laporan cabang.">
  <title>Erafone Login - Erafone Admin</title>
  <link rel="icon" type="image/png" href="{{ asset('images/erafone-favicon.png') }}">
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light-surface text-light-on-surface font-body min-h-screen antialiased flex flex-col justify-between p-gutter-md md:justify-center md:items-center md:p-gutter-lg lg:block lg:p-0">

  <main class="w-full flex flex-col gap-gutter-md my-auto md:my-0 md:max-w-3xl md:bg-light-surface-card md:border md:border-light-outline md:rounded-lg md:overflow-hidden md:grid md:grid-cols-12 lg:min-h-screen lg:max-w-none lg:bg-transparent lg:border-0 lg:rounded-none lg:overflow-visible lg:grid-cols-2">
    <!-- Mobile Brand Header (matches ErafoneLoginMobile) -->
    <header class="flex md:hidden flex-col items-center text-center gap-gutter-xs py-gutter-xs">
      <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-6 w-auto object-contain">
      <p class="font-body text-label-sm text-light-on-surface-variant">Sistem Manajemen Operasional Gerai Erafone</p>
    </header>

    <!-- Tablet & Desktop Brand Info Panel (matches ErafoneLoginTablet & ErafoneLoginDesktop) -->
    <section aria-label="Informasi portal Erafone" class="hidden md:flex md:col-span-5 lg:col-span-1 bg-erafone-red-tint text-on-erafone-red-tint md:p-gutter-md lg:p-gutter-xl flex-col justify-between md:gap-gutter-md lg:gap-gutter-xl border-r border-light-outline">
      <div class="flex lg:hidden items-center justify-start">
        <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-5 w-auto object-contain">
      </div>

      <div class="w-full lg:max-w-xl lg:mx-auto flex flex-col items-start lg:items-center text-left lg:text-center md:gap-gutter-xs lg:gap-gutter-lg my-auto">
        <div class="hidden lg:flex items-center justify-center gap-gutter-md">
          <img src="{{ asset('images/erafone_logo.png') }}" alt="erafone" class="h-8 w-auto object-contain">
        </div>

        <div class="flex flex-col items-start lg:items-center md:gap-gutter-xs lg:gap-gutter-sm">
          <h1 class="font-headline text-label-lg lg:text-headline-md text-on-erafone-red-tint">Sistem Manajemen Operasional Gerai Erafone</h1>
          <p class="font-body text-label-sm lg:text-body-md text-light-on-surface lg:max-w-md">Kelola transaksi penjualan kasir, pengadaan stok distributor resmi, pelacakan IMEI 15 digit, dan laporan audit cabang dalam satu panel terpadu.</p>
        </div>
      </div>

      <footer class="w-full lg:max-w-lg lg:mx-auto md:pt-gutter-sm lg:pt-gutter-md border-t border-light-outline flex items-center justify-between md:gap-gutter-xs lg:gap-gutter-sm text-light-on-surface-variant">
        <span class="font-body text-label-xs lg:text-body-sm">PT Erafone Artha Retailindo</span>
        <span class="font-mono text-mono-xs lg:text-mono-sm">ERP v2.4</span>
      </footer>
    </section>

    <!-- Login Form Panel -->
    <section aria-label="Formulir masuk sistem" class="md:col-span-7 md:bg-light-surface-card md:p-gutter-lg md:flex md:flex-col md:justify-center lg:col-span-1 lg:bg-light-surface lg:p-gutter-xl lg:items-center">
      <div class="w-full bg-light-surface-card border border-light-outline rounded-md p-gutter-md flex flex-col gap-gutter-md md:border-0 md:rounded-none md:p-0 lg:max-w-md lg:border lg:border-light-outline lg:rounded-lg lg:p-gutter-xl lg:gap-gutter-lg">
        <header class="flex flex-col gap-gutter-xs">
          <span class="font-label text-label-sm text-light-primary uppercase">Masuk Akun Staf</span>
          <h2 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface">Selamat Datang Kembali</h2>
          <p class="font-body text-body-sm lg:text-body-md text-light-on-surface-variant">Gunakan email korporat atau NIP karyawan yang terdaftar di sistem Erafone.</p>
        </header>

        @if(!($firebaseConfigured ?? true))
          <div role="alert" class="bg-warning-container text-on-warning-container border border-warning/20 rounded-md px-gutter-md py-gutter-sm flex items-start gap-gutter-sm">
            <span class="material-symbols-outlined text-title-md shrink-0 mt-0.5" aria-hidden="true">warning</span>
            <div class="font-body text-body-sm">
              <strong>Firestore belum terhubung:</strong> Letakkan Service Account JSON Firebase untuk project <code>{{ $firebaseProjectId }}</code> di <code>storage/app/firebase-credentials.json</code> (atau atur <code>FIREBASE_CREDENTIALS</code> di <code>.env</code>), lalu jalankan <code>php artisan erafone:seed</code>.
            </div>
          </div>
        @endif

        <div id="login-alert" @if(!$errors->any()) hidden @endif role="alert" aria-live="polite" class="bg-error-container text-on-error-container border border-light-outline rounded px-gutter-sm py-gutter-xs md:rounded-md md:px-gutter-md md:py-gutter-sm flex items-center gap-gutter-xs md:gap-gutter-sm">
          <span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">error</span>
          <span id="login-alert-msg" class="font-body text-body-sm">{{ $errors->first() ?: 'Email atau kata sandi tidak sesuai.' }}</span>
        </div>

        <form id="login-form" method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-gutter-md">
          @csrf
          <div class="flex flex-col gap-gutter-xs">
            <label for="login-identity" class="w-fit font-label text-label-sm text-light-on-surface">Email Korporat / NIP</label>
            <div class="relative flex items-center">
              <span aria-hidden="true" class="material-symbols-outlined text-title-md text-light-on-surface-variant absolute left-3 pointer-events-none">mail</span>
              <input id="login-identity" name="identity" type="text" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next" required value="{{ old('identity') }}" placeholder="nama@erafone.co.id atau ERF-USR-001" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface placeholder:text-light-on-surface-variant font-body text-body-md pl-10 pr-gutter-sm md:pr-gutter-md py-gutter-sm outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
          </div>

          <div class="flex flex-col gap-gutter-xs">
            <label for="login-password" class="w-fit font-label text-label-sm text-light-on-surface">Kata Sandi</label>
            <div class="relative flex items-center">
              <span aria-hidden="true" class="material-symbols-outlined text-title-md text-light-on-surface-variant absolute left-3 pointer-events-none">lock</span>
              <input id="login-password" name="password" type="password" autocomplete="current-password" enterkeyhint="done" required value="" placeholder="Masukkan kata sandi" class="w-full rounded border border-light-outline-strong bg-light-surface-card text-light-on-surface placeholder:text-light-on-surface-variant font-body text-body-md pl-10 pr-10 py-gutter-sm outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
              <button type="button" id="toggle-password" aria-pressed="false" aria-label="Tampilkan kata sandi" class="absolute right-3 p-1 -mr-1 text-light-on-surface-variant hover:text-light-on-surface">
                <span id="toggle-icon" class="material-symbols-outlined text-title-md" aria-hidden="true">visibility</span>
              </button>
            </div>
          </div>

          <div class="flex items-center justify-between gap-gutter-xs md:gap-gutter-sm lg:pt-gutter-xs">
            <label class="inline-flex items-center gap-gutter-xs md:gap-gutter-sm cursor-pointer">
              <input type="checkbox" name="remember" value="1" checked class="h-4 w-4 rounded border-light-outline-strong accent-light-primary text-light-primary focus:ring-light-primary">
              <span class="font-body text-body-sm text-light-on-surface">
                <span class="lg:hidden">Ingat sesi</span>
                <span class="hidden lg:inline">Ingat sesi di perangkat ini</span>
              </span>
            </label>
            <button type="button" id="btn-forgot" class="font-label text-label-sm text-light-primary hover:underline">
              <span class="md:hidden">Lupa sandi?</span>
              <span class="hidden md:inline">Lupa kata sandi?</span>
            </button>
          </div>

          <button
            id="btn-login-submit"
            type="submit"
            aria-label="Masuk ke Portal"
            class="w-full min-h-10 inline-flex items-center justify-center gap-gutter-sm bg-light-primary text-light-on-primary hover:opacity-90 disabled:opacity-65 disabled:cursor-wait transition-opacity duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg lg:mt-gutter-xs"
          >
            <span id="login-btn-icon" class="material-symbols-outlined text-title-md" aria-hidden="true">login</span>
            <span id="login-btn-spinner" hidden class="inline-block h-5 w-5 rounded-full border-[2.5px] border-white/30 border-t-white animate-spin" aria-hidden="true"></span>
            <span id="login-btn-text">Masuk ke Portal</span>
          </button>
        </form>
      </div>
    </section>

    <!-- Mobile Footer (matches ErafoneLoginMobile) -->
    <footer class="flex md:hidden px-gutter-xs items-center justify-between text-light-on-surface-variant">
      <span class="font-body text-label-xs">PT Erafone Artha Retailindo</span>
      <span class="font-mono text-mono-xs">ERP v2.4</span>
    </footer>
  </main>

  <script>
    const pwdInput = document.getElementById('login-password');
    const toggleBtn = document.getElementById('toggle-password');
    const toggleIcon = document.getElementById('toggle-icon');
    const alertBox = document.getElementById('login-alert');
    const alertMsg = document.getElementById('login-alert-msg');

    toggleBtn.addEventListener('click', () => {
      const isPwd = pwdInput.type === 'password';
      pwdInput.type = isPwd ? 'text' : 'password';
      toggleIcon.textContent = isPwd ? 'visibility_off' : 'visibility';
      toggleBtn.setAttribute('aria-pressed', String(isPwd));
      toggleBtn.setAttribute('aria-label', isPwd ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });

    document.getElementById('btn-forgot').addEventListener('click', () => {
      alertMsg.textContent = 'Permintaan reset sandi silakan diajukan ke Area Manager atau Store Leader gerai Anda.';
      alertBox.hidden = false;
    });

    const loginForm = document.getElementById('login-form');
    const loginBtn = document.getElementById('btn-login-submit');
    const loginIcon = document.getElementById('login-btn-icon');
    const loginSpinner = document.getElementById('login-btn-spinner');
    const loginText = document.getElementById('login-btn-text');

    function setLoginLoading(loading) {
      loginBtn.disabled = loading;
      loginIcon.hidden = loading;
      loginText.hidden = loading;
      loginSpinner.hidden = !loading;
    }

    loginForm.addEventListener('submit', () => {
      if (loginForm.checkValidity()) {
        setLoginLoading(true);
      }
    });

    window.addEventListener('pageshow', (event) => {
      if (event.persisted) {
        setLoginLoading(false);
      }
    });
  </script>
</body>
</html>
