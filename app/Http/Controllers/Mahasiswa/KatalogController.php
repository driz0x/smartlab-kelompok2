<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pc;
use App\Models\Peminjaman;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $query = Pc::query();

        if ($request->filled('search')) {
            $search = '%'.strtolower((string) $request->search).'%';

            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(kode_pc) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(nama_perangkat) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(kategori) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(spesifikasi) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(lokasi) LIKE ?', [$search]);
            });
        }

        if ($request->filled('kategori') && in_array($request->kategori, Pc::KATEGORI, true)) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status') && in_array($request->status, Pc::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        $pcs = $query->orderBy('kode_pc')->get();

        $counts = [
            'total' => Pc::count(),
            'tersedia' => Pc::where('status', 'tersedia')->count(),
            'dipinjam' => Pc::where('status', 'dipinjam')->count(),
            'maintenance' => Pc::where('status', 'maintenance')->count(),
        ];

        return view('mahasiswa.katalog.index', compact('pcs', 'counts'));
    }

    public function show(Request $request, Pc $pc)
    {
        $jadwalAktif = Peminjaman::with('user')
            ->where('pc_id', $pc->id)
            ->whereIn('status', Peminjaman::STATUS_MENAHAN_SLOT)
            ->whereDate('tanggal_pinjam', '>=', now()->toDateString())
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->take(5)
            ->get();

        $defaultTanggal = $request->input('tanggal', now()->toDateString());

        return view('mahasiswa.katalog.show', compact('pc', 'jadwalAktif', 'defaultTanggal'));
    }
}
