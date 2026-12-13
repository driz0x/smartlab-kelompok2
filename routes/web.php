<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PcController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->role === 'laboran'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('home');
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return Auth::user()->role === 'laboran'
        ? redirect()->route('admin.dashboard')
        : redirect()->route('home');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::get('/home', function () {
        return view('dashboard');
    })->name('home');
});

Route::middleware(['auth', 'role:laboran'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kelola Aset & QR Code
    Route::get('/pcs', [PcController::class, 'index'])->name('pcs.index');
    Route::post('/pcs', [PcController::class, 'store'])->name('pcs.store');
    Route::put('/pcs/{pc}', [PcController::class, 'update'])->name('pcs.update');
    Route::patch('/pcs/{pc}/status', [PcController::class, 'updateStatus'])->name('pcs.updateStatus');
    Route::delete('/pcs/{pc}', [PcController::class, 'destroy'])->name('pcs.destroy');

    // Persetujuan Peminjaman
    Route::get('/peminjamans', [PeminjamanController::class, 'index'])->name('peminjamans.index');
    Route::post('/peminjamans/{peminjaman}/setujui', [PeminjamanController::class, 'approve'])->name('peminjamans.approve');
    Route::post('/peminjamans/{peminjaman}/tolak', [PeminjamanController::class, 'reject'])->name('peminjamans.reject');

    // Pemeliharaan / Laporan Kerusakan
    Route::get('/laporans', [LaporanController::class, 'index'])->name('laporans.index');
    Route::post('/laporans/{laporan}/proses', [LaporanController::class, 'process'])->name('laporans.process');
    Route::post('/laporans/{laporan}/selesai', [LaporanController::class, 'complete'])->name('laporans.complete');

    // Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Profil Laboran
    Route::get('/profile', [AdminProfileController::class, 'index'])->name('profile');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');

    // Manajemen Pengguna
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

require __DIR__.'/auth.php';
