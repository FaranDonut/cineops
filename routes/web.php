<?php

use App\Http\Controllers\Admin\KasirDashboardController;
use App\Http\Controllers\Admin\ManagerialCrudController;
use App\Http\Controllers\Admin\MilestoneTestController;
use App\Http\Controllers\Admin\PosOrderController;
use App\Http\Controllers\Api\SeatMapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Buyer\PortalController;
use App\Support\PosSession;
use Illuminate\Support\Facades\Route;

// ===== Root & Auth (Session-based 2 Peran pada DB 7-Tabel ERD) =====
Route::get('/', function () {
    if (! PosSession::check()) {
        return redirect()->route('login');
    }

    return PosSession::isKasir()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('buyer.browse');
})->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:pos-auth')->name('login.submit');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:pos-auth')->name('register.submit');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ===== Shared Authenticated API & Receipt (Kasir atau Pembeli) =====
Route::middleware('role:kasir,pembeli')->group(function () {
    Route::get('/api/showtimes/{jadwal}/seats', [SeatMapController::class, 'show'])->name('api.seats.show');
    Route::post('/api/showtimes/{jadwal}/seats/{seatCode}/lock', [SeatMapController::class, 'lock'])->middleware('throttle:pos-api')->name('api.seats.lock');
    Route::delete('/api/showtimes/{jadwal}/seats/{seatCode}/lock', [SeatMapController::class, 'release'])->middleware('throttle:pos-api')->name('api.seats.release');

    Route::get('/orders/{pesanan}/receipt', [PosOrderController::class, 'receipt'])->name('orders.receipt');
});

// ===== Peran 1: Kasir (as Admin) — 1-Halaman 3-Konteks =====
Route::middleware('role:kasir')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports/export', [KasirDashboardController::class, 'exportReportCsv'])->name('reports.export');

    // Konteks 1: POS Pemesanan (SP, Function, Trigger)
    Route::post('/pos/checkout', [PosOrderController::class, 'checkout'])->name('pos.checkout');
    Route::post('/pos/orders/{pesanan}/pay', [PosOrderController::class, 'markPaid'])->name('pos.orders.pay');
    Route::post('/pos/orders/{pesanan}/cancel', [PosOrderController::class, 'cancel'])->name('pos.orders.cancel');

    // Konteks 2: CRUD Manajerial (4 tabel master ERD)
    Route::any('/crud/transactional-redirect', [ManagerialCrudController::class, 'redirectTransactional'])->name('crud.transactional-redirect');

    Route::post('/crud/movie', [ManagerialCrudController::class, 'storeMovie'])->name('crud.movie.store');
    Route::put('/crud/movie/{movie}', [ManagerialCrudController::class, 'updateMovie'])->name('crud.movie.update');
    Route::delete('/crud/movie/{movie}', [ManagerialCrudController::class, 'destroyMovie'])->name('crud.movie.destroy');

    Route::post('/crud/jadwal', [ManagerialCrudController::class, 'storeJadwal'])->name('crud.jadwal.store');
    Route::put('/crud/jadwal/{jadwal}', [ManagerialCrudController::class, 'updateJadwal'])->name('crud.jadwal.update');
    Route::delete('/crud/jadwal/{jadwal}', [ManagerialCrudController::class, 'destroyJadwal'])->name('crud.jadwal.destroy');

    Route::post('/crud/fnb', [ManagerialCrudController::class, 'storeFnb'])->name('crud.fnb.store');
    Route::put('/crud/fnb/{fnb}', [ManagerialCrudController::class, 'updateFnb'])->name('crud.fnb.update');
    Route::delete('/crud/fnb/{fnb}', [ManagerialCrudController::class, 'destroyFnb'])->name('crud.fnb.destroy');

    Route::post('/crud/pelanggan', [ManagerialCrudController::class, 'storePelanggan'])->name('crud.pelanggan.store');
    Route::put('/crud/pelanggan/{pelanggan}', [ManagerialCrudController::class, 'updatePelanggan'])->name('crud.pelanggan.update');
    Route::delete('/crud/pelanggan/{pelanggan}', [ManagerialCrudController::class, 'destroyPelanggan'])->name('crud.pelanggan.destroy');

    // Konteks 3: Milestone 1-4 & Pengujian
    Route::post('/milestone/benchmark', [MilestoneTestController::class, 'runBenchmark'])->middleware('throttle:pos-milestone')->name('milestone.benchmark');
    Route::post('/milestone/deadlock', [MilestoneTestController::class, 'runDeadlock'])->middleware('throttle:pos-milestone')->name('milestone.deadlock');
    Route::post('/milestone/event', [MilestoneTestController::class, 'runEvent'])->middleware('throttle:pos-milestone')->name('milestone.event');
});

// ===== Peran 2: Pembeli — Portal Pemesanan Mandiri =====
Route::middleware('role:pembeli')->group(function () {
    Route::get('/browse', [PortalController::class, 'browse'])->name('buyer.browse');
    Route::get('/browse/showtimes/{jadwal}', [PortalController::class, 'showtime'])->name('buyer.showtime');
    Route::post('/browse/checkout', [PortalController::class, 'checkout'])->name('buyer.checkout');
    Route::get('/my-orders', [PortalController::class, 'myOrders'])->name('buyer.orders');
});
