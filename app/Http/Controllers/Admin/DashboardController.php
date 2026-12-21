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

        $statusAset = Pc::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total' => (int) $statusAset->sum(),
            'tersedia' => (int) ($statusAset['tersedia'] ?? 0),
            'dipinjam' => (int) ($statusAset['dipinjam'] ?? 0),
            'maintenance' => (int) ($statusAset['maintenance'] ?? 0),
            'menunggu' => Peminjaman::where('status', 'menunggu')->count(),
            'laporan' => Laporan::whereIn('status', ['menunggu', 'diproses'])->count(),
        ];

        $jumlahPerRole = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $totalPengguna = (int) $jumlahPerRole->sum();
        $totalMahasiswa = (int) ($jumlahPerRole['mahasiswa'] ?? 0);
        $totalLaboran = (int) ($jumlahPerRole['laboran'] ?? 0);

        $pengajuanTerbaru = Peminjaman::with(['user:id,name', 'pc:id,kode_pc,nama_perangkat'])
            ->latest()
            ->take(5)
            ->get([
                'id',
                'user_id',
                'pc_id',
                'kode_booking',
                'jam_mulai',
                'jam_selesai',
                'status',
                'created_at',
            ]);

        $laporanTerbaru = Laporan::with(['user:id,name', 'pc:id,kode_pc,nama_perangkat'])
            ->latest()
            ->take(3)
            ->get([
                'id',
                'user_id',
                'pc_id',
                'kategori_masalah',
                'status',
                'created_at',
            ]);

        $aktivitasTerbaru = ActivityLog::with('user:id,name')
            ->latest()
            ->take(6)
            ->get(['id', 'user_id', 'aksi', 'keterangan', 'created_at']);

        $notifikasiBelumDibaca = AppNotification::where('user_id', Auth::id())
            ->unread()
            ->count();

        $peminjamanAktifHariIni = Peminjaman::where('status', 'aktif')
            ->whereDate('tanggal_pinjam', today())
            ->count();

        $navMenunggu = $stats['menunggu'];
        $navLaporan = $stats['laporan'];
        $navNotifikasi = $notifikasiBelumDibaca;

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
            'navMenunggu',
            'navLaporan',
            'navNotifikasi',
        ));
    }
}
