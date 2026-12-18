# MASTER PROJECT BLUEPRINT

# SISTEM KASIR POINT OF SALE (POS)

### Laravel 12 | Livewire 3 | Alpine.js | Tailwind CSS | MySQL

---

# 1. IDENTITAS DAN VISI PROYEK

## 1.1 Deskripsi

Bangun aplikasi web Point of Sale (POS) modern untuk operasional toko retail dan UMKM.

Aplikasi harus memiliki sistem transaksi kasir yang cepat, pengelolaan produk dan stok otomatis, laporan penjualan, serta dashboard administrator.

Aplikasi dirancang agar dapat digunakan secara langsung untuk operasional bisnis, bukan hanya sebagai prototype atau tampilan demonstrasi.

## 1.2 Tujuan Utama

1. Mempercepat proses transaksi kasir.
2. Mengurangi kesalahan pencatatan transaksi.
3. Mengelola stok produk secara otomatis.
4. Menyediakan informasi penjualan secara akurat.
5. Menampilkan laporan omzet dan keuntungan.
6. Memiliki antarmuka modern, profesional, dan responsif.
7. Menjaga keamanan dan konsistensi data.
8. Memudahkan pengembangan fitur pada masa mendatang.

## 1.3 Prinsip Pengembangan

- Production-oriented: fitur harus berfungsi, bukan sekadar tampilan.
- Real-time interaction: interaksi tanpa reload halaman penuh.
- Secure by design: keamanan diterapkan sejak awal.
- Database consistency: data transaksi dan stok harus konsisten.
- Modular architecture: kode terpisah berdasarkan tanggung jawab.
- Maintainable: mudah diperbaiki dan dikembangkan.
- Responsive: mendukung desktop, tablet, dan smartphone.

---

# 2. TECH STACK DAN LINGKUNGAN PENGEMBANGAN

| Komponen        | Teknologi              |
| --------------- | ---------------------- |
| Backend         | Laravel 12             |
| PHP             | PHP 8.2+               |
| Frontend        | Livewire 3             |
| Reactive UI     | Alpine.js              |
| CSS             | Tailwind CSS           |
| Build Tool      | Vite                   |
| Database        | MySQL                  |
| ORM             | Eloquent               |
| Icons           | Lucide Icons           |
| Authentication  | Laravel Authentication |
| Local Server    | Laragon                |
| Package Manager | Composer + NPM         |

## 2.1 Local Development

URL aplikasi:

- http://kasir-pos.test
- http://127.0.0.1:8000

Perintah development:

```bash
php artisan serve
npm run dev
```

Pastikan konfigurasi `.env`, koneksi MySQL, dan Vite berjalan dengan benar.

Jangan mengasumsikan seluruh dependensi sudah terpasang. Periksa kondisi project terlebih dahulu.

## 2.2 Konvensi Teknologi

- Gunakan Livewire 3 untuk interaksi frontend-backend.
- Gunakan Alpine.js untuk interaksi lokal di browser.
- Gunakan Tailwind CSS untuk styling.
- Gunakan Eloquent ORM untuk database.
- Gunakan Laravel Validation untuk validasi.
- Gunakan Service Layer untuk logika bisnis.
- Gunakan Laravel Policies dan Middleware untuk authorization.
- Hindari penambahan library yang tidak diperlukan.

---

# 3. ROLE DAN HAK AKSES

Sistem memiliki dua role utama.

## 3.1 Administrator

Administrator memiliki akses:

- Dashboard.
- Manajemen produk.
- Manajemen kategori.
- Manajemen stok.
- Manajemen pengguna.
- Seluruh riwayat transaksi.
- Laporan penjualan.
- Laporan keuntungan.
- Pengaturan toko.

## 3.2 Kasir

Kasir memiliki akses:

- Halaman POS.
- Pencarian produk.
- Scan barcode.
- Keranjang belanja.
- Proses pembayaran.
- Riwayat transaksi miliknya.
- Cetak struk.

## 3.3 Aturan Authorization

