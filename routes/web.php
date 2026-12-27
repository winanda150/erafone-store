<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'track.activity'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Data User (khusus Area Manager)
    Route::middleware('role:Area Manager')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/export-excel', [UserController::class, 'exportExcel'])
            ->middleware('throttle:exports')
            ->name('users.exportExcel');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('throttle:mutations')
            ->name('users.store');
        Route::put('/users/{nip}', [UserController::class, 'update'])
            ->middleware('throttle:mutations')
            ->where('nip', '[A-Za-z0-9][A-Za-z0-9_-]{2,31}')
            ->name('users.update');
        Route::patch('/users/{nip}/toggle', [UserController::class, 'toggleStatus'])
            ->middleware('throttle:mutations')
            ->where('nip', '[A-Za-z0-9][A-Za-z0-9_-]{2,31}')
            ->name('users.toggle');
        Route::delete('/users/{nip}', [UserController::class, 'destroy'])
            ->middleware('throttle:mutations')
            ->where('nip', '[A-Za-z0-9][A-Za-z0-9_-]{2,31}')
            ->name('users.destroy');
    });

    // Penjualan POS & IMEI (Area Manager, Store Leader, ERO (Sales), Cashier)
    Route::middleware('role:Area Manager,Store Leader,ERO (Sales),Cashier')->group(function () {
        Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
        Route::post('/penjualan', [PenjualanController::class, 'store'])
            ->middleware('throttle:mutations')
            ->name('penjualan.store');
        Route::patch('/penjualan/{code}/lunas', [PenjualanController::class, 'markPaid'])
            ->middleware('throttle:mutations')
            ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
            ->name('penjualan.lunas');
    });

    // Pembelian & Stok Masuk (Area Manager, Inventory)
    Route::middleware('role:Area Manager,Inventory')->group(function () {
        Route::get('/pembelian', [PembelianController::class, 'index'])->name('pembelian.index');
        Route::post('/pembelian', [PembelianController::class, 'store'])
            ->middleware('throttle:mutations')
            ->name('pembelian.store');
        Route::put('/pembelian/{sku}', [PembelianController::class, 'update'])
            ->middleware('throttle:mutations')
            ->where('sku', '[A-Za-z0-9][A-Za-z0-9_-]{2,39}')
            ->name('pembelian.update');
        Route::delete('/pembelian/{sku}', [PembelianController::class, 'destroy'])
            ->middleware('throttle:mutations')
            ->where('sku', '[A-Za-z0-9][A-Za-z0-9_-]{2,39}')
            ->name('pembelian.destroy');
    });

    // Laporan Otomatis & Export Excel / PDF (Area Manager, Store Leader)
    Route::middleware('role:Area Manager,Store Leader')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])
            ->middleware('throttle:exports')
            ->name('laporan.exportExcel');
        Route::get('/laporan/pdf', [LaporanController::class, 'exportPdf'])
            ->middleware('throttle:exports')
            ->name('laporan.exportPdf');
        Route::get('/laporan/pdf/{code}', [LaporanController::class, 'exportSinglePdf'])
            ->middleware('throttle:exports')
            ->where('code', '[A-Za-z0-9][A-Za-z0-9_-]{2,63}')
            ->name('laporan.singlePdf');
    });
});
