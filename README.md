# Sistem Kasir Point of Sale (POS)

Aplikasi web **Point of Sale (POS)** modern untuk operasional toko retail dan UMKM, dibangun menggunakan **Laravel 12**, **Livewire**, **Alpine.js**, **Tailwind CSS**, dan **MySQL**.

Aplikasi ini dirancang untuk kebutuhan operasional nyata dengan fokus pada kecepatan transaksi kasir, konsistensi stok otomatis melalui pencatatan pergerakan stok, keamanan transaksi (*database transaction*, *row-level locking*, dan *idempotency*), serta laporan penjualan dan estimasi laba kotor berbasis data historis.

---

## Fitur Utama

### 1. Autentikasi & Hak Akses Berbasis Role
- Login menggunakan **email atau username** dengan *rate limiting* dan regenerasi sesi.
- Dua role utama dengan proteksi middleware & policy di backend:
  - **Administrator**: Akses penuh ke Dashboard, Produk, Kategori, Stok, Seluruh Riwayat Transaksi, Laporan Penjualan & Keuntungan, Pengguna, Pengaturan Toko, serta Kasir POS.
  - **Kasir**: Akses ke halaman Kasir POS, Riwayat Transaksi miliknya sendiri, dan Cetak Struk miliknya.

### 2. Dashboard Administrator
- Ringkasan metrik aktual dari database: **Omzet Penjualan**, **Estimasi Laba Kotor**, **Total Transaksi**, **Total Produk Aktif**, dan **Total Kategori**.
- Grafik penjualan harian, daftar produk terlaris, daftar produk stok menipis, dan transaksi terbaru.
- Filter periode: Hari Ini, Kemarin, 7 Hari Terakhir, 30 Hari Terakhir, Bulan Ini, dan Rentang Tanggal Khusus.

### 3. Master Data (Kategori, Produk & Stok)
- **Manajemen Kategori**: Tambah, edit, cari, dan hapus kategori (terproteksi apabila kategori masih memiliki produk).
- **Manajemen Produk**: CRUD produk lengkap dengan SKU unik, barcode unik, harga modal, harga jual, stok, stok minimum, satuan, status aktif/nonaktif, upload gambar, serta *soft delete* untuk menjaga integritas transaksi historis.
- **Manajemen Stok**: Pencatatan stok masuk (`IN`), stok keluar (`OUT`), dan penyesuaian fisik (`ADJUSTMENT`) melalui `StockService` dengan `lockForUpdate()`, notifikasi stok menipis, serta audit log pada tabel `stock_movements`.

### 4. Modul Kasir Point of Sale (POS)
- **Split-Screen Layout**: Katalog produk di sebelah kiri dan keranjang + pembayaran di sebelah kanan (responsif untuk desktop, tablet, dan mobile).
- **Interaksi Real-Time (Alpine.js + Livewire)**: Perubahan kuantitas, kalkulasi subtotal, diskon, pajak otomatis (opsional dari Pengaturan Toko), grand total, dan kembalian dihitung instan di browser sebelum diverifikasi ulang di server.
- **Dukungan Barcode Scanner**: Mendukung scanner USB (keyboard wedge + Enter) maupun input manual.
- **Metode Pembayaran**: Tunai (`cash`), QRIS (`qris`), dan Transfer Bank (`transfer`).
- **Keyboard Shortcuts**:
  - `F2` — Fokus pencarian produk
  - `F3` — Fokus input scan barcode
  - `F4` — Fokus nominal uang diterima
  - `F8` — Proses pembayaran
  - `ESC` — Tutup modal sukses transaksi
  - `Delete` — Hapus item terpilih di keranjang

### 5. Transaction Engine & Riwayat Transaksi
- Checkout diproses atomik melalui `TransactionService::checkout()` di dalam `DB::transaction()` dengan `lockForUpdate()` terurut berdasarkan ID produk untuk mencegah stok negatif dan *race condition*.
- **Idempotency Protection**: Setiap sesi keranjang memiliki `checkout_token` unik untuk mencegah transaksi ganda akibat *double click*.
- **Snapshot Historis**: Menyimpan snapshot `product_name`, `sku`, `purchase_price`, dan `price_at_sale` pada `transaction_details`.
- **Pembatalan Transaksi**: Admin dapat membatalkan transaksi selesai dengan alasan wajib; stok dikembalikan otomatis melalui `StockMovement` bertipe `RETURN`.

