# Tunika Farm — Aplikasi Pemesanan & Pengelolaan Kebun Hidroponik

Tugas Besar Pengembangan Aplikasi Website (Laravel).
Mitra UMKM: **Tunika Farm**, penjual sayur hidroponik (selada keriting hijau dan pakcoy).

## Masalah yang diselesaikan

Dari wawancara dengan pemilik:

1. Pesanan masuk lewat WhatsApp, sehingga contact person kewalahan saat musim ramai.
2. Stok dihitung dengan estimasi (jumlah meja × rata-rata bobot) dan dicatat manual di Excel.
3. Pernah salah catat waktu pengiriman.
4. Pencatatan keuangan paling dibutuhkan: laporan baru direkap bulanan dan sering ada yang terlewat.

## Peran pengguna

| Aktor | Kebutuhan utama | Hak akses |
|---|---|---|
| **Pemilik** | Melihat laporan penjualan, laba, dan stok | Semua halaman staf, ditambah laporan + export, produk & harga, area pengiriman, pengguna, tambah/nonaktifkan meja, ubah/hapus pengeluaran, hapus pelanggan |
| **Staf** | Mengurus pesanan, panen, dan pengeluaran harian | Pesanan, jadwal kirim, meja produksi, input panen, pengeluaran (lihat dan tambah), pelanggan (lihat, tambah, ubah) |
| **Pembeli** (tanpa login) | Memesan sayur dan memantau pesanan | Katalog, form pesan, halaman bayar, struk, link status, cek pesanan, lupa kode |

Pemilik dan staf wajib login. Staf yang membuka halaman pemilik mendapat halaman **Akses ditolak (403)**,
dibatasi middleware `role:pemilik` (`app/Http/Middleware/RoleMiddleware.php`).

## Alur pesanan

Pembeli **wajib mengunggah bukti transfer**. Pesanan baru tersimpan di database setelah bukti diunggah;
sebelum itu datanya hanya ada di sesi pembeli. Sejak tersimpan, stok langsung ditahan.

```mermaid
stateDiagram-v2
    [*] --> menunggu_verifikasi : pembeli unggah bukti
    menunggu_verifikasi --> diproses : staf membenarkan pembayaran
    menunggu_verifikasi --> ditolak : bukti ditolak (alasan wajib)
    ditolak --> menunggu_verifikasi : pembeli unggah ulang
    diproses --> dikirim
    diproses --> dibatalkan : alasan wajib
    dikirim --> selesai
```

- Saat **ditolak** atau **dibatalkan**, stok dikembalikan.
- Pesanan WhatsApp dicatat staf beserta bukti bayarnya dan langsung berstatus **diproses**.
- Pemasukan dihitung sejak pembayaran dibenarkan, berdasarkan tanggal bayar. Pesanan ditolak atau dibatalkan tidak dihitung.

## Aturan pesanan

- Harga per kg **sama untuk semua pembeli**.
- Pesan mulai **1 kg per jenis sayur** (boleh 1 angka di belakang koma, misalnya 1,5 kg), tidak melebihi stok.
- **Total = harga sayur + ongkir.**
- Pengiriman hanya **Senin, Rabu, Jumat**.
- Pembeli dikenali dari nomor WhatsApp (format `+62`, `62`, dan `08` disamakan).
- Harga disimpan juga di `order_items.price_per_kg`, dan ongkir di `orders.shipping_fee`, jadi perubahan tarif tidak mengubah pesanan lama.

## Ongkir

```
ongkir = max(ONGKIR_MINIMAL, ceil(jarak_km) x ONGKIR_PER_KM), dibulatkan ke atas ke Rp 1.000
```

| Pengaturan `.env` | Bawaan | Arti |
|---|---|---|
| `ONGKIR_PER_KM` | 2000 | tarif per km |
| `ONGKIR_MINIMAL` | 10000 | ongkir paling murah |
| `JARAK_MAKS_KM` | 40 | lebih jauh dari ini, pesanan ditolak |
| `FARM_LAT`, `FARM_LNG` | `-6.8800625`, `106.7757969` (di `.env.example`) | koordinat kebun; jika kosong, jarak peta tidak dipakai |
| `OSM_USER_AGENT` | `TunikaFarm/1.0` | nama aplikasi + email kontak pemilik, diwajibkan Nominatim |