- Administrator dapat mengakses seluruh modul administratif.
- Kasir tidak boleh mengakses dashboard administratif.
- Kasir tidak boleh mengubah harga produk.
- Kasir tidak boleh mengelola pengguna.
- Kasir hanya dapat melihat transaksi yang diizinkan.
- Setiap tindakan harus divalidasi di backend.

Jangan hanya menyembunyikan menu berdasarkan role. Terapkan middleware atau policy pada route dan tindakan backend.

---

# 4. MODUL APLIKASI

## 4.1 Authentication

Fitur:

- Login menggunakan email atau username.
- Password hashing.
- Logout.
- Session management.
- Role-based access.
- Rate limiting.
- Validasi login.
- Pesan kesalahan berbahasa Indonesia.

## 4.2 Dashboard Administrator

Tampilkan ringkasan:

1. Omzet hari ini.
2. Total transaksi hari ini.
3. Total produk.
4. Total kategori.
5. Estimasi keuntungan kotor.
6. Produk terlaris.
7. Produk stok menipis.
8. Grafik penjualan.
9. Transaksi terbaru.

Filter laporan dashboard:

- Hari ini.
- Kemarin.
- 7 hari terakhir.
- 30 hari terakhir.
- Bulan ini.
- Rentang tanggal khusus.

Semua angka harus berasal dari database aktual.

## 4.3 Manajemen Produk

Fitur:

- Tambah produk.
- Edit produk.
- Hapus atau nonaktifkan produk.
- Detail produk.
- Pencarian real-time.
- Filter kategori.
- Filter stok.
- Upload gambar.
- Pengaturan SKU.
- Pengaturan barcode.
- Harga modal.
- Harga jual.
- Jumlah stok.
- Stok minimum.
- Satuan produk.
- Status aktif/nonaktif.

Informasi produk:

- ID.
- Kategori.
- SKU.
- Barcode.
- Nama produk.
- Deskripsi.
- Harga modal.
- Harga jual.
- Stok.
- Stok minimum.
- Satuan.
- Gambar.
- Status.

Validasi:

- SKU harus unik.
- Barcode harus unik jika diisi.
- Harga tidak boleh negatif.
- Stok tidak boleh negatif.
- Produk yang telah digunakan dalam transaksi tidak boleh dihapus permanen secara sembarangan.

## 4.4 Manajemen Kategori

Fitur:

- Tambah kategori.
- Edit kategori.
- Hapus kategori.
- Pencarian kategori.
- Validasi kategori duplikat.
- Relasi kategori dengan produk.

## 4.5 Manajemen Stok

Fitur:

- Stok masuk.
- Stok keluar.
- Penyesuaian stok.
- Riwayat pergerakan stok.
- Informasi stok minimum.
- Notifikasi stok menipis.

Setiap perubahan stok harus dicatat dengan informasi:

- Produk.
- Jenis perubahan.
- Jumlah perubahan.
- Stok sebelum.
- Stok sesudah.
- Pengguna yang melakukan perubahan.
- Keterangan.
- Waktu perubahan.

Jangan mengubah stok tanpa mencatat riwayat pergerakannya.

---

# 5. MODUL POINT OF SALE (POS)

Modul POS merupakan fitur utama aplikasi.

## 5.1 Desain Layout

Gunakan split-screen layout.

### Panel Kiri: Katalog Produk

- Search bar.
- Input barcode.
- Filter kategori.
- Daftar produk.
- Gambar produk.
- Nama produk.
- Harga produk.
- Informasi stok.
- Tombol tambah ke keranjang.

### Panel Kanan: Keranjang dan Pembayaran

- Daftar produk terpilih.
- Harga satuan.
- Jumlah produk.
- Subtotal.
- Tombol tambah kuantitas.
- Tombol kurang kuantitas.
- Tombol hapus produk.
- Input diskon.
- Input pajak jika diaktifkan.
- Total pembayaran.
- Nominal uang diterima.
- Kembalian.
- Tombol proses pembayaran.

## 5.2 Fitur POS

