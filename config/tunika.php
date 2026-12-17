<?php

/** Pengaturan khusus Tunika Farm. */
return [
    /*
    | Ongkir = max(minimal, ceil(jarak_km) x per_km), dibulatkan ke atas ke Rp 1.000.
    | Lebih jauh dari maks_km, pesanan ditolak.
    */
    'ongkir' => [
        'per_km' => (int) env('ONGKIR_PER_KM', 2000),
        'minimal' => (int) env('ONGKIR_MINIMAL', 10000),
        'maks_km' => (float) env('JARAK_MAKS_KM', 40),
    ],

    // Koordinat kebun. Selama kosong, jarak diambil dari tabel areas (kecamatan).
    'farm' => [
        'lat' => env('FARM_LAT'),
        'lng' => env('FARM_LNG'),
    ],

    // Google Maps JavaScript API key untuk peta dan autocomplete alamat di browser.
    'google_maps' => [
        'browser_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    // Wajib menurut aturan pemakaian Nominatim: nama aplikasi dan kontak pemilik.
    'osm_user_agent' => env('OSM_USER_AGENT') ?: 'TunikaFarm/1.0',

    /*
    | Template pesan WhatsApp yang dikirim staf ke pelanggan (tombol "Kabari pelanggan via WA").
    | Penanda yang tersedia: {nama} {kode} {tanggal_kirim} {link} {alasan} {subtotal} {ongkir} {total}
    */
    'wa_templates' => [
        'diproses' => 'Halo {nama}, kami dari tim Tunika Farm. Terima kasih sudah memesan. Pembayaran pesanan {kode} sudah kami terima dan sedang diproses, dikirim {tanggal_kirim}. Rincian: sayur {subtotal} + ongkir {ongkir} = total {total}. Cek status pesananmu di sini: {link}',
        'dikirim' => 'Halo {nama}, pesanan {kode} dari Tunika Farm sedang dalam perjalanan. Rincian: sayur {subtotal} + ongkir {ongkir} = total {total}. Cek status: {link}',
        'ditolak' => 'Halo {nama}, bukti transfer pesanan {kode} belum bisa kami terima: {alasan}. Total yang harus dibayar {total} (sayur {subtotal} + ongkir {ongkir}). Silakan unggah ulang lewat: {link}',
    ],
];