**Sumber jarak**

| Sumber | Kapan dipakai |
|---|---|
| `osm`: jarak jalan dari OSRM | pembeli menandai titik di peta, koordinat kebun sudah diisi, dan OSRM bisa dihubungi |
| `kecamatan`: `areas.distance_km` | tanpa titik peta, koordinat kebun kosong, OSRM gagal atau lebih dari 5 detik, atau tidak ada internet |

- Layanan OpenStreetMap (peta, pencarian alamat Nominatim, rute OSRM) **butuh internet**, tanpa API key. Aplikasi **tetap jalan offline**: ongkir memakai jarak kecamatan dan form tetap bisa dikirim.
- Semua panggilan ke Nominatim dan OSRM dilakukan server Laravel (`GeocodingService`, `DistanceService`). Browser pembeli hanya memuat gambar peta dari `tile.openstreetmap.org`.
- Pencarian alamat hanya berjalan saat tombol **Cari** ditekan. Hasil pencarian disimpan di cache 7 hari, jarak rute 1 hari.
- Ongkir dihitung server saat pembeli menekan "Pesan dan lanjut bayar", lalu dikunci sampai bukti diunggah supaya nominal transfer tidak berubah.
- Pesanan WhatsApp yang dicatat staf memakai jarak kecamatan pelanggan.
- Server publik OSRM dan Nominatim adalah layanan gratis tanpa jaminan, dengan batas pemakaian wajar.

## Meja produksi

- Dipisah per sayur: **meja selada** dan **meja pakcoy**, dengan penomoran masing-masing. Data awal: 14 meja selada dan 6 meja pakcoy.
- Satu meja hanya bisa ditanami sayur sesuai jenisnya.
- Tiga status, dihitung otomatis dari tanggal mulai tanam:

| Status | Syarat |
|---|---|
| Kosong | belum ada tanggal mulai tanam |
| Tanam | umur tanaman kurang dari 45 hari |
| Siap panen | umur tanaman 45 hari atau lebih |

- Estimasi stok = jumlah meja siap panen × **30 kg**.
- **Input Panen** hanya menawarkan meja siap panen. Stok bertambah sesuai bobot asli, lalu meja kembali kosong.
- Setiap meja digambar sebagai rak hidroponik (SVG) yang tanamannya membesar sesuai umur.
- Pemilik bisa menambah meja (1–20 sekaligus) dan menonaktifkan meja kosong yang tidak dipakai.
- Saat `APP_ENV=local` ada slider simulasi waktu untuk demo. Slider hanya mengubah tampilan.

## Fitur pembeli

- Titik antar di peta (opsional): cari alamat, geser penanda, atau pakai lokasi saya. Ringkasan menampilkan subtotal, jarak, ongkir, dan total.
- Form pesan bertahap tanpa login, lalu halaman bayar (rekening atau QRIS) untuk unggah bukti (JPG, PNG, atau PDF, maksimal 2 MB).
- **Struk pesanan** dengan tombol salin kode dan **unduh PNG**.
- **Link status unik** per pesanan (`/pesanan/{token}`), tanpa login. Di sini pembeli juga mengunggah ulang bukti yang ditolak.
- **Cek pesanan** dengan kode + nomor WhatsApp. Pesanan terakhir diingat di browser pembeli.
- **Lupa kode**: cukup masukkan nomor WhatsApp.
- **Notifikasi WhatsApp**: staf menekan tombol "Kabari pelanggan via WA", yang membuka WhatsApp dengan pesan siap kirim. Pesan tidak terkirim otomatis. Teksnya ada di `config/tunika.php`.

## Sepuluh fitur wajib

