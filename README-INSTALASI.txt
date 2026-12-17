PATCH TUNIKA FARM - KATALOG PRODUK & GOOGLE MAPS

Isi patch:
- Katalog pengunjung tidak lagi menampilkan panel "Mau Pesan Sayuran?" beserta tombol Masuk/Daftar.
- Kartu produk pengunjung membuka halaman detail produk.
- Tambah route dan action untuk detail produk.
- Form registrasi memakai Google Maps + Places Autocomplete, pin bisa digeser dan peta bisa diklik.
- Tambah konfigurasi GOOGLE_MAPS_API_KEY.

CARA MEMASANG:
1. Backup project terlebih dahulu.
2. Ekstrak isi ZIP ini ke folder utama project Laravel (folder yang berisi app, config, resources, routes).
3. Izinkan Windows mengganti file yang sama.
4. Buka file .env lokal project, tambahkan:
   GOOGLE_MAPS_API_KEY=ISI_API_KEY_MILIK_KAMU
   Jangan gunakan tanda kutip kecuali diperlukan.
5. Di Google Cloud Console, aktifkan billing dan API:
   - Maps JavaScript API
   - Places API
6. Batasi API key dengan HTTP referrer untuk domain lokal/pengembangan yang dipakai,
   misalnya http://127.0.0.1:8000/* dan http://localhost:8000/*.
   Jangan commit file .env atau membagikan API key.
7. Jalankan dari terminal project:
   php artisan config:clear
   php artisan view:clear
8. Jalankan aplikasi dan uji:
   - halaman katalog saat logout
   - klik kartu produk, halaman detail terbuka
   - halaman /daftar, ketik alamat dan pilih rekomendasi
   - geser pin, lalu daftar untuk memastikan koordinat tersimpan.

CATATAN:
- Data produk pada database saat ini hanya menyediakan nama, harga, dan stok.
  Karena belum ada kolom deskripsi/foto produk yang teridentifikasi, halaman detail
  memakai informasi yang memang tersedia dan ilustrasi daun bawaan project.
- Form pemesanan pelanggan yang sudah login tetap dipertahankan.
- Jangan menyalin .env dari ZIP; gunakan .env lokal yang sudah ada.
