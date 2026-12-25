<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PcController;
use App\Http\Controllers\Admin\PeminjamanController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\KatalogController;
use App\Http\Controllers\Mahasiswa\LaporanController as MahasiswaLaporanController;
use App\Http\Controllers\Mahasiswa\NotificationController as MahasiswaNotificationController;
use App\Http\Controllers\Mahasiswa\PeminjamanController as MahasiswaPeminjamanController;
use App\Http\Controllers\Mahasiswa\ProfileController as MahasiswaProfileController;
use App\Http\Controllers\Mahasiswa\ScanController;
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
    Route::get('/home', [MahasiswaDashboardController::class, 'index'])->name('home');

    // Katalog perangkat
    Route::get('/katalog', [KatalogController::class, 'index'])->name('mahasiswa.katalog.index');
    Route::get('/katalog/{pc}', [KatalogController::class, 'show'])->name('mahasiswa.katalog.show');

    // Reservasi & riwayat peminjaman
    Route::get('/peminjaman', [MahasiswaPeminjamanController::class, 'index'])->name('mahasiswa.peminjaman.index');
    Route::get('/peminjaman/cek-status', [MahasiswaPeminjamanController::class, 'checkStatus'])->name('mahasiswa.peminjaman.checkStatus');
    Route::get('/peminjaman/ajukan', [MahasiswaPeminjamanController::class, 'create'])->name('mahasiswa.peminjaman.create');
    Route::post('/peminjaman', [MahasiswaPeminjamanController::class, 'store'])->name('mahasiswa.peminjaman.store');
    Route::post('/peminjaman/{peminjaman}/batalkan', [MahasiswaPeminjamanController::class, 'cancel'])->name('mahasiswa.peminjaman.cancel');
    Route::post('/peminjaman/{peminjaman}/selesai', [MahasiswaPeminjamanController::class, 'complete'])->name('mahasiswa.peminjaman.complete');

    // Scan QR & pelaporan kerusakan
    Route::get('/scan', [ScanController::class, 'index'])->name('mahasiswa.scan.index');
    Route::get('/scan/cari', [ScanController::class, 'lookup'])->name('mahasiswa.scan.lookup');
    Route::get('/laporan', [MahasiswaLaporanController::class, 'index'])->name('mahasiswa.laporan.index');
    Route::post('/laporan', [MahasiswaLaporanController::class, 'store'])->name('mahasiswa.laporan.store');

    // Notifikasi & profil
    Route::get('/notifikasi', [MahasiswaNotificationController::class, 'index'])->name('mahasiswa.notifications.index');
    Route::patch('/notifikasi/read-all', [MahasiswaNotificationController::class, 'markAllAsRead'])->name('mahasiswa.notifications.readAll');
    Route::patch('/notifikasi/{notification}/read', [MahasiswaNotificationController::class, 'markAsRead'])->name('mahasiswa.notifications.read');
    Route::get('/profil', [MahasiswaProfileController::class, 'index'])->name('mahasiswa.profile');
    Route::patch('/profil', [MahasiswaProfileController::class, 'update'])->name('mahasiswa.profile.update');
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
    Route::post('/peminjamans/{peminjaman}/selesai', [PeminjamanController::class, 'complete'])->name('peminjamans.complete');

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
