<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MediaUploadException;
use App\Http\Controllers\Controller;
use App\Models\Pc;
use App\Services\MediaUploadService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PcController extends Controller
{
    public function __construct(private readonly MediaUploadService $mediaUploadService) {}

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

        $statusCounts = Pc::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'total' => (int) $statusCounts->sum(),
            'tersedia' => (int) ($statusCounts['tersedia'] ?? 0),
            'dipinjam' => (int) ($statusCounts['dipinjam'] ?? 0),
            'maintenance' => (int) ($statusCounts['maintenance'] ?? 0),
        ];

        return view('admin.pcs.index', compact('pcs', 'counts'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePc($request);

        $gambar = $request->file('gambar');
        unset($validated['gambar'], $validated['hapus_gambar']);

        if ($gambar instanceof UploadedFile) {
            $validated['gambar'] = $this->unggahGambar($gambar, $validated['kode_pc']);
        }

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

        $gambar = $request->file('gambar');
        $hapusGambar = (bool) ($validated['hapus_gambar'] ?? false);
        unset($validated['gambar'], $validated['hapus_gambar']);

        if ($gambar instanceof UploadedFile) {
            $gambarBaru = $this->unggahGambar($gambar, $validated['kode_pc']);
            $this->mediaUploadService->delete($pc->gambar);
            $validated['gambar'] = $gambarBaru;
        } elseif ($hapusGambar) {
            $this->mediaUploadService->delete($pc->gambar);
            $validated['gambar'] = null;
        }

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

        $this->mediaUploadService->delete($pc->gambar);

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
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'hapus_gambar' => ['nullable', 'boolean'],
        ], [
            'gambar.image' => 'Berkas foto aset harus berupa gambar.',
            'gambar.mimes' => 'Format foto aset harus JPG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran foto aset maksimal 3 MB.',
            'gambar.uploaded' => 'Foto aset gagal diunggah. Pastikan ukuran berkas tidak melebihi batas unggah server.',
        ]);
    }

    /**
     * Simpan foto aset melalui Supabase Storage atau fallback lokal.
     *
     * @throws ValidationException
     */
    private function unggahGambar(UploadedFile $file, string $kodeAset): string
    {
        try {
            return $this->mediaUploadService->upload($file, 'assets', $kodeAset);
        } catch (MediaUploadException $exception) {
            throw ValidationException::withMessages([
                'gambar' => 'Foto aset gagal diunggah ke penyimpanan. Silakan coba lagi.',
            ]);
        }
    }
}