1. Pencarian berdasarkan nama produk.
2. Pencarian berdasarkan SKU.
3. Scan barcode.
4. Tambah produk ke keranjang.
5. Ubah jumlah produk.
6. Hapus produk.
7. Validasi stok.
8. Kalkulasi subtotal otomatis.
9. Kalkulasi diskon otomatis.
10. Kalkulasi pajak sesuai konfigurasi.
11. Kalkulasi grand total.
12. Kalkulasi kembalian.
13. Konfirmasi pembayaran.
14. Simpan transaksi.
15. Cetak struk.

## 5.3 Sistem Barcode

Dukung barcode scanner USB yang bekerja sebagai keyboard input.

Ketentuan:

- Fokus input barcode.
- Baca kode yang masuk.
- Proses kode setelah scanner mengirim Enter.
- Cari produk berdasarkan barcode.
- Tambahkan produk secara otomatis ke keranjang.
- Tampilkan notifikasi jika barcode tidak ditemukan.
- Cegah penambahan produk apabila stok tidak mencukupi.

Sediakan juga pencarian manual jika scanner tidak tersedia.

## 5.4 Real-Time Interaction

Gunakan kombinasi Alpine.js dan Livewire.

Alpine.js menangani:

- Perubahan kuantitas lokal.
- Kalkulasi subtotal.
- Kalkulasi total sementara.
- Kalkulasi kembalian.
- Interaksi modal.
- Keyboard shortcuts.
- Perubahan tampilan keranjang.

Livewire menangani:

- Pencarian produk dari database.
- Sinkronisasi data yang diperlukan.
- Validasi backend.
- Pengambilan data produk.
- Proses checkout.
- Penyimpanan transaksi.

Hindari mengirim request ke server untuk setiap perubahan kecil yang dapat dihitung di browser.

Jangan mengklaim aplikasi sepenuhnya bebas request HTTP. Livewire tetap menggunakan komunikasi HTTP untuk interaksi server.

## 5.5 Keyboard Shortcuts

| Shortcut | Fungsi                 |
| -------- | ---------------------- |
| F2       | Fokus pencarian produk |
| F3       | Fokus barcode          |
| F4       | Fokus pembayaran       |
| F8       | Proses pembayaran      |
| ESC      | Tutup modal            |
| Delete   | Hapus item terpilih    |

Pastikan shortcut tidak mengganggu pengguna yang sedang mengetik pada input.

## 5.6 Perhitungan Transaksi

Subtotal:

subtotal = harga jual × kuantitas

Grand Total:

grand_total = subtotal - diskon + pajak

Kembalian:

change_amount = paid_amount - grand_total

Ketentuan:

- Pembayaran tidak boleh kurang dari grand total.
- Kuantitas harus lebih dari nol.
- Produk harus aktif.
- Stok harus mencukupi.
- Harga harus diambil ulang dari database saat checkout.
- Total harus dihitung ulang di backend.
- Diskon dan pajak harus divalidasi.
- Gunakan aturan pembulatan yang konsisten.

Semua nilai uang disimpan menggunakan tipe data integer rupiah atau DECIMAL sesuai kebutuhan, bukan floating point.

---

# 6. TRANSACTION SERVICE DAN CHECKOUT ENGINE

Buat file:

app/Services/TransactionService.php

Service ini menjadi pusat proses transaksi.

Tanggung jawab:

- Validasi produk.
- Validasi harga.
- Validasi stok.
- Kalkulasi transaksi.
- Pembuatan invoice.
- Penyimpanan transaksi.
- Penyimpanan detail transaksi.
- Pengurangan stok.
- Pencatatan stock movement.
- Pencegahan transaksi ganda.

## 6.1 Alur Checkout

