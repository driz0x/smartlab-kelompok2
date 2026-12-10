<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PcController;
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

    Route::post('/pcs', [PcController::class, 'store'])->name('pcs.store');
    Route::patch('/pcs/{pc}/status', [PcController::class, 'updateStatus'])->name('pcs.updateStatus');
    Route::delete('/pcs/{pc}', [PcController::class, 'destroy'])->name('pcs.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

require __DIR__.'/auth.php';