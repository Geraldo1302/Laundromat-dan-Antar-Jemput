<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MODUL IV — REST API WashGo (versi 1)  ->  /api/v1/...
|--------------------------------------------------------------------------
| Publik        : services, zones, track/{kode}
| Auth          : auth/register, auth/login, auth/me, auth/logout   (Bearer token)
| Pelanggan     : orders
| Petugas/Admin : staff/orders
| Admin         : admin/stats, admin/services
*/
Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    // ---- Publik ----
    Route::get('services', [V1\CatalogController::class, 'services'])->name('services');
    Route::get('shipping/tariff', [V1\ShippingController::class, 'tariff'])->name('shipping.tariff');
    Route::get('shipping/quote', [V1\ShippingController::class, 'quote'])->name('shipping.quote');
    Route::get('weather', [V1\WeatherController::class, 'show'])->name('weather');
    Route::get('track/{code}', [V1\CatalogController::class, 'track'])->middleware('throttle:track')->name('track');

    // ---- Autentikasi ----
    Route::post('auth/register', [V1\AuthController::class, 'register'])->middleware('throttle:register')->name('auth.register');
    Route::post('auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware('auth.token')->group(function () {
        Route::get('auth/me', [V1\AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');

        // ---- Pelanggan ----
        Route::get('addresses', [V1\AddressController::class, 'index'])->middleware('role:customer')->name('addresses.index');
        Route::middleware('role:customer')->group(function () {
            Route::get('orders', [V1\OrderController::class, 'index'])->name('orders.index');
            Route::post('orders', [V1\OrderController::class, 'store'])->name('orders.store');
            Route::get('orders/{order}', [V1\OrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/cancel', [V1\OrderController::class, 'cancel'])->name('orders.cancel');
        });

        // ---- Petugas & Admin ----
        Route::middleware('role:staff,admin')->prefix('staff')->name('staff.')->group(function () {
            Route::get('orders', [V1\StaffOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [V1\StaffOrderController::class, 'show'])->name('orders.show');

            // Semua aksi proses outlet HANYA staff — admin hanya melihat (GET).
            Route::middleware('role:staff')->group(function () {
                Route::post('orders/{order}/confirm', [V1\StaffOrderController::class, 'confirm'])->name('orders.confirm');
                Route::post('orders/{order}/receive', [V1\StaffOrderController::class, 'receive'])->name('orders.receive');
                Route::post('orders/{order}/handover', [V1\StaffOrderController::class, 'handover'])->name('orders.handover');
                Route::post('orders/{order}/weigh', [V1\StaffOrderController::class, 'weigh'])->name('orders.weigh');
                Route::post('orders/{order}/advance', [V1\StaffOrderController::class, 'advance'])->name('orders.advance');
                Route::post('orders/{order}/pay', [V1\StaffOrderController::class, 'pay'])->name('orders.pay');
            });
        });

        // ---- Kurir ----
        Route::middleware('role:courier')->prefix('courier')->name('courier.')->group(function () {
            Route::get('tasks', [V1\CourierTaskController::class, 'index'])->name('tasks.index');
            Route::post('orders/{order}/picked-up', [V1\CourierTaskController::class, 'pickedUp'])->name('picked-up');
            Route::post('orders/{order}/delivered', [V1\CourierTaskController::class, 'delivered'])->name('delivered');
        });

        // ---- Admin ----
        Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
            Route::post('orders/{order}/assign', [V1\AdminController::class, 'assign'])->name('orders.assign');
            Route::get('stats', [V1\AdminController::class, 'stats'])->name('stats');
            Route::get('services', [V1\AdminController::class, 'services'])->name('services.index');
            Route::post('services', [V1\AdminController::class, 'storeService'])->name('services.store');
            Route::put('services/{service}', [V1\AdminController::class, 'updateService'])->name('services.update');
            Route::delete('services/{service}', [V1\AdminController::class, 'destroyService'])->name('services.destroy');
        });
    });
});