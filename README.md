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
| **Pemilik** | Melihat laporan penjualan, laba, dan stok | Semua halaman staf, ditambah laporan + export, produk & harga, pengguna, tambah/nonaktifkan meja, ubah/hapus pengeluaran, hapus pelanggan |
| **Staf** | Mengurus pesanan, panen, dan pengeluaran harian | Pesanan, jadwal kirim, meja produksi, input panen, pengeluaran (lihat dan tambah), pelanggan (lihat, tambah, ubah) |
| **Pembeli** (akun pelanggan) | Memesan sayur dan memantau pesanan | Katalog (tamu boleh melihat), daftar dan login, form pesan, halaman bayar, struk, Pesanan Saya, link status pesanan sendiri |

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
| `FARM_LAT`, `FARM_LNG` | `-6.8800625`, `106.7757969` (di `.env.example`) | koordinat kebun; wajib diisi agar jarak bisa dihitung |
| `OSM_USER_AGENT` | `TunikaFarm/1.0` | nama aplikasi + email kontak pemilik, dikirim ke layanan OSM/Photon saat mencari alamat |

**Sumber jarak**

| Sumber | Kapan dipakai |
|---|---|
| `osm`: jarak jalan dari OSRM | pembeli menandai titik di peta, koordinat kebun sudah diisi, dan OSRM bisa dihubungi |
| `estimasi_garis_lurus`: rumus Haversine | OSRM gagal atau lebih dari 5 detik, atau tidak ada internet |

- Layanan OpenStreetMap (peta, pencarian alamat Photon, rute OSRM) **butuh internet**, tanpa API key. Aplikasi **tetap jalan offline**: ongkir memakai estimasi garis lurus dan form tetap bisa dikirim.
- Semua panggilan ke Photon dan OSRM dilakukan server Laravel (`GeocodingService`, `DistanceService`). Browser pembeli hanya memuat gambar peta dari `tile.openstreetmap.org`.
- Pencarian alamat hanya berjalan saat tombol **Cari** ditekan. Hasil pencarian disimpan di cache 12 jam, jarak rute 1 hari.
- Ongkir dihitung server saat pembeli menekan "Pesan dan lanjut bayar", lalu dikunci sampai bukti diunggah supaya nominal transfer tidak berubah.
- Server publik OSRM dan Photon adalah layanan gratis tanpa jaminan, dengan batas pemakaian wajar.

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

- Titik antar di peta (wajib): cari alamat, geser penanda, atau pakai lokasi saya. Ringkasan menampilkan subtotal, jarak, ongkir, dan total.
- Form pesan bertahap (pelanggan login dulu), lalu halaman bayar (rekening atau QRIS) untuk unggah bukti (JPG, PNG, atau PDF, maksimal 2 MB).
- **Struk pesanan** dengan tombol salin kode dan **unduh PNG**.
- **Pesanan Saya** (`/pesanan-saya`): daftar pesanan pelanggan yang login, dengan filter status. Kartu pesanan membuka **link status** (`/pesanan/{token}`) yang hanya bisa dibuka pemiliknya. Di sana pembeli juga mengunggah ulang bukti yang ditolak.

## Sepuluh fitur wajib

| No | Fitur | Letaknya |
|---|---|---|
| 01 | Login dan manajemen sesi | `Auth/LoginController`, middleware `auth` dan `guest`, logout + regenerasi sesi |
| 02 | Dua peran dengan hak akses berbeda | Kolom `users.role`, `RoleMiddleware`, menu sidebar berbeda |
| 03 | CRUD minimal 3 data master | Produk, Pelanggan, Pengguna, Pengeluaran |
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
Koordinat kebun sudah terisi di `.env.example`. Ganti `OSM_USER_AGENT` dengan email kontak pemilik (lihat bagian Ongkir).

### Akun Admin

| Peran | Email | Kata sandi |
|---|---|---|
| Pemilik | pemilik@tunika.id | pemilik123 |
| Staf | staf@tunika.id | staf123 |

> Nama pelanggan, harga, dan angka transaksi di seeder adalah **data contoh**.
> Ganti dengan data asli Tunika Farm sebelum dipakai.

### Perintah untuk mereset data jika mau di pakai beneran

```bash
php artisan test                                  # tes otomatis (SQLite di memori)
php artisan db:seed --class=ProductionTableSeeder # perbarui data demo meja (menimpa tanggal tanam)
php artisan tunika:reset-transaksi                # hapus pesanan dan pengeluaran uji coba (minta konfirmasi)
```

`tunika:reset-transaksi` menerima `--dengan-panen`, `--stok-selada=`, dan `--stok-pakcoy=`.

## API

