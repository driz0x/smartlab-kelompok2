<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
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

            $data = $view->getData();
            $nav = [];

            if (! array_key_exists('navMenunggu', $data)) {
                $nav['navMenunggu'] = Peminjaman::where('status', 'menunggu')->count();
            }

            if (! array_key_exists('navLaporan', $data)) {
                $nav['navLaporan'] = Laporan::whereIn('status', ['menunggu', 'diproses'])->count();
            }

            if (! array_key_exists('navNotifikasi', $data)) {
                $nav['navNotifikasi'] = AppNotification::where('user_id', Auth::id())->unread()->count();
            }

            if ($nav !== []) {
                $view->with($nav);
            }
        });

        View::composer('mahasiswa.partials.modal-peminjaman', function ($view) {
            $data = $view->getData();

            if (! array_key_exists('pcsModal', $data)) {
                $view->with('pcsModal', Pc::where('status', 'tersedia')->orderBy('kode_pc')->get());
            }

            if (! array_key_exists('bukaModal', $data)) {
                $view->with('bukaModal', (bool) session('buka_modal_peminjaman', false));
            }

            if (! array_key_exists('pcModalTerpilih', $data)) {
                $view->with('pcModalTerpilih', null);
            }
        });

        View::composer('layouts.mahasiswa', function ($view) {
            if (! Auth::check()) {
                return;
            }

            $data = $view->getData();
            $nav = [];

            if (! array_key_exists('navNotifikasi', $data)) {
                $nav['navNotifikasi'] = AppNotification::where('user_id', Auth::id())->unread()->count();
            }

            if (! array_key_exists('navPeminjamanAktif', $data)) {
                $nav['navPeminjamanAktif'] = Peminjaman::where('user_id', Auth::id())
                    ->whereIn('status', ['aktif', 'disetujui'])
                    ->count();
            }

            if ($nav !== []) {
                $view->with($nav);
            }
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
