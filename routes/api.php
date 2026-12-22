<?php

use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PesananController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API untuk pemilik dan staf (memakai sesi login web)
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->name('api.')->group(function () {
    Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
    Route::get('/pelanggan/{customer}', [PelangganController::class, 'show'])->name('pelanggan.show')
        ->missing(fn () => response()->json(['message' => 'Pelanggan tidak ditemukan.'], 404));

    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{order:code}', [PesananController::class, 'show'])->name('pesanan.show')
        ->missing(fn () => response()->json(['message' => 'Pesanan tidak ditemukan.'], 404));
});
// API produk (publik)
Route::get('/produk', [\App\Http\Controllers\Api\ProdukController::class, 'index']);
Route::get('/produk/{product}', [\App\Http\Controllers\Api\ProdukController::class, 'show'])
    ->missing(fn () => response()->json(['message' => 'Produk tidak ditemukan.'], 404));

// API meja (harus login)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/meja', [\App\Http\Controllers\Api\MejaController::class, 'index']);
    Route::get('/meja/{table}', [\App\Http\Controllers\Api\MejaController::class, 'show'])
        ->missing(fn () => response()->json(['message' => 'Meja tidak ditemukan.'], 404));
});