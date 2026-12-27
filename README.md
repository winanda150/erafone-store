# Erafone Admin - Sistem Manajemen Penjualan, Pembelian & IMEI (Laravel 13 + Firebase)

Aplikasi web operasional **PT Erafone Artha Retailindo** berbasis **Laravel 13**, **Tailwind CSS v4**, **Firebase Authentication**, dan **Cloud Firestore** (via REST API v1 tanpa perlu ekstensi `ext-grpc` / `ext-sodium`).

## Fitur Utama

1. **Autentikasi Terintegrasi Firebase Auth & Login Email/NIP**
   - Custom `FirestoreUserProvider` ([`app/Auth/FirestoreUserProvider.php`](app/Auth/FirestoreUserProvider.php)) mendukung login menggunakan Email atau NIP (`ERF-USR-001`) dengan verifikasi ke Firebase Authentication (`Identity Toolkit REST API`).
2. **Role-Based Access Control (RBAC 5 Jabatan)**
   - Middleware [`EnsureUserRole`](app/Http/Middleware/EnsureUserRole.php) dan [`TrackUserActivity`](app/Http/Middleware/TrackUserActivity.php) mengatur akses per jabatan (`Area Manager`, `Store Leader`, `ERO (Sales)`, `Cashier`, `Inventory`).
3. **Transaksi Atomik Firestore & Anti Double-Selling IMEI**
   - [`FirestoreClient`](app/Services/FirestoreClient.php) & [`FirestoreTransaction`](app/Services/FirestoreTransaction.php) mengelola transaksi pembelian stok PO, pencatatan penjualan POS, penguncian IMEI 15-digit agar unit tidak terjual ganda, dan logging aktivitas secara atomik.
4. **Laporan Otomatis, Grafik & Ekspor Excel/PDF**
   - Rekap otomatis Penjualan, Pembelian PO, Kerugian/Retur IMEI, dan Keuntungan Bersih (`7 Hari` & `30 Hari`), dilengkapi grafik Chart.js serta ekspor `.xlsx` (`spatie/simple-excel`) dan `.pdf` (`barryvdh/laravel-dompdf`).

## Command CLI yang Digunakan

```bash
# Install dependensi PHP & aset frontend
composer install
npm install
npm run build

# Seed data awal Erafone ke Cloud Firestore
php artisan erafone:seed --force

# Jalankan test suite & server lokal
php artisan test
php artisan serve
```

## Deploy (Vercel + Firebase)

Konfigurasi serverless tersedia di [`vercel.json`](vercel.json) dan [`api/index.php`](api/index.php). Pastikan environment variables berikut diset di Vercel:
- `APP_KEY`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `FIREBASE_PROJECT_ID`
- `FIREBASE_WEB_API_KEY`
- `FIREBASE_CREDENTIALS` (JSON atau Base64 service account)
