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

        $statusPeminjaman = Peminjaman::where('user_id', $user->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ringkasan = [
            'aktif' => (int) ($statusPeminjaman['aktif'] ?? 0),
            'menunggu' => (int) ($statusPeminjaman['menunggu'] ?? 0),
            'disetujui' => (int) ($statusPeminjaman['disetujui'] ?? 0),
            'selesai' => (int) ($statusPeminjaman['selesai'] ?? 0),
            'laporan' => Laporan::where('user_id', $user->id)
                ->whereIn('status', ['menunggu', 'diproses'])
                ->count(),
        ];

        $statusAset = Pc::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $aset = [
            'total' => (int) $statusAset->sum(),
            'tersedia' => (int) ($statusAset['tersedia'] ?? 0),
            'dipinjam' => (int) ($statusAset['dipinjam'] ?? 0),
            'maintenance' => (int) ($statusAset['maintenance'] ?? 0),
        ];

        $kolomPc = 'id,kode_pc,nama_perangkat,kategori,gambar,lokasi,nomor_meja';

        $peminjamanAktif = Peminjaman::with(["pc:{$kolomPc}"])
            ->where('user_id', $user->id)
            ->whereIn('status', ['aktif', 'disetujui'])
            ->orderBy('tanggal_pinjam')
            ->take(2)
            ->get([
                'id',
                'user_id',
                'pc_id',
                'kode_booking',
                'tanggal_pinjam',
                'jam_mulai',
                'jam_selesai',
                'status',
            ]);

        $peminjamanTerbaru = Peminjaman::with(["pc:{$kolomPc}"])
            ->where('user_id', $user->id)
            ->latest()
            ->take(4)
            ->get([
                'id',
                'user_id',
                'pc_id',
                'kode_booking',
                'tanggal_pinjam',
                'status',
                'created_at',
            ]);

        $laporanTerbaru = Laporan::with(["pc:{$kolomPc}"])
            ->where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get([
                'id',
                'user_id',
                'pc_id',
                'kategori_masalah',
                'deskripsi',
                'status',
                'created_at',
            ]);

        $notifikasiBelumDibaca = AppNotification::where('user_id', $user->id)
            ->unread()
            ->count();

        $navNotifikasi = $notifikasiBelumDibaca;
        $navPeminjamanAktif = $ringkasan['aktif'] + $ringkasan['disetujui'];

        return view('mahasiswa.dashboard', compact(
            'ringkasan',
            'aset',
            'peminjamanAktif',
            'peminjamanTerbaru',
            'laporanTerbaru',
            'notifikasiBelumDibaca',
            'navNotifikasi',
            'navPeminjamanAktif',
        ));
    }
}
