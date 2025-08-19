<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/midtrans/prod/callback', [OrderController::class, 'midtransCallback']);

//login
Route::post('/login', [\App\Http\Controllers\Api\AuthController::class, 'login']);

//logout
Route::post('/logout', [\App\Http\Controllers\Api\AuthController::class, 'logout'])->middleware('auth:sanctum');

//get categories
Route::get('/categories', [\App\Http\Controllers\Api\CategoryController::class, 'index'])->middleware('auth:sanctum');

//get products
Route::get('/products', [\App\Http\Controllers\Api\ProductController::class, 'index'])->middleware('auth:sanctum');

//orders
Route::post('/orders', [\App\Http\Controllers\Api\OrderController::class, 'store'])->middleware('auth:sanctum');

//get all orders
Route::get('/orders', [\App\Http\Controllers\Api\OrderController::class, 'index'])->middleware('auth:sanctum');
//get order complete
Route::get('/orders/completed', [\App\Http\Controllers\Api\OrderController::class, 'completedOrders'])->middleware('auth:sanctum');
//get order paid
Route::get('/orders/paid', [\App\Http\Controllers\Api\OrderController::class, 'paidOrders'])->middleware('auth:sanctum');
//get order cooking
Route::get('/orders/cooking', [\App\Http\Controllers\Api\OrderController::class, 'cookingOrders'])->middleware('auth:sanctum');
//update order status
Route::put('/orders/{order}/status', [\App\Http\Controllers\Api\OrderController::class, 'updateStatus'])->middleware('auth:sanctum');

//report
Route::get('/reports/summary', [\App\Http\Controllers\Api\ReportController::class, 'summary'])->middleware('auth:sanctum');
Route::get('/reports/product-sales', [\App\Http\Controllers\Api\ReportController::class, 'productSales'])->middleware('auth:sanctum');

//update FCM token
Route::post('/fcm-token', [\App\Http\Controllers\Api\AuthController::class, 'updateFcmToken'])->middleware('auth:sanctum');
