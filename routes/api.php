<?php

use App\Http\Controllers\Api\MejaController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\ProdukController;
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
Route::get('/produk', [ProdukController::class, 'index']);
Route::get('/produk/{product}', [ProdukController::class, 'show'])
    ->missing(fn () => response()->json(['message' => 'Data tidak ditemukan'], 404));

// API meja (harus login)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/meja', [MejaController::class, 'index']);
    Route::get('/meja/{table}', [MejaController::class, 'show'])
        ->missing(fn () => response()->json(['message' => 'Data tidak ditemukan'], 404));
});
Route::post('/midtrans/notification', [\App\Http\Controllers\Public\MidtransController::class, 'notification']);