### 6. Laporan Penjualan, Laba Kotor & Cetak Struk
- Laporan harian, mingguan, bulanan, dan rentang tanggal khusus.
- Perhitungan estimasi laba kotor menggunakan snapshot harga modal historis:
  $$\text{Laba Kotor} = \text{Penjualan Bersih} - \text{Total Harga Modal Barang Terjual}$$
- **Export & Print**: Print laporan langsung dari browser, Export **PDF** (`barryvdh/laravel-dompdf`), dan Export **Excel `.xlsx`** (`shuchkin/simplexlsxgen`).
- **Cetak Struk Thermal**: Mendukung ukuran kertas **58 mm** dan **80 mm** melalui CSS `@page` & `@media print`.

---

## Tech Stack

| Komponen | Teknologi |
| --- | --- |
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Livewire, Alpine.js, Tailwind CSS v4 |
| Build Tool | Vite |
| Database | MySQL |
| Export PDF | `barryvdh/laravel-dompdf` |
| Export Excel | `shuchkin/simplexlsxgen` |
| Testing | PHPUnit |

---

## Struktur Modul Utama

```text
app/
├── Enums/              # UserRole, PaymentMethod, TransactionStatus, StockMovementType
├── Http/
│   ├── Controllers/    # ReportExportController (Receipt, PDF, Excel)
│   └── Middleware/     # EnsureUserHasRole
├── Livewire/
│   ├── Auth/           # Login
│   ├── Categories/     # CategoryIndex
│   ├── Dashboard/      # DashboardIndex
│   ├── Pos/            # Cashier
│   ├── Products/       # ProductIndex
│   ├── Reports/        # SalesReport
│   ├── Settings/       # StoreSettingIndex
│   ├── Stock/          # StockIndex
│   ├── Transactions/   # TransactionHistory
│   └── Users/          # UserIndex
├── Models/             # User, Category, Product, Transaction, TransactionDetail, StockMovement, StoreSetting
├── Policies/           # TransactionPolicy
└── Services/           # TransactionService, StockService, ReportService
```

---

## Instalasi & Menjalankan Aplikasi

1. **Pasang dependensi PHP & Node.js**:
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi Environment**:
   Salin `.env.example` menjadi `.env` (jika belum ada) dan sesuaikan koneksi MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kasir-pos
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Generate Key, Storage Link, Migrasi & Seeder**:
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   ```

4. **Build Aset Frontend & Jalankan Server**:
   ```bash
   npm run build
   php artisan serve
   ```
   *(Di Windows PowerShell dengan kebijakan eksekusi script terbatas, gunakan `npm.cmd run build` atau `npm.cmd run dev`.)*

---

## Akun Awal (Seeder)

| Role | Email | Username | Password |
| --- | --- | --- | --- |
| Administrator | `admin@kasirpos.test` | `admin` | `password` |
| Kasir | `kasir@kasirpos.test` | `kasir` | `password` |

> Segera ubah kata sandi default sebelum digunakan di lingkungan produksi.

---

## Pengujian Otomatis

Jalankan seluruh *automated test* menggunakan PHPUnit (SQLite `:memory:`):

```bash
php artisan test
```

Cakupan pengujian meliputi:
- Autentikasi (login email/username, gagal login, akun nonaktif, logout, proteksi role).
- Manajemen produk (CRUD, validasi harga/SKU/barcode, *soft delete* produk yang sudah dipakai transaksi).
- POS & Checkout (scan barcode, kalkulasi, pengurangan stok, snapshot harga, *idempotency/double submission*, *rollback* saat gagal, *concurrency* stok terbatas, serta pembatalan transaksi).
- Laporan & Struk (perhitungan laba kotor berbasis snapshot historis, otorisasi cetak struk, serta export PDF & Excel).
