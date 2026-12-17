<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        Peminjaman::sinkronkanStatusWaktu();

        $stats = [
            'total' => Pc::count(),
            'tersedia' => Pc::where('status', 'tersedia')->count(),
            'dipinjam' => Pc::where('status', 'dipinjam')->count(),
            'maintenance' => Pc::where('status', 'maintenance')->count(),
            'menunggu' => Peminjaman::where('status', 'menunggu')->count(),
            'laporan' => Laporan::whereIn('status', ['menunggu', 'diproses'])->count(),
        ];

        $totalPengguna = User::count();
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();
        $totalLaboran = User::where('role', 'laboran')->count();

        $pengajuanTerbaru = Peminjaman::with(['user', 'pc'])
            ->latest()
            ->take(5)
            ->get();

        $laporanTerbaru = Laporan::with(['user', 'pc'])
            ->latest()
            ->take(3)
            ->get();

        $aktivitasTerbaru = ActivityLog::with('user')
            ->latest()
            ->take(6)
            ->get();

        $notifikasiBelumDibaca = AppNotification::where('user_id', Auth::id())
            ->unread()
            ->count();

        $peminjamanAktifHariIni = Peminjaman::where('status', 'aktif')
            ->whereDate('tanggal_pinjam', today())
            ->count();

        return view('admin.dashboard', compact(
            'stats',
            'totalPengguna',
            'totalMahasiswa',
            'totalLaboran',
            'pengajuanTerbaru',
            'laporanTerbaru',
            'aktivitasTerbaru',
            'notifikasiBelumDibaca',
            'peminjamanAktifHariIni',
        ));
    }
}
