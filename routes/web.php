<?php

use App\Http\Controllers\AdminInvoiceController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ConsultController;
use App\Http\Controllers\InvoicePayController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PortfolioController;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'index'])->name('home');

Route::get('/start', [ConsultController::class, 'create'])->name('start');
// Public checkout: pays the starting fee of a service as the project deposit.
Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/payment/return', [CheckoutController::class, 'result'])->name('payment.return');
Route::post('/payment/duitku/callback', [CheckoutController::class, 'callback'])->name('payment.callback');

Route::post('/consult', [ConsultController::class, 'store'])->middleware('throttle:6,1')->name('consult.store');

Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/refund', [PageController::class, 'refund'])->name('refund');

// Client invoices: Stevent makes them in /admin, clients pay them by link.
Route::get('/pay/{code}', [InvoicePayController::class, 'show'])->where('code', '[A-Za-z0-9]{24}')->name('invoice.show');
Route::post('/pay/{code}', [InvoicePayController::class, 'pay'])->where('code', '[A-Za-z0-9]{24}')->middleware('throttle:10,1')->name('invoice.pay');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminInvoiceController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminInvoiceController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware(AdminOnly::class)->group(function () {
        Route::get('/', fn () => redirect()->route('admin.invoices'));
        Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices');
        Route::post('/invoices', [AdminInvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/{code}/cancel', [AdminInvoiceController::class, 'cancel'])->where('code', '[A-Za-z0-9]{24}')->name('invoices.cancel');
        Route::post('/logout', [AdminInvoiceController::class, 'logout'])->name('logout');
    });
});
