# Tunika Farm — Aplikasi Pemesanan & Pengelolaan Kebun Hidroponik

Tugas Besar Pengembangan Aplikasi Website (Laravel).
Mitra UMKM: **Tunika Farm**, penjual sayur hidroponik (selada keriting hijau dan pakcoy) dengan 14 meja produksi.

## Masalah yang diselesaikan

Dari wawancara dengan pemilik:

1. Pesanan masih masuk lewat WhatsApp, sehingga contact person kewalahan saat musim ramai.
2. Stok dihitung dengan estimasi (jumlah meja × rata-rata bobot) dan dicatat manual di Excel.
3. Pernah salah catat waktu pengiriman.
4. Pencatatan keuangan paling dibutuhkan: laporan baru direkap bulanan dan sering ada yang terlewat.

## Peran pengguna

| Aktor | Kebutuhan utama | Hak akses |
|---|---|---|
| **Pemilik** | Melihat laporan penjualan, laba, dan stok | Semua data, laporan keuangan + export, produk & harga, kelola pengguna |
| **Staf** | Mengurus pesanan, panen, dan pengeluaran harian | Pesanan, jadwal kirim, meja produksi, panen, pengeluaran, pelanggan |
| **Pembeli** (tanpa login) | Memesan sayur dan mengecek status | Katalog, form pesan, cek pesanan dengan kode + nomor WA |

Pemilik dan staf wajib login. Staf yang membuka halaman pemilik akan mendapat halaman **Akses ditolak (403)**,
karena dibatasi middleware `role:pemilik` (`app/Http/Middleware/RoleMiddleware.php`).

## Sepuluh fitur wajib

| No | Fitur | Di mana |
|---|---|---|
| 01 | Login dan manajemen sesi | `Auth/LoginController`, middleware `auth` dan `guest`, logout + regenerasi sesi |
| 02 | Dua peran dengan hak akses berbeda | Kolom `users.role`, `RoleMiddleware`, menu sidebar berbeda |
| 03 | CRUD minimal 3 data master | Produk, Pelanggan, Pengguna, Pengeluaran (+ Meja produksi) |
| 04 | Satu alur transaksi inti + status | Pesanan: Baru → Dikonfirmasi → Dikirim → Selesai (atau Ditolak / Dibatalkan), plus status bayar |
| 05 | Perhitungan otomatis | Total pesanan, stok berkurang saat konfirmasi dan kembali saat batal, stok bertambah saat panen, estimasi stok dari meja, laba = pemasukan − pengeluaran |
| 06 | Laporan + export CSV/PDF | `ReportController` (CSV dengan `fputcsv`, PDF dengan `barryvdh/laravel-dompdf`) |
| 07 | Pencarian, filter, urutan | Halaman Pesanan (cari, status, pembayaran, urutkan), Pengeluaran, Pelanggan |
| 08 | Validasi input & pesan error | Semua form; pesan Bahasa Indonesia di `lang/id/validation.php` |
| 09 | Dashboard ringkas | Dashboard berbeda untuk pemilik dan staf |
| 10 | Tampilan responsif | Bootstrap 5; sidebar berubah jadi menu geser di HP |

## Kebutuhan

- PHP **8.3** atau lebih baru (Laravel 13). Cek dengan `php -v`.
  XAMPP versi lama memakai PHP 8.2, jadi pakai XAMPP terbaru atau Laragon.
- Composer
- MySQL / MariaDB

Bootstrap dan font sudah disimpan di folder `public/`, jadi tampilan tidak bergantung pada internet kelas.
Tidak perlu `npm install`.

