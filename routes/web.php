<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceiptController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Receipt printing (accessible by staff without auth)
Route::get('/receipt/print/{transactionId}', [App\Http\Controllers\ReceiptController::class, 'print'])->name('receipt.print');

// Self-Checkout Kiosk (public — no auth required for customers)
Route::prefix('self-checkout')->name('self-checkout.')->group(function () {
    Route::get('/',         [App\Http\Controllers\SelfCheckoutController::class, 'index'])    ->name('index');
    Route::get('/lookup',   [App\Http\Controllers\SelfCheckoutController::class, 'lookup'])   ->name('lookup');
    Route::post('/checkout',[App\Http\Controllers\SelfCheckoutController::class, 'checkout']) ->name('checkout');
});