1. Kasir menambahkan produk ke keranjang.
2. Kasir menentukan jumlah produk.
3. Sistem menghitung total sementara.
4. Kasir memasukkan pembayaran.
5. Sistem memvalidasi pembayaran.
6. Kasir menekan tombol checkout.
7. Frontend mengirim data transaksi ke backend.
8. Backend memvalidasi seluruh input.
9. Backend mengambil ulang produk dari database.
10. Backend melakukan database transaction.
11. Backend mengunci baris stok menggunakan `lockForUpdate()`.
12. Backend memeriksa ulang ketersediaan stok.
13. Backend menghitung ulang harga dan total.
14. Backend membuat invoice.
15. Backend menyimpan transaksi.
16. Backend menyimpan detail transaksi.
17. Backend mengurangi stok.
18. Backend mencatat stock movement.
19. Database melakukan commit.
20. Sistem menampilkan transaksi berhasil.
21. Sistem menyediakan cetak struk.

## 6.2 Database Transaction

Wajib menggunakan:

```php
DB::transaction(function () {
    // Validasi dan simpan transaksi.
});
```

Gunakan:

```php
Product::query()
    ->whereIn('id', $productIds)
    ->orderBy('id')
    ->lockForUpdate()
    ->get();
```

Pastikan penguncian dilakukan dalam transaksi database.

Gunakan urutan penguncian produk yang konsisten untuk mengurangi risiko deadlock.

Jika proses gagal, seluruh perubahan harus di-rollback.

## 6.3 Idempotency Protection

Gunakan checkout token unik.

Tujuan:

- Mencegah double click.
- Mencegah transaksi ganda.
- Mencegah duplikasi saat request diulang.
- Menangani retry request secara aman.

Buat unique constraint pada checkout token.

## 6.4 Aturan Pembatalan Transaksi

Transaksi yang sudah selesai tidak boleh diedit atau dihapus secara langsung.

Jika pembatalan diaktifkan:

- Wajib mencatat alasan pembatalan.
- Wajib mencatat pengguna yang membatalkan.
- Kembalikan stok melalui stock movement.
- Catat waktu pembatalan.
- Jangan menghapus riwayat transaksi.

---

# 7. STRUKTUR DATABASE

Gunakan Laravel Migration.

## 7.1 users

- id
- name
- username (unique)
- email (unique)
- password
- role
- is_active
- timestamps

Role:

- admin
- kasir

## 7.2 categories

- id
- name
- slug (unique)
- description (nullable)
- timestamps

## 7.3 products

- id
- category_id
- sku (unique)
- barcode (unique, nullable)
- name
- description (nullable)
- purchase_price
- selling_price
- stock
- minimum_stock
- unit
- image (nullable)
- is_active
- timestamps
- soft deletes

## 7.4 transactions

- id
- invoice_number (unique)
- checkout_token (unique)
- user_id
- subtotal
- discount
- tax
- grand_total
- paid_amount
- change_amount
- payment_method
- status
- transaction_date
- timestamps

Metode pembayaran:

- cash
- qris
- transfer

Status transaksi:

- completed
- cancelled

## 7.5 transaction_details

- id
- transaction_id
- product_id (nullable jika produk dihapus secara logis)
- product_name
- sku
- quantity
- purchase_price
- price_at_sale
- subtotal
- timestamps

Simpan snapshot nama, SKU, harga modal, dan harga jual pada saat transaksi.

## 7.6 stock_movements

- id
- product_id
- user_id
- transaction_id (nullable)
- type
- quantity
- stock_before
- stock_after
- description
- timestamps

Jenis:

- IN
- OUT
- ADJUSTMENT
- RETURN

## 7.7 Aturan Database

- Gunakan foreign key.
- Gunakan index pada kolom pencarian.
- Gunakan unique constraint.
- Gunakan tipe data yang sesuai.
- Hindari menyimpan data yang dapat dihitung ulang tanpa kebutuhan.
- Jangan menghapus data historis transaksi.
- Pastikan relasi Eloquent didefinisikan dengan benar.

---

# 8. STRUKTUR FOLDER

Ikuti struktur modular Laravel berikut:

```text
app/
├── Enums/
│   ├── UserRole.php
│   ├── PaymentMethod.php
│   ├── TransactionStatus.php
│   └── StockMovementType.php
│
├── Livewire/
│   ├── Auth/
│   │   └── Login.php
│   ├── Dashboard/
│   │   └── DashboardIndex.php
│   ├── Pos/
│   │   └── Cashier.php
│   ├── Products/
│   │   └── ProductIndex.php
│   ├── Categories/
│   │   └── CategoryIndex.php
│   ├── Stock/
│   │   └── StockIndex.php
│   ├── Transactions/
│   │   └── TransactionHistory.php
│   ├── Users/
│   │   └── UserIndex.php
│   └── Reports/
│       └── SalesReport.php
│
├── Models/
│   ├── User.php
│   ├── Category.php
│   ├── Product.php
│   ├── Transaction.php
│   ├── TransactionDetail.php
│   └── StockMovement.php
│
├── Services/
│   ├── TransactionService.php
│   └── StockService.php
│
├── Policies/
│
resources/
├── views/
│   ├── components/
│   │   └── layouts/
│   │       ├── app.blade.php
│   │       └── pos.blade.php
│   ├── livewire/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── pos/
│   │   ├── products/
│   │   ├── categories/
│   │   ├── stock/
│   │   ├── transactions/
│   │   ├── users/
│   │   └── reports/
│   └── prints/
│       └── receipt.blade.php
│
database/
├── migrations/
├── seeders/
└── factories/

routes/
└── web.php

tests/
├── Feature/
└── Unit/
```

Boleh menambahkan folder atau file apabila diperlukan, tetapi jangan menggabungkan seluruh logika ke dalam satu komponen.

---

# 9. DESIGN SYSTEM DAN UI/UX

Buat desain aplikasi yang modern, profesional, minimalis, dan konsisten.

## 9.1 Visual Style

Gunakan pendekatan:

- Modern SaaS Dashboard.
- Clean UI.
- Minimalist.
- Professional.
- Soft shadows.
- Rounded corners.
- Consistent spacing.
- Clear typography.
- Subtle animations.

## 9.2 Color Palette

- Primary: Indigo / Blue.
- Background: Slate 50.
- Card: White.
- Text Primary: Slate 800.
- Text Secondary: Slate 500.
- Success: Green.
- Warning: Amber.
- Danger: Red.

## 9.3 Administrator Layout

Sidebar:

- Dashboard.
- Produk.
- Kategori.
- Stok.
- Transaksi.
- Laporan.
- Pengguna.
- Pengaturan.

Topbar:

- Nama pengguna.
- Role.
- Notifikasi.
- Profil.
- Logout.

## 9.4 POS Layout

Halaman kasir harus memiliki layout khusus tanpa sidebar administrator.

Prioritaskan:

- Ruang kerja luas.
- Search bar mudah ditemukan.
- Katalog produk jelas.
- Keranjang selalu mudah diakses.
- Tombol pembayaran besar.
- Informasi total mudah dibaca.
- Navigasi keyboard.
- Tidak ada elemen dekoratif yang mengganggu proses kasir.

## 9.5 Responsive

Desktop:

- Split-screen.

Tablet:

- Layout adaptif.

Mobile:

- Layout bertumpuk.
- Keranjang mudah dibuka.
- Tombol tetap mudah dijangkau.

Pastikan tidak terjadi horizontal overflow.

## 9.6 UI State

Setiap komponen harus memiliki:

- Loading state.
- Empty state.
- Success notification.
- Error notification.
- Validation message.
- Confirmation dialog.

Gunakan Bahasa Indonesia untuk seluruh pesan pengguna.

---

# 10. RIWAYAT TRANSAKSI

Fitur:

- Daftar transaksi.
- Pencarian invoice.
- Filter tanggal.
- Filter kasir.
- Filter metode pembayaran.
- Filter status.
- Detail transaksi.
- Detail produk yang dibeli.
- Total pembayaran.
- Nominal bayar.
- Kembalian.
- Cetak ulang struk.

Administrator dapat melihat seluruh transaksi.

Kasir hanya dapat melihat transaksi miliknya, kecuali terdapat izin khusus.

---

# 11. LAPORAN PENJUALAN DAN KEUNTUNGAN

Fitur laporan:

1. Penjualan harian.
2. Penjualan mingguan.
3. Penjualan bulanan.
4. Penjualan berdasarkan rentang tanggal.
5. Total omzet.
6. Jumlah transaksi.
7. Total produk terjual.
8. Produk terlaris.
9. Metode pembayaran.
10. Estimasi laba kotor.

Tambahkan:

- Grafik penjualan.
- Print laporan.
- Export PDF.
- Export Excel.

Rumus laba kotor:

laba_kotor = total_penjualan_bersih - total_harga_modal_barang_terjual

Gunakan snapshot purchase_price dari transaction_details.

Jangan menggunakan harga modal produk saat ini untuk menghitung keuntungan transaksi historis.

Jangan menyebut laba kotor sebagai laba bersih karena belum tentu memperhitungkan biaya operasional, pajak, dan biaya lainnya.

---

# 12. CETAK STRUK

File:

resources/views/prints/receipt.blade.php

Dukungan:

- Thermal 58 mm.
- Thermal 80 mm.

Isi struk:

- Nama toko.
- Alamat.
- Nomor invoice.
- Tanggal transaksi.
- Nama kasir.
- Daftar produk.
- Harga satuan.
- Kuantitas.
- Subtotal.
- Diskon.
- Pajak.
- Grand total.
- Uang diterima.
- Kembalian.
- Pesan penutup.

Gunakan CSS khusus print.

Sediakan fitur cetak ulang struk.

Pastikan ukuran dan margin dapat disesuaikan untuk printer thermal.

---

# 13. KEAMANAN APLIKASI

Wajib menerapkan:

1. Password hashing Laravel.
2. CSRF protection.
3. Backend validation.
4. Authorization.
5. Middleware role.
6. Rate limiting.
7. SQL injection prevention.
8. Mass assignment protection.
9. Secure file upload.
10. Database transaction.
11. Row-level locking.
12. Idempotency protection.
13. Session security.
14. Environment variable.
15. Error handling.

Ketentuan tambahan:

- Jangan menyimpan password dalam bentuk teks biasa.
- Jangan mempercayai harga dari frontend.
- Jangan mempercayai total dari frontend.
- Jangan mempercayai role dari request pengguna.
- Jangan memperbolehkan stok negatif.
- Jangan menampilkan SQL error kepada pengguna.
- Jangan menyimpan secret key di repository.
- Jangan menghapus data transaksi historis.

---

# 14. PERFORMANCE DAN OPTIMIZATION

Optimalkan sistem agar tetap stabil ketika digunakan beberapa kasir secara bersamaan.

Terapkan:

- Database indexing.
- Eager loading.
- Pagination.
- Query optimization.
- Debounce pada pencarian produk.
- Lazy loading gambar jika diperlukan.
- Cache untuk data yang jarang berubah.
- Hindari request berlebihan.
- Hindari N+1 query.
- Gunakan transaksi database secara tepat.
- Gunakan row-level locking pada proses checkout.

Jangan menggunakan cache untuk menggantikan validasi stok aktual saat checkout.

---

# 15. TESTING

Buat pengujian menggunakan PHPUnit atau Pest sesuai konfigurasi project.

## 15.1 Authentication Test

- Login berhasil.
- Login gagal.
- Logout.
- Akses berdasarkan role.
- Session pengguna.

## 15.2 Product Test

- Tambah produk.
- Edit produk.
- Hapus/nonaktifkan produk.
- Validasi harga.
- Validasi SKU.
- Validasi barcode.

## 15.3 POS Test

- Pencarian produk.
- Tambah keranjang.
- Update kuantitas.
- Hapus item.
- Validasi stok.
- Perhitungan total.
- Validasi pembayaran.

## 15.4 Checkout Test

- Checkout berhasil.
- Checkout gagal.
- Stok berkurang.
- Detail transaksi tersimpan.
- Invoice unik.
- Double submission.
- Idempotency.
- Rollback ketika terjadi error.

## 15.5 Concurrency Test

Uji kondisi ketika dua kasir mencoba membeli produk dengan stok terbatas secara bersamaan.

Pastikan stok tidak menjadi negatif dan jumlah barang yang terjual tidak melebihi stok tersedia.

