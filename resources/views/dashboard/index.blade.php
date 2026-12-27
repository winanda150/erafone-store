@extends('layouts.app')

@section('title', 'Erafone Dashboard - Erafone Admin')
@section('meta_description', 'Ringkasan transaksi penjualan, pengadaan stok distributor resmi, performa cabang, dan aktivitas operasional harian gerai Erafone.')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan transaksi penjualan, pembelian stok distributor, dan aktivitas user hari ini.')

@push('head')
    <script nonce="{{ $cspNonce ?? '' }}" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush

@section('mobile-header-action')
    @if (auth()->user()->canAccessModule('pembelian'))
        <a href="{{ route('pembelian.index') }}"
            class="shrink-0 inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-md py-gutter-xs rounded font-label text-label-sm">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
            <span>Pembelian</span>
        </a>
    @elseif(auth()->user()->canAccessModule('penjualan'))
        <a href="{{ route('penjualan.index') }}"
            class="shrink-0 inline-flex items-center justify-center gap-gutter-xs bg-light-primary text-light-on-primary px-gutter-md py-gutter-xs rounded font-label text-label-sm">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">receipt_long</span>
            <span>Penjualan</span>
        </a>
    @endif
@endsection

@section('header-actions')
    @if (auth()->user()->canAccessModule('pembelian'))
        <a href="{{ route('pembelian.index') }}"
            class="shrink-0 inline-flex items-center justify-center gap-gutter-sm bg-light-primary text-light-on-primary hover:opacity-90 transition-opacity duration-state-change px-gutter-md py-gutter-sm rounded font-label text-label-lg">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
            <span>Input Pembelian</span>
        </a>
    @endif
@endsection

