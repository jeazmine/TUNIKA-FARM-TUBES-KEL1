<?php

/*
| Tujuan transfer yang ditampilkan ke pembeli setelah memesan.
| Isi lewat .env; jika kosong, halaman bayar menampilkan pesan bahwa rekening belum diatur.
*/
return [
    'bank_name' => env('PAYMENT_BANK_NAME'),
    'account_number' => env('PAYMENT_ACCOUNT_NUMBER'),
    'account_holder' => env('PAYMENT_ACCOUNT_HOLDER'),
    // Nama file gambar QRIS di storage/app/public/ (opsional), mis. "qris.png".
    'qris_image' => env('PAYMENT_QRIS_IMAGE'),
];
