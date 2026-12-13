<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Peminjaman;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.admin', function ($view) {
            if (! Auth::check()) {
                return;
            }

            $view->with([
                'navMenunggu' => Peminjaman::where('status', 'menunggu')->count(),
                'navLaporan' => Laporan::whereIn('status', ['menunggu', 'diproses'])->count(),
                'navNotifikasi' => AppNotification::where('user_id', Auth::id())->unread()->count(),
            ]);
        });
    }
}
