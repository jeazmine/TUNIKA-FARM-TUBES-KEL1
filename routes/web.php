<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Public\ComplaintController as BuyerComplaintController;
use App\Http\Controllers\Auth\CustomerAuthController;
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
use App\Http\Controllers\Public\CustomerOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/

// Katalog tetap bisa dilihat tanpa login.
Route::get('/', [CatalogController::class, 'index'])->name('catalog');
Route::get('/produk/{product}', [CatalogController::class, 'show'])->name('products.public.show');

// Halaman pilihan jenis login.
Route::get('/pilih-login', function () {
    return view('auth.choose-login');
})->name('login.choice');

Route::get('/lokasi/cari', [LocationController::class, 'search'])
    ->middleware('throttle:location-search')
    ->name('location.search');

Route::get('/lokasi/alamat', [LocationController::class, 'reverse'])
    ->middleware('throttle:location-search')
    ->name('location.reverse');

Route::post('/ongkir', [LocationController::class, 'shipping'])
    ->middleware('throttle:shipping-preview')
    ->name('shipping.preview');

// Halaman lama diarahkan ke daftar pesanan pelanggan.
Route::redirect('/cek-pesanan', '/pesanan-saya');

Route::get('/pesanan/{token}', [OrderStatusController::class, 'show'])
    ->middleware('throttle:track-order')
    ->name('order.status');

Route::post('/pesanan/{token}/bukti', [OrderStatusController::class, 'resubmit'])
    ->middleware('throttle:public-order')
    ->name('order.resubmit');

// Halaman bukti pembayaran.
Route::get('/bayar/{code}', [PaymentController::class, 'show'])
    ->name('pay.show');


/*
|--------------------------------------------------------------------------
| Login pemilik dan staf
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Registrasi dan login pelanggan
|--------------------------------------------------------------------------
*/