API baca-saja. Produk bisa diakses publik; meja produksi, pelanggan, dan pesanan memerlukan sesi login staf/pemilik melalui `/login` (tanpa token). Endpoint terlindungi membalas **401** untuk tamu dan akun pelanggan, bukan redirect. Daftar berisi 10 data per halaman (`?page=2`).
Data detail produk atau meja yang tidak ditemukan menghasilkan **404** dengan JSON `{"message":"Data tidak ditemukan"}`.

| Endpoint | Isi |
|---|---|
| `GET /api/produk` | produk aktif: id, nama, harga/kg, stok kg, URL foto |
| `GET /api/produk/{id}` | detail satu produk aktif |
| `GET /api/meja` | nomor, sayur, status, tanggal tanam, perkiraan siap panen |
| `GET /api/meja/{id}` | detail satu meja produksi aktif |
| `GET /api/pelanggan` | id, nama, whatsapp, alamat, jumlah pesanan |
| `GET /api/pelanggan/{id}` | satu pelanggan |
| `GET /api/pesanan` | kode, pelanggan, tanggal kirim, status, status bayar, rincian sayur, subtotal, ongkir, jarak, total |
| `GET /api/pesanan/{kode}` | satu pesanan, misalnya `/api/pesanan/TF-0001` |

Daftar produk, meja, pelanggan, dan pesanan mendukung paginasi 10 data. `GET /api/produk`, `GET /api/meja`, dan `GET /api/pesanan` menerima `?search=`. Pencarian produk berdasarkan nama; meja berdasarkan nomor atau nama sayur; pesanan berdasarkan kode atau nama pelanggan.
`GET /api/pesanan` juga menerima `?status=` (`menunggu_verifikasi`, `diproses`, `dikirim`, `selesai`, `ditolak`, `dibatalkan`); filter status dapat digabung dengan pencarian.
Password pelanggan dan file bukti transfer tidak pernah disertakan.

## Komplain dan retur

Pembeli membuka **Pesanan Saya**, memilih pesanan, lalu **Ajukan komplain** (paling lambat 3 hari setelah tanggal kirim,
atur dengan `KOMPLAIN_HARI`). Staf menanganinya di menu **Komplain & Retur**:

`diajukan` → `diproses` (kirim ulang atau uang kembali) → `selesai`, atau `diajukan` → `ditolak` (wajib ada alasan).

Kirim ulang mengurangi stok. Uang kembali dicatat sebagai pengeluaran "Refund komplain" saat komplain selesai.
Setelah memperbarui kode, jalankan `php artisan migrate`.

## Struktur database

```mermaid
erDiagram
    users ||--o{ harvests : mencatat
    users ||--o{ expenses : mencatat
    users ||--o{ activity_logs : melakukan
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
    customers { bigint id PK
        string name
        string whatsapp UK
        text address
        decimal latitude
        decimal longitude }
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
        string distance_source "osm | estimasi_garis_lurus"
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
    Public/CustomerOrderController.php daftar Pesanan Saya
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
    UserController.php                pengguna (pemilik)
  Http/Middleware/RoleMiddleware.php  pembatasan per peran
  Services/ShippingService.php        rumus ongkir dan batas jarak
  Services/DistanceService.php        jarak OSRM + cadangan garis lurus
  Services/GeocodingService.php       pencarian alamat Photon
  Services/OrderService.php           logika pesanan & stok (dipakai pembeli dan staf)
  Models/                             Eloquent model + relasi
  Console/Commands/ResetTransaksi.php command reset data uji coba
  helpers.php                         rupiah(), fmt_kg(), tgl()
config/tunika.php                     ongkir, koordinat kebun
config/payment.php                    tujuan transfer
database/migrations/                  struktur tabel
database/seeders/                     data awal, akun demo, meja
resources/views/                      tampilan Blade
routes/web.php                        semua route
lang/id/validation.php                pesan validasi Bahasa Indonesia
```

## Urutan demo (10 menit)

1. Buka katalog sebagai tamu: lihat foto, harga, dan stok sayur.
2. Daftar akun pelanggan (nama, nomor WhatsApp, kata sandi), lalu masuk.
3. Pesan selada 2 kg dan pakcoy 1 kg, tandai titik antar di peta, isi patokan, lihat ongkir terhitung otomatis.
4. Coba isi salah (jumlah 0,5 kg, titik di luar jangkauan) untuk menunjukkan validasi.
5. Unggah bukti transfer, tunjukkan struk, tekan Cetak pesanan.
6. Buka Pesanan Saya: pesanan muncul dengan status Menunggu verifikasi.
7. Login sebagai **staf**: verifikasi pembayaran, lalu ubah status ke Dikirim dan Selesai. Status di Pesanan Saya ikut berubah.
8. Buka Meja Produksi, input panen dari meja siap panen, lihat stok bertambah di dashboard dan katalog.
9. Coba buka `/admin/laporan` sebagai staf: akses ditolak.
10. Login sebagai **pemilik**: buka laporan, export CSV dan PDF; upload foto produk di Produk & Harga.
