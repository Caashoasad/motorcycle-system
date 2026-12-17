<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DriverController;
use App\Http\Controllers\Api\MerchantController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/catalog/merchants', [CustomerController::class, 'merchants']);
        Route::get('/catalog/merchants/{merchant}', [CustomerController::class, 'merchant']);
        Route::get('/customer/orders', [CustomerController::class, 'orders']);
        Route::post('/customer/orders/delivery-request', [CustomerController::class, 'deliveryRequest']);
        Route::get('/customer/orders/{order}', [CustomerController::class, 'order']);
        Route::get('/customer/orders/{order}/tracking', [CustomerController::class, 'tracking']);

        Route::get('/driver/deliveries', [DriverController::class, 'deliveries']);
        Route::post('/driver/location', [DriverController::class, 'location']);
        Route::patch('/driver/deliveries/{delivery}/{action}', [DriverController::class, 'transition'])
            ->whereIn('action', ['accept', 'reject', 'pickup', 'on-the-way', 'deliver', 'fail']);

        Route::get('/merchant/orders', [MerchantController::class, 'orders']);
        Route::patch('/merchant/orders/{order}/{action}', [MerchantController::class, 'transition'])
            ->whereIn('action', ['confirm', 'prepare', 'ready', 'reject']);
    });
});
