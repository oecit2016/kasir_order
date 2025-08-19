<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

Route::get('/', function () {
    // Redirect to the order page with a default table number
    return redirect()->route('order.menu', ['tablenumber' => 1]);
})->name('home');

Route::get('/order/{tablenumber}', [OrderController::class, 'index'])->name('order.menu');
Route::post('/order/{tablenumber}/add', [OrderController::class, 'addToCart'])->name('order.addToCart');
Route::get('/order/{tablenumber}/cart', [OrderController::class, 'cart'])->name('order.cart');
// Route::post('/order/{tablenumber}/remove/{index}', [OrderController::class, 'removeCart'])->name('order.removeCart');
Route::delete('order/{tablenumber}/cart/remove/{productId}', [OrderController::class, 'removeCart'])->name('order.removeCart');
Route::get('/order/{tablenumber}/checkout', [OrderController::class, 'checkoutForm'])->name('order.checkoutForm');
Route::post('/order/{tablenumber}/checkout', [OrderController::class, 'checkout'])->name('order.checkout');
Route::get('/order/{tablenumber}/qris/{code}', [OrderController::class, 'qris'])->name('order.qris');
Route::post('/order/{tablenumber}/qris/confirm/{code}', [OrderController::class, 'qrisConfirm'])->name('order.qrisConfirm');
Route::get('/order/{tablenumber}/success/{code}', [OrderController::class, 'success'])->name('order.success');
Route::post('/midtrans/callback', [OrderController::class, 'midtransCallback']);
Route::get('/table/{table}/product/{product}', [OrderController::class, 'detail'])
    ->name('order.detail');
Route::post('/table/{table}/product/{productId}/add', [OrderController::class, 'addToCartWithNote'])->name('order.addToCartWithNote');