## Cara menjalankan

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Buat database kosong bernama `tunika_farm` di phpMyAdmin, lalu sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env` jika perlu.

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka http://localhost:8000

### Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pemilik | pemilik@tunika.id | pemilik123 |
| Staf | staf@tunika.id | staf123 |

Link **Login staf** ada di footer halaman pembeli.

> Nama pelanggan, harga, dan angka transaksi di seeder adalah **data contoh**.
> Ganti dengan data asli Tunika Farm di `database/seeders/DatabaseSeeder.php` sebelum demo.

### Tes otomatis

```bash
php artisan test
```

## Struktur database

```mermaid
erDiagram
    users ||--o{ harvests : mencatat
    users ||--o{ expenses : mencatat
    users ||--o{ activity_logs : melakukan
    customers ||--o{ orders : memesan
    orders ||--|{ order_items : berisi
    products ||--o{ order_items : dipesan
    products ||--o{ production_tables : ditanam_di
    products ||--o{ harvests : dipanen
    production_tables ||--o{ harvests : menghasilkan

    users { bigint id PK
        string name
        string email
        string password
        enum role "pemilik | staf" }
    products { bigint id PK
        string name
        int price_per_kg
        decimal stock_kg
        decimal min_stock_kg
        bool is_active }
    customers { bigint id PK
        string name
        enum type "Resto | Supplier | Broker | Lainnya"
        string whatsapp UK
        text address }
    production_tables { bigint id PK
        tinyint number UK
        enum status "kosong | semai | tanam | siap_panen"
        bigint product_id FK
        date planted_at }
    harvests { bigint id PK
        bigint production_table_id FK
        bigint product_id FK
        bigint user_id FK
        date harvested_at
        decimal weight_kg }
    orders { bigint id PK
        string code UK
        bigint customer_id FK
        date delivery_date
        enum status
        enum payment_status "belum | lunas"
        date paid_at
        enum source "website | whatsapp"
        bigint total }
    order_items { bigint id PK
        bigint order_id FK
        bigint product_id FK
        decimal qty_kg
        int price_per_kg
        bigint subtotal }
    expenses { bigint id PK
        date spent_at
        string category
        string description
        bigint amount
        bigint user_id FK }
    activity_logs { bigint id PK
        bigint user_id FK
        string actor
        string message }
```

Harga disimpan juga di `order_items.price_per_kg`, sehingga perubahan harga tidak mengubah total pesanan lama.

## Aturan bisnis

- Pengiriman hanya **Senin, Rabu, Jumat**.
- Jumlah pesanan **kelipatan 5 kg**, minimal 5 kg, tidak boleh melebihi stok.
- Pelanggan website dikenali dari nomor WhatsApp (format `+62`, `62`, dan `08` disamakan).
- Status hanya bisa maju sesuai urutan (`Order::allowedNextStatuses()`); tidak bisa lompat dari Baru ke Selesai.
- Konfirmasi pesanan mengecek stok dulu. Jika stok kurang, pesanan tidak bisa dikonfirmasi.
- Panen menambah stok sesuai bobot asli, lalu meja kembali berstatus Kosong.
- Pemasukan dihitung dari pesanan yang **lunas**, berdasarkan tanggal bayar.
- Rata-rata hasil satu meja: 30 kg (`Product::KG_PER_TABLE`).

## Peta file penting

```
app/
  Http/Controllers/
    Public/CatalogController.php      katalog + simpan pesanan pembeli
    Public/TrackOrderController.php   cek status pesanan
    Auth/LoginController.php          login / logout
    DashboardController.php           dashboard pemilik & staf
    OrderController.php               daftar, detail, ubah status, tandai lunas
    DeliveryScheduleController.php    jadwal kirim per hari
    ProductionTableController.php     14 meja produksi
    HarvestController.php             input panen
    ExpenseController.php             CRUD pengeluaran
    CustomerController.php            CRUD pelanggan
    ReportController.php              laporan + CSV + PDF (pemilik)
    ProductController.php             CRUD produk (pemilik)
    UserController.php                CRUD pengguna (pemilik)
  Http/Middleware/RoleMiddleware.php  pembatasan per peran
  Services/OrderService.php           logika pesanan & stok (dipakai pembeli dan staf)
  Models/                             Eloquent model + relasi
  helpers.php                         rupiah(), fmt_kg(), tgl()
database/migrations/                  struktur tabel
database/seeders/DatabaseSeeder.php   data awal + akun demo
resources/views/                      tampilan Blade
routes/web.php                        semua route
lang/id/validation.php                pesan validasi Bahasa Indonesia
```

## Urutan demo (10 menit)

1. Buka halaman pembeli, pesan selada 20 kg dan pakcoy 10 kg, catat kodenya.
2. Coba isi form salah (nomor WA asal, 7 kg) untuk menunjukkan validasi.
3. Cek status pesanan dengan kode + nomor WA.
4. Login sebagai **staf**: pesanan baru muncul di dashboard, konfirmasi, lihat stok berkurang.
5. Kirim → Selesai → Tandai lunas.
6. Input panen dari meja siap panen, lihat stok bertambah.
7. Coba buka `/admin/laporan` sebagai staf: Akses ditolak.
8. Login sebagai **pemilik**: omzet bertambah, buka laporan, export CSV dan PDF.

## Bahan latihan live code

Contoh perubahan kecil yang sering diminta penguji:

- **Tambah validasi**: minimal pesanan 10 kg → ubah aturan di `OrderService::buildItems()`.
- **Ubah query**: urutan pesanan berdasarkan nama pelanggan → tambah opsi di `OrderController::index()`.
- **Tambah kategori pengeluaran** → `Expense::CATEGORIES`.
- **Ubah hari kirim** → `Order::deliveryDates()`.