Route::middleware('guest:customer')->group(function () {

    Route::get('/lupa-password', [CustomerAuthController::class, 'showForgotPassword'])
        ->name('customer.password.forgot');
    Route::post('/lupa-password', [CustomerAuthController::class, 'sendResetOtp'])
        ->middleware('throttle:5,1')
        ->name('customer.password.otp.send');
    Route::get('/verifikasi-otp', [CustomerAuthController::class, 'showVerifyResetOtp'])
        ->name('customer.password.otp');
    Route::post('/verifikasi-otp', [CustomerAuthController::class, 'verifyResetOtp'])
        ->middleware('throttle:10,1')
        ->name('customer.password.otp.verify');
    Route::get('/password-baru', [CustomerAuthController::class, 'showResetPassword'])
        ->name('customer.password.reset');
    Route::post('/password-baru', [CustomerAuthController::class, 'resetPassword'])
        ->name('customer.password.update');

    Route::get('/daftar', [CustomerAuthController::class, 'showRegister'])
        ->name('customer.register');

    Route::post('/daftar', [CustomerAuthController::class, 'register'])
        ->middleware('throttle:customer-register')
        ->name('customer.register.store');

    Route::get('/masuk', [CustomerAuthController::class, 'showLogin'])
        ->name('customer.login');

    Route::post('/masuk', [CustomerAuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('customer.login.store');
});

Route::middleware('auth:customer')->group(function () {

    Route::get('/akun', [CustomerAuthController::class, 'account'])
        ->name('customer.account');

    Route::get('/pesanan-saya', [CustomerOrderController::class, 'index'])
        ->name('customer.orders');

    Route::post('/keluar', [CustomerAuthController::class, 'logout'])
        ->name('customer.logout');

    // Komplain dan retur dari pembeli.
    Route::get('/pesanan/{token}/komplain', [BuyerComplaintController::class, 'create'])->name('complaint.create');
    Route::post('/pesanan/{token}/komplain', [BuyerComplaintController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('complaint.store');
    Route::get('/komplain/{complaint}/foto', [BuyerComplaintController::class, 'photo'])->name('complaint.photo');

    // Pelanggan wajib login sebelum memesan.
    Route::post('/pesan', [CatalogController::class, 'store'])
        ->middleware('throttle:public-order')
        ->name('catalog.order');

    // Pelanggan wajib login sebelum membayar.
    Route::get('/bayar', [PaymentController::class, 'create'])
        ->name('pay.create');

    Route::post('/bayar', [PaymentController::class, 'store'])
        ->middleware('throttle:public-order')
        ->name('pay.store');
});


/*
|--------------------------------------------------------------------------
| Halaman internal pemilik dan staf
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('admin')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Pesanan
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::get('/pesanan/{order}/bukti', [OrderController::class, 'proof'])->name('orders.proof');
    Route::patch('/pesanan/{order}/pembayaran', [OrderController::class, 'verifyPayment'])->name('orders.payment.verify');
    Route::patch('/pesanan/{order}/pembayaran/tolak', [OrderController::class, 'rejectPayment'])->name('orders.payment.reject');
    Route::patch('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    // Komplain dan retur
    Route::get('/komplain', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/komplain/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::get('/komplain/{complaint}/foto', [ComplaintController::class, 'photo'])->name('complaints.photo');
    Route::patch('/komplain/{complaint}/proses', [ComplaintController::class, 'process'])->name('complaints.process');
    Route::patch('/komplain/{complaint}/selesai', [ComplaintController::class, 'finish'])->name('complaints.finish');
    Route::patch('/komplain/{complaint}/tolak', [ComplaintController::class, 'reject'])->name('complaints.reject');

    // Jadwal pengiriman
    Route::get('/jadwal-kirim', [DeliveryScheduleController::class, 'index'])
        ->name('schedule.index');

    // Meja produksi
    Route::get('/meja', [ProductionTableController::class, 'index'])->name('tables.index');
    Route::get('/meja/{table}/ubah', [ProductionTableController::class, 'edit'])->name('tables.edit');
    Route::put('/meja/{table}', [ProductionTableController::class, 'update'])->name('tables.update');
    Route::post('/meja/{table}/tanam', [ProductionTableController::class, 'plant'])->name('tables.plant');

    // Panen
    Route::get('/panen', [HarvestController::class, 'index'])->name('harvests.index');
    Route::post('/panen', [HarvestController::class, 'store'])->name('harvests.store');

    // Pengeluaran untuk staf
    Route::resource('pengeluaran', ExpenseController::class)
        ->only(['index', 'store'])
        ->parameters(['pengeluaran' => 'expense'])
        ->names('expenses');

    // Pelanggan untuk staf
    Route::resource('pelanggan', CustomerController::class)
        ->except(['show', 'destroy'])
        ->parameters(['pelanggan' => 'customer'])
        ->names('customers');

    /*
    |--------------------------------------------------------------------------
    | Khusus pemilik
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:pemilik')->group(function () {

        Route::get('/meja/tambah', [ProductionTableController::class, 'create'])
            ->name('tables.create');

        Route::post('/meja', [ProductionTableController::class, 'store'])
            ->name('tables.store');

        Route::patch('/meja/{table}/nonaktif', [ProductionTableController::class, 'deactivate'])
            ->name('tables.deactivate');

        // Laporan
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/penjualan-bulanan', [ReportController::class, 'salesMonthly'])->name('reports.sales-monthly');
        Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        // Pengeluaran
        Route::resource('pengeluaran', ExpenseController::class)
            ->only(['edit', 'update', 'destroy'])
            ->parameters(['pengeluaran' => 'expense'])
            ->names('expenses');

        // Hapus pelanggan
        Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])
            ->name('customers.destroy');

        // Produk
        Route::resource('produk', ProductController::class)
            ->except(['show'])
            ->parameters(['produk' => 'product'])
            ->names('products');

        // Pengguna
        Route::resource('pengguna', UserController::class)
            ->except(['show'])
            ->parameters(['pengguna' => 'user'])
            ->names('users');

    });
});
Route::middleware('auth:customer')->group(function () {
    Route::post('/bayar/midtrans', [\App\Http\Controllers\Public\MidtransController::class, 'token'])
        ->middleware('throttle:10,1')->name('midtrans.token');
    Route::get('/midtrans/selesai/{orderId}', [\App\Http\Controllers\Public\MidtransController::class, 'finish'])
        ->name('midtrans.finish');
});
