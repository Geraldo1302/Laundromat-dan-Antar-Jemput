<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\CourierRegistrationController;
use App\Http\Controllers\Courier;
use App\Http\Controllers\Customer;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\DeliveryProofController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpaController;
use App\Http\Controllers\Staff;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', LandingController::class)->name('landing');
Route::get('/track', TrackController::class)->middleware('throttle:track')->name('track');
Route::get('/spa', SpaController::class)->name('spa');   // MODUL VII

/*
|--------------------------------------------------------------------------
| MODUL V — Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    // Pilih jenis akun -> formulir pelanggan atau formulir kurir (SOP)
    Route::get('/register', [AuthController::class, 'chooseRegister'])->name('register');
    Route::get('/register/pelanggan', [AuthController::class, 'showRegister'])->name('register.customer');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::get('/register/kurir', [CourierRegistrationController::class, 'create'])->name('register.courier');
    Route::post('/register/kurir', [CourierRegistrationController::class, 'store'])->middleware('throttle:register')->name('register.courier.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Bukti pembayaran (terotorisasi) & notifikasi lonceng
    Route::get('/payment-proof/{order}', [PaymentProofController::class, 'show'])->name('payment-proof.show');
    Route::get('/delivery-proof/{order}', [DeliveryProofController::class, 'show'])->name('delivery-proof.show');
    Route::get('/notifications/{id}', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| Area Pelanggan  /dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:customer'])->prefix('dashboard')->name('customer.')->group(function () {
    Route::get('/', Customer\DashboardController::class)->name('dashboard');
    Route::get('/orders/create', [Customer\OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [Customer\OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/bayar', [Customer\OrderController::class, 'paymentPage'])->name('orders.payment-page');
    Route::post('/orders/{order}/payment-proof', [Customer\OrderController::class, 'uploadPaymentProof'])->name('orders.payment-proof');
    Route::post('/orders/{order}/cancel', [Customer\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/orders/{order}/nota', [Customer\OrderController::class, 'nota'])->name('orders.nota');
    Route::post('/orders/{order}/review', [Customer\ReviewController::class, 'store'])->name('orders.review');

    // Riwayat transaksi & pembayaran
    Route::get('/pembayaran', [Customer\PaymentController::class, 'index'])->name('payments.index');
    Route::post('/pembayaran/{order}/bayar', [Customer\PaymentController::class, 'pay'])->name('payments.pay');

    // Alamat tersimpan (dipilih lewat peta)
    Route::get('/alamat', [Customer\AddressController::class, 'index'])->name('addresses.index');
    Route::get('/alamat/baru', [Customer\AddressController::class, 'create'])->name('addresses.create');
    Route::post('/alamat', [Customer\AddressController::class, 'store'])->name('addresses.store');
    Route::get('/alamat/{address}/edit', [Customer\AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('/alamat/{address}', [Customer\AddressController::class, 'update'])->name('addresses.update');
    Route::patch('/alamat/{address}/utama', [Customer\AddressController::class, 'default'])->name('addresses.default');
    Route::delete('/alamat/{address}', [Customer\AddressController::class, 'destroy'])->name('addresses.destroy');
});

/*
|--------------------------------------------------------------------------
| Area Petugas  /staff
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:staff,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [Staff\QueueController::class, 'index'])->name('queue');

    // Semua proses outlet (konfirmasi, terima, timbang, cuci/setrika, serah terima) & konfirmasi pembayaran HANYA untuk staff — admin hanya melihat.
    Route::middleware('role:staff')->group(function () {
        Route::post('/orders/{order}/receive', [Staff\QueueController::class, 'receive'])->name('orders.receive');
        Route::post('/orders/{order}/handover', [Staff\QueueController::class, 'handover'])->name('orders.handover');
        Route::post('/orders/{order}/weigh', [Staff\QueueController::class, 'weigh'])->name('orders.weigh');
        Route::post('/orders/{order}/advance', [Staff\QueueController::class, 'advance'])->name('orders.advance');
        Route::post('/orders/{order}/confirm', [Staff\QueueController::class, 'confirm'])->name('orders.confirm');
        Route::post('/orders/{order}/pay', [Staff\QueueController::class, 'pay'])->name('orders.pay');
        Route::patch('/orders/{order}/payment/approve', [Admin\PaymentVerificationController::class, 'approve'])->name('orders.payment.approve');
        Route::patch('/orders/{order}/payment/reject', [Admin\PaymentVerificationController::class, 'reject'])->name('orders.payment.reject');
    });

    Route::get('/orders/{order}/nota', [Customer\OrderController::class, 'nota'])->name('orders.nota');
});

/*
|--------------------------------------------------------------------------
| Area Kurir  /courier
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:courier'])->prefix('courier')->name('courier.')->group(function () {
    Route::get('/', [Courier\TaskController::class, 'index'])->name('dashboard');
    Route::get('/sop', [Courier\SopController::class, 'show'])->name('sop');
    Route::post('/sop', [Courier\SopController::class, 'store'])->name('sop.store');
    Route::post('/orders/{order}/picked-up', [Courier\TaskController::class, 'pickedUp'])->name('orders.picked-up');
    Route::post('/orders/{order}/reject-pickup', [Courier\TaskController::class, 'rejectPickup'])->name('orders.reject-pickup');
    Route::post('/orders/{order}/delivered', [Courier\TaskController::class, 'delivered'])->name('orders.delivered');
});

/*
|--------------------------------------------------------------------------
| Area Admin  /admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('services', Admin\ServiceController::class)->except('show');
    Route::resource('zones', Admin\ZoneController::class)->except('show');
    Route::resource('users', Admin\UserController::class)->except('show');
    Route::resource('customers', Admin\CustomerController::class)->parameters(['customers' => 'user']);
    Route::get('/courier-applications', [Admin\CourierApplicationController::class, 'index'])->name('courier-applications.index');
    Route::get('/courier-applications/{profile}', [Admin\CourierApplicationController::class, 'show'])->name('courier-applications.show');
    Route::get('/courier-applications/{profile}/documents/{type}', [Admin\CourierApplicationController::class, 'document'])->name('courier-applications.document');
    Route::post('/courier-applications/{profile}/approve', [Admin\CourierApplicationController::class, 'approve'])->name('courier-applications.approve');
    Route::post('/courier-applications/{profile}/reject', [Admin\CourierApplicationController::class, 'reject'])->name('courier-applications.reject');
    Route::resource('couriers', Admin\CourierController::class)->parameters(['couriers' => 'user']);

    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/assignments', [Admin\AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/orders/{order}/assign', [Admin\AssignmentController::class, 'store'])->name('assignments.store');

    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');


    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [Admin\ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/print', [Admin\ReportController::class, 'print'])->name('reports.print');
});