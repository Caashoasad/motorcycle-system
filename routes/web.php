<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Merchant;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Driver;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/language/{locale}', LocaleController::class)->name('locale.switch');

// ---------- Guests only ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

// ---------- Signed-in users ----------
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');

    // Shared by every role
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

    Route::get('/drivers', [Admin\DriverController::class, 'index'])->name('drivers.index');
    Route::patch('/drivers/{driver}/approve', [Admin\DriverController::class, 'approve'])->name('drivers.approve');
    Route::patch('/drivers/{driver}/reject', [Admin\DriverController::class, 'reject'])->name('drivers.reject');

    Route::get('/merchants', [Admin\MerchantController::class, 'index'])->name('merchants.index');
    Route::patch('/merchants/{merchant}/approve', [Admin\MerchantController::class, 'approve'])->name('merchants.approve');
    Route::patch('/merchants/{merchant}/reject', [Admin\MerchantController::class, 'reject'])->name('merchants.reject');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/status', [Admin\UserController::class, 'updateStatus'])->name('users.status');

    Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/activity', [Admin\ActivityLogController::class, 'index'])->name('activity.index');

    Route::get('/support', [Admin\SupportController::class, 'index'])->name('support.index');
    Route::patch('/support/{supportMessage}', [Admin\SupportController::class, 'update'])->name('support.update');

    // Finance
    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::patch('/payments/{payment}', [Admin\PaymentController::class, 'update'])->name('payments.update');
    Route::get('/delivery-fees', [Admin\DeliveryFeeRuleController::class, 'index'])->name('delivery-fees.index');
    Route::post('/delivery-fees', [Admin\DeliveryFeeRuleController::class, 'store'])->name('delivery-fees.store');
    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [Admin\ReportController::class, 'export'])->middleware('throttle:10,1')->name('reports.export');

    // Orders, live tracking and dispatch
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/tracking', [Admin\OrderController::class, 'tracking'])->name('orders.tracking');
    Route::get('/tracking', [Admin\TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/tracking/data', [Admin\TrackingController::class, 'data'])->name('tracking.data');

    Route::get('/dispatch', [Admin\DispatchController::class, 'index'])->name('dispatch.index');
    Route::post('/dispatch/{order}/assign', [Admin\DispatchController::class, 'assign'])->name('dispatch.assign');
});

Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'customer'])->name('dashboard');

    // Browse & search services, restaurants, shops and products
    Route::get('/services', [Customer\ServiceController::class, 'index'])->name('services');
    Route::get('/merchants/{merchant}', [Customer\ServiceController::class, 'merchant'])->name('merchants.show');

    Route::get('/products/{product}', [Customer\ServiceController::class, 'product'])->name('products.show');

    // Cart (one merchant at a time)
    Route::post('/cart/{product}', [Customer\CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{line}', [Customer\CartController::class, 'update'])->where('line', '[0-9]+(-[0-9a-f]{12})?')->name('cart.update');
    Route::delete('/cart', [Customer\CartController::class, 'clear'])->name('cart.clear');

    // Checkout: asks for delivery address + phone
    Route::get('/checkout', [Customer\CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [Customer\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/payment', [Customer\CheckoutController::class, 'payment'])->name('checkout.payment');
    Route::post('/checkout/payment', [Customer\CheckoutController::class, 'completeTestPayment'])
        ->middleware('throttle:10,1')->name('checkout.test-payment');

    // Parcel delivery / personal pickup: asks for pickup + drop-off addresses and phones
    Route::get('/request/{type}', [Customer\DeliveryRequestController::class, 'create'])
        ->whereIn('type', ['parcel_delivery', 'personal_pickup'])->name('request.create');
    Route::post('/request/{type}', [Customer\DeliveryRequestController::class, 'store'])
        ->whereIn('type', ['parcel_delivery', 'personal_pickup'])->middleware('throttle:10,1')->name('request.store');

    Route::get('/orders', [Customer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/tracking', [Customer\OrderController::class, 'tracking'])->name('orders.tracking');
    Route::patch('/orders/{order}/cancel', [Customer\OrderActionController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/reorder', [Customer\OrderActionController::class, 'reorder'])->name('orders.reorder');
    Route::post('/orders/{order}/review', [Customer\OrderActionController::class, 'review'])->name('orders.review');

    // Account
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::get('/addresses', [Customer\AddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [Customer\AddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{address}', [Customer\AddressController::class, 'update'])->name('addresses.update');
    Route::patch('/addresses/{address}/default', [Customer\AddressController::class, 'makeDefault'])->name('addresses.default');
    Route::delete('/addresses/{address}', [Customer\AddressController::class, 'destroy'])->name('addresses.destroy');
});

Route::middleware(['auth', 'role:driver'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'driver'])->name('dashboard');
    Route::patch('/availability', [Driver\AvailabilityController::class, 'update'])->name('availability');
    Route::post('/location', [Driver\LocationController::class, 'store'])->middleware('throttle:60,1')->name('location');

    Route::get('/deliveries', [Driver\DeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/deliveries/{delivery}', [Driver\DeliveryController::class, 'show'])->name('deliveries.show');
    Route::get('/deliveries/{delivery}/tracking', [Driver\DeliveryController::class, 'tracking'])->name('deliveries.tracking');
    Route::patch('/deliveries/{delivery}/{action}', [Driver\DeliveryController::class, 'transition'])
        ->whereIn('action', array_keys(Driver\DeliveryController::ACTIONS))->name('deliveries.transition');
});

Route::middleware(['auth', 'role:merchant'])->prefix('merchant')->name('merchant.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'merchant'])->name('dashboard');
    Route::get('/profile', [Merchant\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Merchant\ProfileController::class, 'update'])->name('profile.update');

    Route::resource('products', Merchant\ProductController::class)->except(['show']);
    Route::patch('/products/{product}/toggle', [Merchant\ProductController::class, 'toggle'])->name('products.toggle');

    Route::get('/orders', [Merchant\OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/{action}', [Merchant\OrderController::class, 'transition'])
        ->whereIn('action', ['confirm', 'prepare', 'ready', 'reject'])->name('orders.transition');
});

// Unknown addresses go through the web middleware too, so the 404 page is in the visitor's language.
Route::fallback(fn () => abort(404));
