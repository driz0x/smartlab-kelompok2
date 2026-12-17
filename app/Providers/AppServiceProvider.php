<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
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

            $view->with([
                'navNotifikasi' => AppNotification::where('user_id', Auth::id())->unread()->count(),
                'navPeminjamanAktif' => Peminjaman::where('user_id', Auth::id())
                    ->whereIn('status', ['aktif', 'disetujui'])
                    ->count(),
            ]);
        });

        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
