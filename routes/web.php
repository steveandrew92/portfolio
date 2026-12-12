<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ConsultController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'index'])->name('home');

Route::get('/start', [ConsultController::class, 'create'])->name('start');
// Paying online is on hold until services have fixed prices; old links land on the brief.
Route::get('/checkout', fn (\Illuminate\Http\Request $request) => redirect()->route('start', $request->only('service')))->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/payment/return', [CheckoutController::class, 'result'])->name('payment.return');
Route::post('/payment/duitku/callback', [CheckoutController::class, 'callback'])->name('payment.callback');

Route::post('/consult', [ConsultController::class, 'store'])->middleware('throttle:6,1')->name('consult.store');

Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/refund', [PageController::class, 'refund'])->name('refund');
