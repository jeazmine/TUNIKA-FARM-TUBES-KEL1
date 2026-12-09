<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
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
        Paginator::useBootstrapFive();
        Carbon::setLocale('id');

        // Login staf dan pelanggan
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(
                strtolower((string) $request->input('whatsapp', $request->input('email')))
                .'|'.$request->ip()
            );
        });

        // Registrasi pelanggan
        RateLimiter::for('customer-register', function (Request $request) {
            return Limit::perHour(3)->by($request->ip());
        });

        // Pemesanan pelanggan
        RateLimiter::for('public-order', function (Request $request) {
            $customer = Auth::guard('customer')->user();

            $key = $customer
                ? 'customer-'.$customer->id
                : 'guest-'.$request->ip();

            return Limit::perMinutes(10, 3)->by($key);
        });

        // Pratinjau lokasi dan ongkir
        RateLimiter::for('location-search', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('shipping-preview', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Pengecekan pesanan
        RateLimiter::for('track-order', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        Route::resourceVerbs([
            'create' => 'baru',
            'edit' => 'ubah',
        ]);
    }
}
