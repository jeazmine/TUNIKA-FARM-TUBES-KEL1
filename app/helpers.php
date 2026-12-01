<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/*
| Fungsi bantu format tampilan, dipakai di Blade dan PDF.
| Didaftarkan di composer.json bagian "autoload.files".
*/

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('fmt_kg')) {
    function fmt_kg(int|float|null $n): string
    {
        $n = (float) $n;

        return (fmod($n, 1) == 0 ? number_format($n, 0, ',', '.') : number_format($n, 1, ',', '.')).' kg';
    }
}

if (! function_exists('tgl')) {
    /** Contoh: Sen, 23 Nov 2026 */
    function tgl(CarbonInterface|string|null $d, string $format = 'D, j M Y'): string
    {
        if (! $d) {
            return '—';
        }

        return Carbon::parse($d)->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('status_badge')) {
    /** Warna badge Bootstrap untuk tiap status pesanan. */
    function status_badge(string $status): string
    {
        return match ($status) {
            'menunggu_verifikasi' => 'text-bg-warning',
            'diproses' => 'text-bg-info',
            'dikirim' => 'text-bg-primary',
            'selesai' => 'text-bg-success',
            'ditolak' => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    }
}

if (! function_exists('mask_whatsapp')) {
    /** 081299990001 menjadi 0812****0001. */
    function mask_whatsapp(?string $number): string
    {
        $n = (string) $number;

        return strlen($n) > 8 ? substr($n, 0, 4).str_repeat('*', 4).substr($n, -4) : $n;
    }
}
