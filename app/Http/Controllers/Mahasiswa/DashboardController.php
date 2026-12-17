<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        Peminjaman::sinkronkanStatusWaktu();

        $user = Auth::user();

        $ringkasan = [
            'aktif' => Peminjaman::where('user_id', $user->id)->where('status', 'aktif')->count(),
            'menunggu' => Peminjaman::where('user_id', $user->id)->where('status', 'menunggu')->count(),
            'disetujui' => Peminjaman::where('user_id', $user->id)->where('status', 'disetujui')->count(),
            'selesai' => Peminjaman::where('user_id', $user->id)->where('status', 'selesai')->count(),
            'laporan' => Laporan::where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'diproses'])
                ->count(),
        ];

        $aset = [
            'total' => Pc::count(),
            'tersedia' => Pc::where('status', 'tersedia')->count(),
            'dipinjam' => Pc::where('status', 'dipinjam')->count(),
            'maintenance' => Pc::where('status', 'maintenance')->count(),
        ];

        $peminjamanAktif = Peminjaman::with('pc')
            ->where('user_id', $user->id)
            ->whereIn('status', ['aktif', 'disetujui'])
            ->orderBy('tanggal_pinjam')
            ->take(2)
            ->get();

        $peminjamanTerbaru = Peminjaman::with('pc')
            ->where('user_id', $user->id)
            ->latest()
            ->take(4)
            ->get();

        $laporanTerbaru = Laporan::with('pc')
            ->where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get();

        $notifikasiBelumDibaca = AppNotification::where('user_id', $user->id)
            ->unread()
            ->count();

        return view('mahasiswa.dashboard', compact(
            'ringkasan',
            'aset',
            'peminjamanAktif',
            'peminjamanTerbaru',
            'laporanTerbaru',
            'notifikasiBelumDibaca',
        ));
    }
}
