<?php

/** Pengaturan khusus Tunika Farm. */
return [
    /*
    | Template pesan WhatsApp yang dikirim staf ke pelanggan (tombol "Kabari pelanggan via WA").
    | Penanda yang tersedia: {nama} {kode} {tanggal_kirim} {link} {alasan}
    */
    'wa_templates' => [
        'diproses' => 'Halo {nama}, kami dari tim Tunika Farm. Terima kasih sudah memesan. Pembayaran pesanan {kode} sudah kami terima dan sedang diproses, dikirim {tanggal_kirim}. Cek status pesananmu di sini: {link}',
        'dikirim' => 'Halo {nama}, pesanan {kode} dari Tunika Farm sedang dalam perjalanan. Cek status: {link}',
        'ditolak' => 'Halo {nama}, bukti transfer pesanan {kode} belum bisa kami terima: {alasan}. Silakan unggah ulang lewat: {link}',
    ],
];
