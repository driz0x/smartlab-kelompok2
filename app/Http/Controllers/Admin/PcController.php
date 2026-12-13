<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pc;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PcController extends Controller
{
    public function index(Request $request)
    {
        $query = Pc::query();

        if ($request->filled('search')) {
            $search = '%'.strtolower((string) $request->search).'%';

            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(kode_pc) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(nama_perangkat) LIKE ?', [$search])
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

        return view('admin.pcs.index', compact('pcs', 'counts'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePc($request);

        $pc = Pc::create($validated);

        ActivityLogger::record(
            'tambah_aset',
            Pc::class,
            $pc->id,
            "Menambahkan aset {$pc->kode_pc} ({$pc->nama_perangkat}) di {$pc->lokasi}."
        );

        return redirect()
            ->route('admin.pcs.index')
            ->with('success', "Aset {$pc->kode_pc} berhasil ditambahkan.");
    }

    public function update(Request $request, Pc $pc)
    {
        $validated = $this->validatePc($request, $pc->id);

        $kodeLama = $pc->kode_pc;
        $pc->update($validated);

        ActivityLogger::record(
            'perbarui_aset',
            Pc::class,
            $pc->id,
            "Memperbarui data aset {$kodeLama} menjadi {$pc->kode_pc} ({$pc->nama_perangkat})."
        );

        return redirect()
            ->route('admin.pcs.index')
            ->with('success', "Data aset {$pc->kode_pc} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Pc $pc)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Pc::STATUSES)],
        ]);

        $statusLama = $pc->status;
        $pc->update(['status' => $validated['status']]);

        ActivityLogger::record(
            'ubah_status_aset',
            Pc::class,
            $pc->id,
            "Mengubah status aset {$pc->kode_pc} dari {$statusLama} menjadi {$pc->status}."
        );

        return redirect()
            ->route('admin.pcs.index')
            ->with('success', "Status {$pc->kode_pc} berhasil diperbarui.");
    }

    public function destroy(Pc $pc)
    {
        $kode = $pc->kode_pc;
        $hasHistory = $pc->peminjamans()->exists() || $pc->laporans()->exists();

        if ($hasHistory) {
            $pc->delete();
            $keterangan = "Menghapus sementara (soft delete) aset {$kode} karena memiliki riwayat transaksi.";
        } else {
            $pc->forceDelete();
            $keterangan = "Menghapus permanen aset {$kode} tanpa riwayat transaksi.";
        }

        ActivityLogger::record('hapus_aset', Pc::class, $pc->id, $keterangan);

        return redirect()
            ->route('admin.pcs.index')
            ->with('success', "Aset {$kode} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePc(Request $request, ?int $ignoreId = null): array
    {
        $kodeUnik = Rule::unique('pcs', 'kode_pc');

        if ($ignoreId !== null) {
            $kodeUnik->ignore($ignoreId);
        }

        return $request->validate([
            'kode_pc' => ['required', 'string', 'max:50', $kodeUnik],
            'nama_perangkat' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
            'lokasi' => ['required', 'string', 'max:100'],
            'nomor_meja' => ['nullable', 'string', 'max:20'],
            'spesifikasi' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(Pc::STATUSES)],
        ]);
    }
}