| No | Fitur | Di mana |
|---|---|---|
| 01 | Login dan manajemen sesi | `Auth/LoginController`, middleware `auth` dan `guest`, logout + regenerasi sesi |
| 02 | Dua peran dengan hak akses berbeda | Kolom `users.role`, `RoleMiddleware`, menu sidebar berbeda |
| 03 | CRUD minimal 3 data master | Produk, Pelanggan, Area pengiriman, Pengguna, Pengeluaran |
| 04 | Satu alur transaksi inti + status | Pesanan: menunggu verifikasi → diproses → dikirim → selesai (atau ditolak / dibatalkan) |
| 05 | Perhitungan otomatis | Ongkir dari jarak, total pesanan, stok ditahan dan dikembalikan, stok bertambah saat panen, status meja dari umur tanaman, laba = pemasukan − pengeluaran |
| 06 | Laporan + export CSV/PDF | `ReportController` (CSV dengan `fputcsv`, PDF dengan `barryvdh/laravel-dompdf`) |
| 07 | Pencarian, filter, urutan | Halaman Pesanan, Pengeluaran, Pelanggan |
| 08 | Validasi input & pesan error | Semua form; pesan Bahasa Indonesia di `lang/id/validation.php` |
| 09 | Dashboard ringkas | Dashboard berbeda untuk pemilik dan staf |
| 10 | Tampilan responsif | Bootstrap 5; sidebar berubah jadi menu geser di HP |

## Kebutuhan

- PHP **8.3** atau lebih baru (Laravel 13). Cek dengan `php -v`.
- Composer
- MySQL / MariaDB (XAMPP atau Laragon)

Bootstrap, Leaflet, font, dan skrip disimpan di folder `public/`, jadi aplikasi jalan tanpa internet. Tidak perlu `npm install`.

