<?php

use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\InvoiceController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ServiceController;
use App\Http\Controllers\Account\TicketController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/produk', [PageController::class, 'products'])->name('products.index');
Route::get('/produk/{product}', [PageController::class, 'product'])->name('products.show');
Route::get('/dokumentasi', [PageController::class, 'docs'])->name('docs.index');
Route::get('/dokumentasi/{slug}', [PageController::class, 'doc'])->where('slug', '[a-z0-9\-]+')->name('docs.show');
Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
Route::post('/kontak', [PageController::class, 'sendContact'])->middleware('throttle:5,10')->name('contact.send');
Route::get('/syarat-ketentuan', [PageController::class, 'terms'])->name('terms');
Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
Route::get('/kebijakan-refund', [PageController::class, 'refund'])->name('refund');

// Login dengan Google
Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

// Webhook payment gateway (tanpa CSRF, diverifikasi signature)
Route::post('/webhooks/{gateway}', WebhookController::class)
    ->whereIn('gateway', ['midtrans', 'lynk'])
    ->middleware('throttle:120,1')
    ->name('webhooks');

// Area pelanggan
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/layanan/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::put('/layanan/{service}/port', [ServiceController::class, 'updatePorts'])->middleware('throttle:20,1')->name('services.ports');
    Route::post('/layanan/{service}/tambah-port', [ServiceController::class, 'addPorts'])->middleware('throttle:10,1')->name('services.add-ports');
    Route::post('/layanan/{service}/ganti-password', [ServiceController::class, 'resetSecret'])->middleware('throttle:5,10')->name('services.reset-secret');
    Route::post('/layanan/{service}/perpanjang', [ServiceController::class, 'renew'])->middleware('throttle:10,1')->name('services.renew');

    Route::get('/order/{plan}', [OrderController::class, 'create'])->name('order.create');
    Route::post('/order/{plan}', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('order.store');

    Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoice/{invoice:number}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoice/{invoice:number}/bayar', [InvoiceController::class, 'pay'])->middleware('throttle:10,1')->name('invoices.pay');
    Route::get('/invoice/{invoice:number}/status', [InvoiceController::class, 'status'])->middleware('throttle:60,1')->name('invoices.status');

    Route::get('/tiket', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tiket/baru', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tiket', [TicketController::class, 'store'])->middleware('throttle:10,10')->name('tickets.store');
    Route::get('/tiket/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tiket/{ticket}/balas', [TicketController::class, 'reply'])->middleware('throttle:20,10')->name('tickets.reply');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
});