@section('content')
    @php
        use App\Services\ErafoneRepository;
    @endphp

    <!-- 4 KPI Cards -->
    <section aria-label="Metrik utama hari ini"
        class="grid grid-cols-2 lg:grid-cols-4 gap-gutter-sm sm:gap-gutter-md items-stretch">
        <article
            class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
            <header class="flex items-center justify-between gap-gutter-sm">
                <h2 class="font-label text-label-sm text-light-on-surface-variant">
                    <span class="sm:hidden">Penjualan</span>
                    <span class="hidden sm:inline">Penjualan Hari Ini</span>
                </h2>
                <span
                    class="hidden sm:inline-flex w-8 h-8 rounded bg-erafone-red-tint text-on-erafone-red-tint items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">receipt_long</span>
                </span>
            </header>
            <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
                <p class="font-headline text-headline-md text-light-on-surface tabular-nums">
                    {{ ErafoneRepository::formatRupiahShort($salesTotal) }}</p>
                <span
                    class="hidden sm:inline-block font-label text-label-sm bg-success-container text-on-success-container px-gutter-sm py-gutter-xs rounded-full">{{ $salesCount }}
                    trx</span>
            </div>
        </article>

        <article
            class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
            <header class="flex items-center justify-between gap-gutter-sm">
                <h2 class="font-label text-label-sm text-light-on-surface-variant">
                    <span class="sm:hidden">Pembelian</span>
                    <span class="hidden sm:inline">Pembelian Masuk</span>
                </h2>
                <span
                    class="hidden sm:inline-flex w-8 h-8 rounded bg-success-container text-on-success-container items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_bag</span>
                </span>
            </header>
            <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
                <p class="font-headline text-headline-md text-light-on-surface tabular-nums">
                    {{ number_format($totalUnitsIn) }} unit</p>
                <span
                    class="hidden sm:inline-block font-label text-label-sm bg-light-surface-variant text-light-on-surface-variant px-gutter-sm py-gutter-xs rounded-full">{{ $activePoCount }}
                    PO aktif</span>
            </div>
        </article>

        <article
            class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
            <header class="flex items-center justify-between gap-gutter-sm">
                <h2 class="font-label text-label-sm text-light-on-surface-variant">
                    <span class="sm:hidden">Stok Kritis</span>
                    <span class="hidden sm:inline">Stok Kritis IMEI</span>
                </h2>
                <span
                    class="hidden sm:inline-flex w-8 h-8 rounded bg-warning-container text-on-warning-container items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">warning</span>
                </span>
            </header>
            <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
                <p class="font-headline text-headline-md text-warning tabular-nums">{{ $lowStockCount }} SKU</p>
                <span
                    class="hidden sm:inline-block font-label text-label-sm bg-warning-container text-on-warning-container px-gutter-sm py-gutter-xs rounded-full">&lt;
                    10 unit</span>
            </div>
        </article>

        <article
            class="h-full bg-light-surface-card text-light-on-surface-card border border-light-outline rounded-md p-gutter-sm sm:p-gutter-md flex flex-col justify-between gap-gutter-xs sm:gap-gutter-sm">
            <header class="flex items-center justify-between gap-gutter-sm">
                <h2 class="font-label text-label-sm text-light-on-surface-variant">
                    <span class="sm:hidden">User Aktif</span>
                    <span class="hidden sm:inline">User Pengelola Aktif</span>
                </h2>
                <span
                    class="hidden sm:inline-flex w-8 h-8 rounded bg-light-surface-variant text-light-on-surface items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">group</span>
                </span>
            </header>
            <div class="flex flex-wrap items-baseline justify-between gap-gutter-sm">
                <p class="font-headline text-headline-md text-light-on-surface tabular-nums">{{ $activeUsersCount }} user
                </p>
                <span
                    class="hidden sm:inline-block font-label text-label-sm bg-erafone-yellow text-on-erafone-yellow px-gutter-sm py-gutter-xs rounded-full">{{ $branchCount }}
                    cabang</span>
            </div>
        </article>
    </section>

    <!-- Main Dashboard Grid: Mobile 1-col, Tablet 2-col (Chart full, Stok + Merek side-by-side, Aktivitas full), Desktop 12-col -->
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-gutter-md items-stretch">
        <article
            class="md:col-span-2 lg:col-span-8 bg-light-surface-card border border-light-outline rounded-md p-gutter-md lg:p-gutter-lg flex flex-col justify-between gap-gutter-sm sm:gap-gutter-md lg:gap-gutter-lg">
            <header class="flex flex-wrap items-center justify-between gap-gutter-sm">
                <div class="flex flex-col gap-gutter-xs">
                    <h2 class="font-title text-title-md text-light-on-surface">
                        <span class="sm:hidden">Penjualan vs Pembelian</span>
                        <span class="hidden sm:inline">Tren Penjualan vs Pembelian</span>
                    </h2>
                    <p class="hidden sm:block font-body text-body-sm text-light-on-surface-variant">Perbandingan unit terjual dan pembelian
                        masuk distributor</p>
                </div>
                <div class="flex flex-wrap items-center gap-gutter-sm sm:gap-gutter-md">
                    <div class="hidden sm:flex items-center gap-gutter-sm">
                        <span
                            class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span
                                class="w-2.5 h-2.5 rounded-sm bg-erafone-red"></span>Penjualan</span>
                        <span
                            class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span
                                class="w-2.5 h-2.5 rounded-sm bg-light-outline-strong"></span>Pembelian</span>
                    </div>
                    <div class="inline-flex items-center bg-light-surface-variant p-gutter-xs rounded" role="group"
                        aria-label="Rentang waktu">
                        <button type="button" data-range="7d"
                            class="range-btn px-gutter-sm sm:px-gutter-md py-gutter-xs rounded font-label text-label-sm bg-light-surface-card text-light-on-surface">7
                            Hari</button>
                        <button type="button" data-range="30d"
                            class="range-btn px-gutter-sm sm:px-gutter-md py-gutter-xs rounded font-label text-label-sm text-light-on-surface-variant">30
                            Hari</button>
                    </div>
                </div>
            </header>

            <div class="flex sm:hidden items-center justify-end gap-gutter-sm">
                <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span class="w-2 h-2 rounded-sm bg-erafone-red"></span>Penjualan</span>
                <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant"><span class="w-2 h-2 rounded-sm bg-light-outline-strong"></span>Pembelian</span>
            </div>

            <div class="relative w-full h-44 sm:h-56">
                <canvas id="sales-chart" aria-label="Grafik tren penjualan dan pembelian"></canvas>
            </div>
        </article>

        <article
            class="md:col-span-1 lg:col-span-4 bg-light-surface-card border border-light-outline rounded-md p-gutter-md lg:p-gutter-lg flex flex-col gap-gutter-sm sm:gap-gutter-md">
            <header class="flex items-center justify-between gap-gutter-sm">
                <div class="flex flex-col gap-gutter-xs">
                    <h2 class="font-title text-title-md text-light-on-surface">Stok Kritis IMEI</h2>
                    <p class="hidden sm:block font-body text-body-sm text-light-on-surface-variant">SKU di bawah batas aman 10 unit</p>
                </div>
                @if (auth()->user()->canAccessModule('pembelian'))
                    <a href="{{ route('pembelian.index') }}"
                        class="font-label text-label-sm text-light-primary hover:underline shrink-0">Buat PO</a>
                @endif
            </header>

            <div class="hidden sm:grid grid-cols-2 gap-gutter-sm">
                <div class="bg-light-surface rounded px-gutter-sm py-gutter-xs flex flex-col">
                    <span class="font-label text-label-xs text-light-on-surface-variant">Kritis (&lt; 10)</span>
                    <span class="font-label text-label-lg text-warning tabular-nums">{{ $lowStockCount }} SKU</span>
                </div>
                <div class="bg-light-surface rounded px-gutter-sm py-gutter-xs flex flex-col">
                    <span class="font-label text-label-xs text-light-on-surface-variant">IMEI Pending</span>
                    <span class="font-label text-label-lg text-light-on-surface tabular-nums">{{ $imeiPendingCount }} Batch</span>
                </div>
            </div>

            <div class="flex flex-col divide-y divide-light-outline">
                @forelse($watchProducts as $item)
                    @php
                        $isWatch = (bool) ($item['is_watch'] ?? false);
                        $imeiPending = ! (bool) ($item['imei_synced'] ?? true);
                        $subInfo = $item['sku'] . ($imeiPending ? ' • IMEI Pending' : ($isWatch ? ' • Pantau' : ''));
                        $badgeCls = $isWatch
                            ? 'bg-light-surface-variant text-light-on-surface-variant'
                            : (($item['stock'] ?? 0) <= 0 ? 'bg-error-container text-on-error-container' : 'bg-warning-container text-on-warning-container');
                    @endphp
                    <div class="py-gutter-xs sm:py-gutter-sm flex items-center justify-between gap-gutter-sm">
                        <div class="flex flex-col min-w-0">
                            <span class="font-label text-label-lg text-light-on-surface truncate">{{ $item['name'] }}</span>
                            <span class="font-mono text-mono-sm text-light-on-surface-variant truncate">{{ $subInfo }}</span>
                        </div>
                        <span class="font-label text-label-sm {{ $badgeCls }} px-gutter-sm py-gutter-xs rounded-full tabular-nums shrink-0">{{ $item['stock'] }} unit</span>
                    </div>
                @empty
                    <div class="py-gutter-md text-center font-body text-body-sm text-light-on-surface-variant">Semua SKU di
                        atas batas aman 10 unit.</div>
                @endforelse
            </div>

            @if (auth()->user()->canAccessModule('pembelian'))
                <a href="{{ route('pembelian.index') }}"
                    class="hidden sm:block mt-auto w-full text-center px-gutter-md py-gutter-sm rounded border border-light-outline-strong bg-light-surface text-light-on-surface hover:bg-light-surface-variant font-label text-label-lg transition-colors duration-state-change">
                    Buka Pembelian &amp; Restock Stok
                </a>
            @endif
        </article>

        <article
            class="md:col-span-1 lg:col-span-6 bg-light-surface-card border border-light-outline rounded-md p-gutter-md lg:p-gutter-lg flex flex-col gap-gutter-sm sm:gap-gutter-md">
            <header class="flex items-center justify-between">
                <h2 class="font-title text-title-md text-light-on-surface">Merek Terlaris Minggu Ini</h2>
                @if (auth()->user()->canAccessModule('penjualan'))
                    <a href="{{ route('penjualan.index') }}"
                        class="font-label text-label-sm text-light-primary hover:underline">Lihat Penjualan</a>
                @else
                    <span class="font-body text-body-sm text-light-on-surface-variant">Porsi penjualan unit</span>
                @endif
            </header>

            <div class="grid grid-cols-2 gap-gutter-sm">
                <div class="bg-light-surface rounded px-gutter-sm py-gutter-xs flex flex-col">
                    <span class="font-label text-label-xs text-light-on-surface-variant">Total Terjual</span>
                    <span class="font-label text-label-lg text-light-on-surface tabular-nums">{{ number_format($weeklyUnitsSold) }} unit</span>
                </div>
                <div class="bg-light-surface rounded px-gutter-sm py-gutter-xs flex flex-col">
                    <span class="font-label text-label-xs text-light-on-surface-variant">Top SKU</span>
                    <span class="font-label text-label-lg text-light-on-surface truncate">{{ $topSkuName }}</span>
                </div>
            </div>

            <div class="flex flex-col gap-gutter-sm">
                @foreach ($brandSeries as $brand)
                    <div class="flex flex-col gap-gutter-xs">
                        <div class="flex justify-between">
                            <span class="font-label text-label-sm sm:text-label-lg">{{ $brand['label'] }}</span>
                            <span class="font-label text-label-sm tabular-nums">{{ $brand['pct'] }}%</span>
                        </div>
                        <div class="w-full h-2 sm:h-2.5 rounded-full bg-light-surface-variant overflow-hidden">
                            <div class="h-full {{ $brand['color'] }} rounded-full" style="width: {{ min(100, max(0, (int) $brand['pct'])) }}%">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-auto pt-gutter-sm border-t border-light-outline flex items-center justify-between">
                <span class="font-label text-label-xs text-light-on-surface-variant">Kontribusi 3 merek teratas</span>
                <span class="font-label text-label-sm text-success tabular-nums">{{ $top3Pct }}% unit</span>
            </div>
        </article>

        <article
            class="md:col-span-2 lg:col-span-6 bg-light-surface-card border border-light-outline rounded-md p-gutter-md lg:p-gutter-lg flex flex-col gap-gutter-sm sm:gap-gutter-md">
            <header class="flex items-center justify-between">
                <h2 class="font-title text-title-md text-light-on-surface">Aktivitas Transaksi Terakhir</h2>
                @if (auth()->user()->canAccessModule('laporan'))
                    <a href="{{ route('laporan.index') }}"
                        class="font-label text-label-sm text-light-primary hover:underline">Lihat Laporan</a>
                @endif
            </header>
            <div class="flex flex-col divide-y divide-light-outline">
                @forelse($recentLogs as $log)
                    <div class="py-gutter-xs sm:py-gutter-sm flex flex-col gap-gutter-xs">
                        <div class="flex items-center justify-between gap-gutter-sm">
                            <span class="font-label text-label-lg text-light-on-surface truncate">{{ $log['title'] ?? 'Aktivitas' }}</span>
                            <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums shrink-0">
                                {{ $log['time_ago'] ?? 'Baru saja' }}
                            </span>
                        </div>
                        <span class="font-body text-body-sm text-light-on-surface-variant">{{ $log['description'] ?? '' }}</span>
                    </div>
                @empty
                    <div class="py-gutter-md text-center font-body text-body-sm text-light-on-surface-variant">Belum ada
                        aktivitas tercatat di Firestore.</div>
                @endforelse
            </div>
            <div class="mt-auto pt-gutter-sm border-t border-light-outline flex items-center justify-between">
                <span class="font-label text-label-xs text-light-on-surface-variant">Menampilkan {{ count($recentLogs) }} aktivitas terbaru</span>
                <span class="font-label text-label-sm text-light-on-surface-variant tabular-nums">Batas: 5 entri</span>
            </div>
        </article>
    </section>