## Cara instal

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Nyalakan MySQL, buat database kosong bernama `tunika_farm`, lalu sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env` jika perlu.

```bash
php artisan migrate --seed    # untuk database yang masih kosong
php artisan storage:link
php artisan serve
```

Buka http://localhost:8000. Link **Login staf** ada di footer halaman pembeli.

Untuk database yang sudah berisi data, cukup jalankan `php artisan migrate` (tanpa `--seed`).

`.env.example` berisi rekening **contoh** supaya alur bayar bisa langsung dicoba. Ganti `PAYMENT_BANK_NAME`, `PAYMENT_ACCOUNT_NUMBER`, dan `PAYMENT_ACCOUNT_HOLDER` di `.env` dengan rekening asli sebelum dipakai.
Untuk QRIS, taruh gambarnya di `storage/app/public/`, dan isi `PAYMENT_QRIS_IMAGE` dengan nama filenya.
Link status di pesan WhatsApp memakai `APP_URL`.
Koordinat kebun sudah terisi di `.env.example`. Ganti `OSM_USER_AGENT` dengan email kontak pemilik (lihat bagian Ongkir).

### Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pemilik | pemilik@tunika.id | pemilik123 |
| Staf | staf@tunika.id | staf123 |

> Nama pelanggan, harga, area, dan angka transaksi di seeder adalah **data contoh**.
> Ganti dengan data asli Tunika Farm sebelum dipakai (area lewat menu Area Pengiriman).

### Perintah lain

```bash
php artisan test                                  # tes otomatis (SQLite di memori)
php artisan db:seed --class=ProductionTableSeeder # perbarui data demo meja (menimpa tanggal tanam)
php artisan db:seed --class=AreaSeeder            # isi area contoh
php artisan tunika:reset-transaksi                # hapus pesanan dan pengeluaran uji coba (minta konfirmasi)
```

`tunika:reset-transaksi` menerima `--dengan-panen`, `--stok-selada=`, dan `--stok-pakcoy=`.

## Struktur database

```mermaid
erDiagram
    users ||--o{ harvests : mencatat
    users ||--o{ expenses : mencatat
    users ||--o{ activity_logs : melakukan
    areas ||--o{ customers : tempat_kirim
    customers ||--o{ orders : memesan
    orders ||--|{ order_items : berisi
    products ||--o{ order_items : dipesan
    products ||--o{ production_tables : jenis_meja
    products ||--o{ harvests : dipanen
    production_tables ||--o{ harvests : menghasilkan

    users { bigint id PK
        string name
        string email UK
        string password
        enum role "pemilik | staf" }
    areas { bigint id PK
        string city
        string district
        decimal distance_km }
    customers { bigint id PK
        string name
        string whatsapp UK
        text address
        bigint area_id FK }
    products { bigint id PK
        string name UK
        int price_per_kg
        decimal stock_kg
        decimal min_stock_kg
        bool is_active }
    production_tables { bigint id PK
        tinyint number "unik per product_id"
        bigint product_id FK "jenis sayur meja"
        string status "kosong | tanam | siap_panen"
        date planted_at "null = kosong"
        bool is_active }
    harvests { bigint id PK
        bigint production_table_id FK
        bigint product_id FK
        bigint user_id FK
        date harvested_at
        decimal weight_kg }
    orders { bigint id PK
        string code UK
        string track_token UK "link status"
        bigint customer_id FK
        date delivery_date
        string status
        enum payment_status "belum | lunas"
        string payment_proof
        datetime payment_submitted_at
        string payment_reject_note
        string cancel_note
        date paid_at
        enum source "website | whatsapp"
        bigint subtotal
        bigint shipping_fee
        decimal shipping_distance_km
        string distance_source "osm | kecamatan"
        decimal dest_lat
        decimal dest_lng
        bigint total "subtotal + ongkir"
        string notes }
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

Tabel `customers` masih punya kolom lama `type` yang tidak dipakai aplikasi.

## Peta file penting

```
app/
  Http/Controllers/
    Public/CatalogController.php      katalog + form pesan
    Public/LocationController.php     cari alamat + pratinjau ongkir (JSON)
    Public/PaymentController.php      halaman bayar, unggah bukti, struk
    Public/OrderStatusController.php  link status unik + unggah ulang bukti
    Public/TrackOrderController.php   cek pesanan + lupa kode
    Auth/LoginController.php          login / logout
    DashboardController.php           dashboard pemilik & staf
    OrderController.php               daftar, detail, verifikasi, tolak, batalkan, status
    DeliveryScheduleController.php    jadwal kirim per hari
    ProductionTableController.php     meja produksi per sayur
    HarvestController.php             input panen
    ExpenseController.php             pengeluaran
    CustomerController.php            pelanggan
    ReportController.php              laporan + CSV + PDF (pemilik)
    ProductController.php             produk (pemilik)
    AreaController.php                area pengiriman (pemilik)
    UserController.php                pengguna (pemilik)
  Http/Middleware/RoleMiddleware.php  pembatasan per peran
  Services/ShippingService.php        rumus ongkir dan batas jarak
  Services/DistanceService.php        jarak OSRM + cadangan kecamatan
  Services/GeocodingService.php       pencarian alamat Nominatim
  Services/OrderService.php           logika pesanan & stok (dipakai pembeli dan staf)
  Models/                             Eloquent model + relasi
  Console/Commands/ResetTransaksi.php command reset data uji coba
  helpers.php                         rupiah(), fmt_kg(), tgl()
config/tunika.php                     ongkir, koordinat kebun, template WhatsApp
config/payment.php                    tujuan transfer
database/migrations/                  struktur tabel
database/seeders/                     data awal, akun demo, area, meja
resources/views/                      tampilan Blade
routes/web.php                        semua route
lang/id/validation.php                pesan validasi Bahasa Indonesia
```

## Urutan demo (10 menit)

1. Buka halaman pembeli, pesan selada 2 kg dan pakcoy 1 kg, pilih kecamatan, lalu tandai titik di peta.
2. Coba isi form salah (nomor WA asal, jumlah 0,5 kg) untuk menunjukkan validasi.
3. Unggah bukti transfer, tunjukkan struk, unduh PNG, buka link status.
4. Login sebagai **staf**: verifikasi pembayaran, lalu tekan "Kabari pelanggan via WA".
5. Ubah status ke Dikirim lalu Selesai.
6. Buka Meja Produksi, pindah antara selada dan pakcoy, input panen dari meja siap panen, lihat stok bertambah.
7. Coba buka `/admin/laporan` sebagai staf: Akses ditolak.
8. Login sebagai **pemilik**: buka laporan, export CSV dan PDF.

## Bahan latihan live code

- **Ubah tarif ongkir** → `ONGKIR_PER_KM` di `.env`; rumusnya di `ShippingService::fee()`.
- **Ubah jumlah minimal per sayur** → `OrderService::MIN_KG`.
- **Ubah umur panen atau estimasi per meja** → `ProductionTable::UMUR_PANEN_HARI` / `ESTIMASI_KG_PER_MEJA`.
- **Ubah urutan pesanan** → tambah opsi di `OrderController::index()`.
- **Tambah kategori pengeluaran** → `Expense::CATEGORIES`.
- **Ubah hari kirim** → `Order::deliveryDates()`.