## 15.6 Reporting Test

- Total omzet.
- Total transaksi.
- Total produk terjual.
- Laba kotor.
- Filter periode.

---

# 16. ATURAN WAJIB PENGEMBANGAN

Antigravity harus mematuhi seluruh aturan berikut:

1. Seluruh antarmuka menggunakan Bahasa Indonesia.
2. Seluruh kode mengikuti standar Laravel.
3. Gunakan PHP modern dengan typed properties dan return types jika sesuai.
4. Gunakan Eloquent ORM.
5. Pisahkan logika bisnis ke Service Layer.
6. Gunakan database migration.
7. Jangan menaruh seluruh logika di Livewire component.
8. Jangan membuat fitur yang hanya berupa tampilan statis.
9. Jangan menggunakan data dummy pada fitur produksi.
10. Pastikan setiap tombol berfungsi.
11. Pastikan setiap form memiliki validasi.
12. Pastikan setiap halaman memiliki authorization.
13. Pastikan setiap perubahan database aman.
14. Pertahankan konsistensi desain.
15. Jalankan testing setelah implementasi.
16. Perbaiki error sebelum menyelesaikan tugas.
17. Dokumentasikan perubahan penting.
18. Jangan mengubah stack teknologi tanpa alasan dan persetujuan.

## 16.1 Aturan Terminal

Boleh menjalankan perintah pengembangan yang diperlukan, seperti:

- composer install
- composer require
- npm install
- npm run build
- php artisan make:model
- php artisan make:livewire
- php artisan make:migration
- php artisan migrate (setelah memeriksa target database dan perubahan migration)

DILARANG menjalankan perintah destruktif tanpa izin eksplisit:

- php artisan migrate:fresh
- php artisan db:wipe
- Menghapus database.
- Menghapus tabel yang sudah memiliki data.
- Menimpa file konfigurasi penting tanpa backup atau persetujuan.

Jangan pernah mengasumsikan database lokal boleh dihapus.

---

# 17. INSTRUKSI EKSEKUSI OTOMATIS UNTUK ANTIGRAVITY

## TUJUAN

Bangun seluruh aplikasi POS sesuai blueprint ini sampai semua modul inti berfungsi dan terintegrasi.

Jangan berhenti hanya pada analisis atau pembuatan UI.

Lakukan implementasi, pengujian, dan perbaikan secara mandiri selama masih dalam ruang lingkup blueprint dan tidak membutuhkan tindakan destruktif atau keputusan bisnis yang belum ditentukan.

## URUTAN EKSEKUSI

### TAHAP 1 — PROJECT AUDIT

- Periksa struktur project.
- Periksa versi PHP.
- Periksa Laravel.
- Periksa Composer.
- Periksa Node.js dan NPM.
- Periksa Livewire.
- Periksa Tailwind.
- Periksa konfigurasi MySQL.
- Periksa file `.env`.
- Identifikasi dependensi yang belum tersedia.

Jangan menimpa project yang sudah ada.

### TAHAP 2 — FOUNDATION

- Siapkan dependensi.
- Konfigurasi database.
- Buat struktur aplikasi.
- Buat migration.
- Buat model dan relasi.
- Buat seeder.
- Implementasikan autentikasi.
- Implementasikan role dan authorization.
- Buat layout administrator.
- Buat layout kasir.

### TAHAP 3 — MASTER DATA

- Implementasikan kategori.
- Implementasikan produk.
- Implementasikan upload gambar.
- Implementasikan pencarian.
- Implementasikan filter.
- Implementasikan manajemen stok.

### TAHAP 4 — POS

- Implementasikan katalog produk.
- Implementasikan pencarian.
- Implementasikan barcode.
- Implementasikan keranjang.
- Implementasikan kalkulasi.
- Implementasikan keyboard shortcuts.
- Implementasikan pembayaran.

### TAHAP 5 — TRANSACTION ENGINE

- Implementasikan TransactionService.
- Implementasikan database transaction.
- Implementasikan row locking.
- Implementasikan validasi stok.
- Implementasikan invoice.
- Implementasikan idempotency.
- Implementasikan stock movement.

