<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

/* ---------- Publik ---------- */
Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog');
Route::get('/produk/{product}', [CatalogController::class, 'show'])->name('product.show');
Route::get('/produk/{product}/ketersediaan', [CatalogController::class, 'availability'])->name('product.availability');

/* ---------- Autentikasi ---------- */
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

/* ---------- Keranjang ---------- */
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang', [CartController::class, 'add'])->name('cart.add');
Route::post('/keranjang/voucher', [CartController::class, 'applyVoucher'])->name('cart.voucher');
Route::delete('/keranjang/voucher', [CartController::class, 'removeVoucher'])->name('cart.voucher.remove');
Route::delete('/keranjang/{key}', [CartController::class, 'remove'])->name('cart.remove');

/* ---------- Pelanggan (wajib login) ---------- */
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/pesanan/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('/pesanan/{order}/bukti', [OrderController::class, 'uploadProof'])->name('orders.proof');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order}/ulasan', [OrderController::class, 'review'])->name('orders.review');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

/* ---------- Admin ---------- */
Route::prefix('admin')->name('admin.')->middleware(['auth', AdminOnly::class])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/produk', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/produk/tambah', [Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('/produk', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}/ubah', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan-ekspor', [Admin\OrderController::class, 'export'])->name('orders.export');
    Route::get('/pesanan/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::get('/pesanan/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/pesanan/{order}/ktp', [Admin\OrderController::class, 'ktp'])->name('orders.ktp');
    Route::get('/pesanan/{order}/bukti', [Admin\OrderController::class, 'proof'])->name('orders.proof');

    Route::get('/pengiriman', [Admin\LogisticsController::class, 'index'])->name('logistics.index');

    Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan-ekspor', [Admin\ReportController::class, 'export'])->name('reports.export');

    Route::get('/voucher', [Admin\VoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/voucher', [Admin\VoucherController::class, 'store'])->name('vouchers.store');
    Route::post('/voucher/{voucher}/toggle', [Admin\VoucherController::class, 'toggle'])->name('vouchers.toggle');
    Route::delete('/voucher/{voucher}', [Admin\VoucherController::class, 'destroy'])->name('vouchers.destroy');

    Route::get('/pelanggan', [Admin\CustomerController::class, 'index'])->name('customers.index');

    Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
});
