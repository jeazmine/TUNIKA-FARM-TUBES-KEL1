<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();   // tampilan halaman (pagination) memakai Bootstrap
        Carbon::setLocale('id');         // nama hari dan bulan dalam Bahasa Indonesia
        // Batas percobaan agar form publik dan login tidak disalahgunakan
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('public-order', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        // Batasnya sama dengan public-order, tetapi hitungannya terpisah supaya pratinjau ongkir tidak memblokir pengiriman pesanan.
        RateLimiter::for('location-search', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('shipping-preview', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('track-order', fn (Request $r) => Limit::perMinute(20)->by($r->ip()));

        Route::resourceVerbs(['create' => 'baru', 'edit' => 'ubah']); // URL: /pelanggan/baru, /pelanggan/1/ubah
    }
}