@endsection

@push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        const chartData = @json($chartData);
        const ctx = document.getElementById('sales-chart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData['7d'].labels,
                datasets: [{
                        label: 'Penjualan (unit)',
                        data: chartData['7d'].sales,
                        backgroundColor: '#EA2327',
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.62
                    },
                    {
                        label: 'Pembelian (unit)',
                        data: chartData['7d'].buy,
                        backgroundColor: '#C8C5CA',
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.62
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1B1B1E',
                        titleFont: {
                            family: 'Instrument Sans',
                            size: 12,
                            weight: '600'
                        },
                        bodyFont: {
                            family: 'Instrument Sans',
                            size: 12
                        },
                        padding: 10,
                        cornerRadius: 6
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        border: {
                            color: '#E4E1E6'
                        },
                        ticks: {
                            color: '#1B1B1E',
                            font: {
                                family: 'Instrument Sans',
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#EEEEF2'
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: '#5F5E61',
                            font: {
                                family: 'Spline Sans Mono',
                                size: 11
                            },
                            precision: 0
                        }
                    }
                }
            }
        });

        document.querySelectorAll('.range-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const range = btn.dataset.range;
                document.querySelectorAll('.range-btn').forEach(b => {
                    b.className = b === btn ?
                        'range-btn px-gutter-md py-gutter-xs rounded font-label text-label-sm bg-light-surface-card text-light-on-surface' :
                        'range-btn px-gutter-md py-gutter-xs rounded font-label text-label-sm text-light-on-surface-variant';
                });
                salesChart.data.labels = chartData[range].labels;
                salesChart.data.datasets[0].data = chartData[range].sales;
                salesChart.data.datasets[1].data = chartData[range].buy;
                salesChart.update();
            });
        });
    </script>
@endpush
