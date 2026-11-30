<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PublicTrackController;
use App\Http\Controllers\Web\ShipmentController;
use Illuminate\Support\Facades\Route;

// Halaman pertama langsung masuk ke Login (atau Dashboard jika sudah login)
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Halaman lacak resi publik opsional
Route::get('/lacak', [PublicTrackController::class, 'index'])->name('public.track');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Manajemen Pengiriman (Operator & Admin)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking'])->name('shipments.tracking.store');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'reportException'])->name('shipments.exceptions.store');
        Route::patch('/exceptions/{exception}', [ShipmentController::class, 'updateException'])->name('exceptions.update');
    });

    // Daftar & Detail Pengiriman (Policy memeriksa kepemilikan Customer)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');

    // Panel Kontrol Administrator
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/carriers', [AdminController::class, 'carriers'])->name('carriers');
        Route::post('/carriers', [AdminController::class, 'storeCarrier'])->name('carriers.store');

        Route::get('/locations', [AdminController::class, 'locations'])->name('locations');
        Route::post('/locations', [AdminController::class, 'storeLocation'])->name('locations.store');
        Route::get('/locations/geocode', [AdminController::class, 'geocodeProxy'])->name('locations.geocode');

        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::patch('/users/{user}', [AdminController::class, 'updateUserRole'])->name('users.update');

        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');

        Route::get('/audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs');
    });
});