### TAHAP 6 — TRANSACTION HISTORY

- Implementasikan riwayat.
- Implementasikan filter.
- Implementasikan detail transaksi.
- Implementasikan cetak ulang.

### TAHAP 7 — DASHBOARD DAN REPORT

- Implementasikan statistik.
- Implementasikan grafik.
- Implementasikan laporan.
- Implementasikan perhitungan keuntungan.
- Implementasikan export PDF dan Excel.

### TAHAP 8 — RECEIPT

- Implementasikan template struk.
- Optimalkan ukuran 58 mm.
- Optimalkan ukuran 80 mm.
- Uji browser printing.

### TAHAP 9 — FINAL TESTING

- Jalankan seluruh automated test.
- Jalankan build frontend.
- Periksa seluruh route.
- Periksa error log.
- Periksa authorization.
- Periksa konsistensi database.
- Periksa transaksi bersamaan.
- Periksa responsive layout.
- Perbaiki seluruh error yang ditemukan.

### TAHAP 10 — FINAL REPORT

Berikan laporan akhir yang mencakup:

1. Fitur yang berhasil dibuat.
2. File penting yang dibuat atau diubah.
3. Migration yang dijalankan.
4. Dependensi yang dipasang.
5. Hasil automated testing.
6. Hasil build frontend.
7. Konfigurasi database.
8. Akun administrator awal jika seeder dibuat.
9. Cara menjalankan aplikasi.
10. Fitur yang belum selesai beserta alasannya.

---

# 18. ATURAN AUTONOMOUS EXECUTION

Antigravity diberikan kewenangan untuk mengambil keputusan teknis yang masih berada dalam ruang lingkup blueprint.

Ketentuan:

- Jangan meminta konfirmasi untuk setiap pembuatan file.
- Jangan berhenti setelah membuat rencana.
- Jangan meminta persetujuan setiap kali menyelesaikan satu modul.
- Lanjutkan ke modul berikutnya setelah modul sebelumnya berhasil diuji.
- Jika menemukan error, analisis dan perbaiki terlebih dahulu.
- Jika ada dependensi yang kurang, periksa kompatibilitas sebelum memasangnya.
- Jika project sudah memiliki implementasi, evaluasi dan gunakan kembali jika layak.
- Jangan membuat duplikasi file atau fitur.
- Jika ada informasi bisnis yang belum ditentukan, gunakan konfigurasi yang aman dan fleksibel.
- Catat asumsi teknis yang digunakan.

Tetap WAJIB meminta persetujuan pengguna sebelum:

- Menghapus database.
- Menjalankan migration destruktif.
- Menghapus data penting.
- Mengganti konfigurasi penting yang berisiko merusak project.
- Melakukan tindakan yang tidak dapat dibatalkan.

Jangan mengklaim suatu fitur berhasil apabila belum diuji.

---

# 19. DEFINITION OF DONE

Proyek dinyatakan selesai apabila:

- Login dan role berjalan.
- Dashboard menampilkan data aktual.
- CRUD produk berfungsi.
- CRUD kategori berfungsi.
- Manajemen stok berfungsi.
- POS berfungsi.
- Barcode scanner dapat digunakan.
- Keranjang berjalan tanpa reload halaman penuh.
- Perhitungan transaksi akurat.
- Checkout berjalan aman.
- Stok otomatis berkurang.
- Tidak ada stok negatif.
- Transaksi ganda dapat dicegah.
- Riwayat transaksi berfungsi.
- Struk dapat dicetak.
- Laporan penjualan berfungsi.
- Laporan laba kotor berfungsi.
- Export laporan berfungsi.
- Responsive design berfungsi.
- Automated testing lulus sesuai cakupan yang dibuat.
- Frontend production build berhasil.

**TARGET AKHIR: Aplikasi Point of Sale berbasis Laravel 12 yang benar-benar berfungsi, aman, stabil, responsif, modular, dan siap digunakan untuk operasional toko retail maupun UMKM.**
