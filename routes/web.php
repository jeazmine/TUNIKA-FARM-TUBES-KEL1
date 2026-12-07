<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryScheduleController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HarvestController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionTableController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\LocationController;
use App\Http\Controllers\Public\OrderStatusController;
use App\Http\Controllers\Public\PaymentController;
use App\Http\Controllers\Public\TrackOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Halaman publik — pembeli memesan TANPA login
*/
Route::get('/', [CatalogController::class, 'index'])->name('catalog');
Route::post('/pesan', [CatalogController::class, 'store'])->middleware('throttle:public-order')->name('catalog.order');
Route::get('/lokasi/cari', [LocationController::class, 'search'])->middleware('throttle:location-search')->name('location.search');
Route::post('/ongkir', [LocationController::class, 'shipping'])->middleware('throttle:shipping-preview')->name('shipping.preview');
Route::get('/bayar', [PaymentController::class, 'create'])->name('pay.create');
Route::post('/bayar', [PaymentController::class, 'store'])->middleware('throttle:public-order')->name('pay.store');
Route::get('/bayar/{code}', [PaymentController::class, 'show'])->name('pay.show');
Route::get('/cek-pesanan', [TrackOrderController::class, 'index'])->name('track');
Route::post('/cek-pesanan/lupa-kode', [TrackOrderController::class, 'forgot'])->middleware('throttle:track-order')->name('track.forgot');
Route::get('/pesanan/{token}', [OrderStatusController::class, 'show'])->middleware('throttle:track-order')->name('order.status');
Route::post('/pesanan/{token}/bukti', [OrderStatusController::class, 'resubmit'])->middleware('throttle:public-order')->name('order.resubmit');
Route::post('/cek-pesanan', [TrackOrderController::class, 'check'])->middleware('throttle:track-order')->name('track.check');

/*
| Login khusus pemilik dan staf
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
| Halaman internal — pemilik DAN staf
*/
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/baru', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::get('/pesanan/{order}/bukti', [OrderController::class, 'proof'])->name('orders.proof');
    Route::patch('/pesanan/{order}/pembayaran', [OrderController::class, 'verifyPayment'])->name('orders.payment.verify');
    Route::patch('/pesanan/{order}/pembayaran/tolak', [OrderController::class, 'rejectPayment'])->name('orders.payment.reject');
    Route::patch('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/jadwal-kirim', [DeliveryScheduleController::class, 'index'])->name('schedule.index');

    Route::get('/meja', [ProductionTableController::class, 'index'])->name('tables.index');
    Route::get('/meja/{table}/ubah', [ProductionTableController::class, 'edit'])->name('tables.edit');
    Route::put('/meja/{table}', [ProductionTableController::class, 'update'])->name('tables.update');
    Route::post('/meja/{table}/tanam', [ProductionTableController::class, 'plant'])->name('tables.plant');

    Route::get('/panen', [HarvestController::class, 'index'])->name('harvests.index');
    Route::post('/panen', [HarvestController::class, 'store'])->name('harvests.store');

    // Staf hanya boleh melihat dan menambah pengeluaran; ubah dan hapus ada di grup pemilik di bawah.
    Route::resource('pengeluaran', ExpenseController::class)
        ->only(['index', 'store'])
        ->parameters(['pengeluaran' => 'expense'])
        ->names('expenses');

    // Staf boleh lihat, tambah, dan ubah pelanggan; hapus khusus pemilik.
    Route::resource('pelanggan', CustomerController::class)
        ->except(['show', 'destroy'])
        ->parameters(['pelanggan' => 'customer'])
        ->names('customers');

    /*
    | Khusus pemilik
    */
    Route::middleware('role:pemilik')->group(function () {
        Route::get('/meja/tambah', [ProductionTableController::class, 'create'])->name('tables.create');
        Route::post('/meja', [ProductionTableController::class, 'store'])->name('tables.store');
        Route::patch('/meja/{table}/nonaktif', [ProductionTableController::class, 'deactivate'])->name('tables.deactivate');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        Route::resource('pengeluaran', ExpenseController::class)
            ->only(['edit', 'update', 'destroy'])
            ->parameters(['pengeluaran' => 'expense'])
            ->names('expenses');

        Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::resource('produk', ProductController::class)
            ->except(['show'])
            ->parameters(['produk' => 'product'])
            ->names('products');

        Route::resource('area-pengiriman', AreaController::class)
            ->except(['show'])
            ->parameters(['area-pengiriman' => 'area'])
            ->names('areas');

        Route::resource('pengguna', UserController::class)
            ->except(['show'])
            ->parameters(['pengguna' => 'user'])
            ->names('users');
    });
});
