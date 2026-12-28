<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Pemilik\DashboardController as PemilikDashboardController;
use App\Http\Controllers\Pemilik\ReleaseLogController;
use App\Http\Controllers\Pemilik\RentalPeriodController;
use App\Http\Controllers\Pemilik\RoomController;
use App\Http\Controllers\Pemilik\RoomPriceController;
use App\Http\Controllers\Pemilik\TenantMappingController;
use App\Http\Controllers\Pemilik\TransactionController as PemilikTransactionController;
use App\Http\Controllers\Penyewa\DashboardController as PenyewaDashboardController;
use App\Http\Controllers\Penyewa\TransactionController as PenyewaTransactionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => Inertia::render('Welcome'))->name('welcome');

/*
|--------------------------------------------------------------------------
| Autentikasi (tamu)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

/*
|--------------------------------------------------------------------------
| Route untuk semua pengguna yang sudah login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Pintu masuk setelah login: diarahkan sesuai role.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');
});

/*
|--------------------------------------------------------------------------
| Modul Pemilik (role: pemilik)
|--------------------------------------------------------------------------
*/

Route::prefix('pemilik')
    ->name('pemilik.')
    ->middleware(['auth', 'role:pemilik'])
    ->group(function () {
        Route::get('/dashboard', [PemilikDashboardController::class, 'index'])->name('dashboard');

        // Transaksi & verifikasi pembayaran
        Route::get('/transaksi', [PemilikTransactionController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaction}/bukti', [PemilikTransactionController::class, 'proof'])->name('transaksi.bukti');
        Route::post('/transaksi/{transaction}/approve', [PemilikTransactionController::class, 'approve'])->name('transaksi.approve');
        Route::post('/transaksi/{transaction}/reject', [PemilikTransactionController::class, 'reject'])->name('transaksi.reject');

        // Peringatan jatuh tempo H-7 & lewat jatuh tempo
        Route::get('/jatuh-tempo', [PemilikTransactionController::class, 'dueSoon'])->name('jatuh-tempo');

        // Master periode sewa
        Route::get('/periode-sewa', [RentalPeriodController::class, 'index'])->name('periode-sewa.index');
        Route::post('/periode-sewa', [RentalPeriodController::class, 'store'])->name('periode-sewa.store');
        Route::put('/periode-sewa/{periodeSewa}', [RentalPeriodController::class, 'update'])->name('periode-sewa.update');
        Route::delete('/periode-sewa/{periodeSewa}', [RentalPeriodController::class, 'destroy'])->name('periode-sewa.destroy');

        // Master kamar
        Route::get('/kamar', [RoomController::class, 'index'])->name('kamar.index');
        Route::post('/kamar', [RoomController::class, 'store'])->name('kamar.store');
        Route::put('/kamar/{kamar}', [RoomController::class, 'update'])->name('kamar.update');
        Route::delete('/kamar/{kamar}', [RoomController::class, 'destroy'])->name('kamar.destroy');

        // Master harga (room_id x rental_period_id)
        Route::get('/harga', [RoomPriceController::class, 'index'])->name('harga.index');
        Route::post('/harga', [RoomPriceController::class, 'store'])->name('harga.store');
        Route::put('/harga/{harga}', [RoomPriceController::class, 'update'])->name('harga.update');
        Route::delete('/harga/{harga}', [RoomPriceController::class, 'destroy'])->name('harga.destroy');

        // Mapping penyewa ke kamar
        Route::get('/mapping', [TenantMappingController::class, 'index'])->name('mapping.index');
        Route::post('/mapping', [TenantMappingController::class, 'store'])->name('mapping.store');
        Route::delete('/mapping/{user}', [TenantMappingController::class, 'destroy'])->name('mapping.destroy');

        // Riwayat pelepasan kamar otomatis
        Route::get('/log-auto-release', [ReleaseLogController::class, 'index'])->name('log-auto-release.index');
    });

/*
|--------------------------------------------------------------------------
| Modul Penyewa (role: penyewa)
|--------------------------------------------------------------------------
*/

Route::prefix('penyewa')
    ->name('penyewa.')
    ->middleware(['auth', 'role:penyewa'])
    ->group(function () {
        Route::get('/dashboard', [PenyewaDashboardController::class, 'index'])->name('dashboard');

        Route::get('/transaksi', [PenyewaTransactionController::class, 'index'])->name('transaksi.index');
        Route::post('/transaksi', [PenyewaTransactionController::class, 'store'])->name('transaksi.store');
        Route::get('/transaksi/{transaction}/bukti', [PenyewaTransactionController::class, 'proof'])->name('transaksi.bukti');
    });
