<?php

use App\Http\Controllers\Admin\KasirDashboardController;
use App\Http\Controllers\Admin\ManagerialCrudController;
use App\Http\Controllers\Admin\MilestoneTestController;
use App\Http\Controllers\Admin\PosOrderController;
use App\Http\Controllers\Api\SeatMapController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Buyer\PortalController;
use Illuminate\Support\Facades\Route;

// ===== Root & Auth =====
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isKasir()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('buyer.browse');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');

    Route::get('/register-tenant', [AuthController::class, 'showTenantRegister'])->name('register.tenant');
    Route::post('/register-tenant', [AuthController::class, 'registerTenant'])->middleware('throttle:5,1')->name('register.tenant.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ===== Shared Authenticated API & Receipt =====
Route::middleware('auth')->group(function () {
    Route::get('/api/showtimes/{jadwal}/seats', [SeatMapController::class, 'show'])->name('api.seats.show');
    Route::post('/api/showtimes/{jadwal}/seats/{seatId}/lock', [SeatMapController::class, 'lock'])->middleware('throttle:60,1')->name('api.seats.lock');
    Route::delete('/api/showtimes/{jadwal}/seats/{seatId}/lock', [SeatMapController::class, 'release'])->middleware('throttle:60,1')->name('api.seats.release');

    Route::get('/orders/{pesanan}/receipt', [PosOrderController::class, 'receipt'])->name('orders.receipt');
});

// ===== Peran 1: Kasir (as Admin) — 1-Page 3-Context Dashboard & CRUD =====
Route::middleware(['auth', 'role:kasir'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports/export', [KasirDashboardController::class, 'exportReportCsv'])->name('reports.export');

    // Konteks 1: POS Pemesanan & Gate Check-In (terhubung ke SP, Function, Trigger)
    Route::post('/pos/checkout', [PosOrderController::class, 'checkout'])->name('pos.checkout');
    Route::post('/pos/orders/{pesanan}/pay', [PosOrderController::class, 'markPaid'])->name('pos.orders.pay');
    Route::post('/pos/orders/{pesanan}/cancel', [PosOrderController::class, 'cancel'])->name('pos.orders.cancel');
    Route::post('/pos/tickets/checkin', [PosOrderController::class, 'checkInTicket'])->name('pos.tickets.checkin');

    // Konteks 2: CRUD Manajerial (tabel master/dasar + SaaS tenant master)
    Route::any('/crud/transactional-redirect', [ManagerialCrudController::class, 'redirectTransactional'])->name('crud.transactional-redirect');

    Route::post('/crud/cinemas', [ManagerialCrudController::class, 'storeCinema'])->name('crud.cinemas.store');
    Route::put('/crud/cinemas/{cinema}', [ManagerialCrudController::class, 'updateCinema'])->name('crud.cinemas.update');
    Route::delete('/crud/cinemas/{cinema}', [ManagerialCrudController::class, 'destroyCinema'])->name('crud.cinemas.destroy');

    Route::post('/crud/seat-tiers', [ManagerialCrudController::class, 'storeSeatTier'])->name('crud.seat-tiers.store');
    Route::put('/crud/seat-tiers/{tier}', [ManagerialCrudController::class, 'updateSeatTier'])->name('crud.seat-tiers.update');
    Route::delete('/crud/seat-tiers/{tier}', [ManagerialCrudController::class, 'destroySeatTier'])->name('crud.seat-tiers.destroy');

    Route::post('/crud/staff', [ManagerialCrudController::class, 'storeStaff'])->name('crud.staff.store');
    Route::delete('/crud/staff/{staff}', [ManagerialCrudController::class, 'destroyStaff'])->name('crud.staff.destroy');

    Route::post('/crud/pelanggan', [ManagerialCrudController::class, 'storePelanggan'])->name('crud.pelanggan.store');
    Route::put('/crud/pelanggan/{pelanggan}', [ManagerialCrudController::class, 'updatePelanggan'])->name('crud.pelanggan.update');
    Route::delete('/crud/pelanggan/{pelanggan}', [ManagerialCrudController::class, 'destroyPelanggan'])->name('crud.pelanggan.destroy');

    Route::post('/crud/movie', [ManagerialCrudController::class, 'storeMovie'])->name('crud.movie.store');
    Route::put('/crud/movie/{movie}', [ManagerialCrudController::class, 'updateMovie'])->name('crud.movie.update');
    Route::delete('/crud/movie/{movie}', [ManagerialCrudController::class, 'destroyMovie'])->name('crud.movie.destroy');

    Route::post('/crud/studios', [ManagerialCrudController::class, 'storeStudio'])->name('crud.studios.store');
    Route::put('/crud/studios/{studio}', [ManagerialCrudController::class, 'updateStudioGrid'])->name('crud.studios.update');
    Route::put('/crud/studio-seats/{seat}', [ManagerialCrudController::class, 'updateStudioSeat'])->name('crud.studio-seats.update');
    Route::delete('/crud/studios/{studio}', [ManagerialCrudController::class, 'destroyStudio'])->name('crud.studios.destroy');

    Route::post('/crud/jadwal', [ManagerialCrudController::class, 'storeJadwal'])->name('crud.jadwal.store');
    Route::put('/crud/jadwal/{jadwal}', [ManagerialCrudController::class, 'updateJadwal'])->name('crud.jadwal.update');
    Route::delete('/crud/jadwal/{jadwal}', [ManagerialCrudController::class, 'destroyJadwal'])->name('crud.jadwal.destroy');

    Route::post('/crud/fnb', [ManagerialCrudController::class, 'storeFnb'])->name('crud.fnb.store');
    Route::put('/crud/fnb/{fnb}', [ManagerialCrudController::class, 'updateFnb'])->name('crud.fnb.update');
    Route::delete('/crud/fnb/{fnb}', [ManagerialCrudController::class, 'destroyFnb'])->name('crud.fnb.destroy');

    // Konteks 3: Milestone 1-4 & Pengujian
    Route::post('/milestone/benchmark', [MilestoneTestController::class, 'runBenchmark'])->middleware('throttle:15,1')->name('milestone.benchmark');
    Route::post('/milestone/deadlock', [MilestoneTestController::class, 'runDeadlock'])->middleware('throttle:15,1')->name('milestone.deadlock');
    Route::post('/milestone/event', [MilestoneTestController::class, 'runEvent'])->middleware('throttle:15,1')->name('milestone.event');
});

// ===== Peran 2: Pembeli — Portal Pemesanan Mandiri =====
Route::middleware(['auth', 'role:pembeli'])->group(function () {
    Route::get('/browse', [PortalController::class, 'browse'])->name('buyer.browse');
    Route::get('/browse/showtimes/{jadwal}', [PortalController::class, 'showtime'])->name('buyer.showtime');
    Route::post('/browse/checkout', [PortalController::class, 'checkout'])->name('buyer.checkout');
    Route::get('/my-orders', [PortalController::class, 'myOrders'])->name('buyer.orders');
});
