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
