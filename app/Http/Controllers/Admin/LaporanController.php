<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Pc;
use App\Services\WhatsAppService;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'menunggu');

        $kolomPc = 'id,kode_pc,nama_perangkat,kategori,gambar,lokasi,nomor_meja';

        $query = Laporan::with([
            'user:id,name',
            "pc:{$kolomPc}",
            'handler:id,name',
        ])->select([
            'id',
            'user_id',
            'pc_id',
            'kategori_masalah',
            'prioritas',
            'deskripsi',
            'foto_bukti',
            'catatan_laboran',
            'status',
            'handled_by',
            'created_at',
        ]);

        if (in_array($status, Laporan::STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $status = 'semua';
        }

        if ($request->filled('search')) {
            $search = '%'.strtolower((string) $request->search).'%';

            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(kategori_masalah) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(deskripsi) LIKE ?', [$search])
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', [$search]);
                    })
                    ->orWhereHas('pc', function ($pcQuery) use ($search) {
                        $pcQuery->whereRaw('LOWER(kode_pc) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(nama_perangkat) LIKE ?', [$search]);
                    });
            });
        }

        $laporans = $query->latest()->get();

        $statusCounts = Laporan::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'semua' => (int) $statusCounts->sum(),
            'menunggu' => (int) ($statusCounts['menunggu'] ?? 0),
            'diproses' => (int) ($statusCounts['diproses'] ?? 0),
            'selesai' => (int) ($statusCounts['selesai'] ?? 0),
        ];

        return view('admin.laporans.index', compact('laporans', 'counts', 'status'));
    }

    public function process(Request $request, Laporan $laporan)
    {
        $validated = $request->validate([
            'catatan_laboran' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($laporan->status !== 'menunggu') {
            return back()->with('error', 'Laporan ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($laporan, $validated) {
            $laporan->update([
                'status' => 'diproses',
                'catatan_laboran' => $validated['catatan_laboran'] ?? null,
                'handled_by' => Auth::id(),
            ]);

            $kodeAset = $laporan->pc->kode_pc ?? 'aset';

            Notifier::send(
                $laporan->user_id,
                'Laporan Kerusakan Diproses',
                "Laporan kerusakan pada {$kodeAset} sedang diproses oleh laboran."
                    .(! empty($validated['catatan_laboran']) ? " Catatan: {$validated['catatan_laboran']}" : ''),
                'pemeliharaan',
                route('home', [], false),
            );

            ActivityLogger::record(
                'proses_laporan',
                Laporan::class,
                $laporan->id,
                "Memproses laporan kerusakan {$kodeAset} ({$laporan->kategori_masalah})."
            );
        });

        $laporan->refresh()->loadMissing(['pc', 'user']);
        $namaAset = $laporan->pc->nama_perangkat ?? 'Aset laboratorium';
        $kodeAset = $laporan->pc->kode_pc ?? '-';
        $catatan = trim((string) $laporan->catatan_laboran);

        WhatsAppService::kirimKePengguna(
            $laporan->user,
            "Status laporan kerusakan: Diproses\n"
            ."Aset: {$namaAset} ({$kodeAset})\n"
            ."Kategori: {$laporan->kategori_masalah}\n"
            .($catatan !== '' ? "Catatan laboran: {$catatan}\n" : '')
            .'Lihat laporan: '.WhatsAppService::tautan('/laporan'),
        );

        return back()->with('success', 'Laporan kerusakan berhasil ditandai sedang diproses.');
    }

    public function complete(Request $request, Laporan $laporan)
    {
        $validated = $request->validate([
            'catatan_laboran' => ['required', 'string', 'max:1000'],
        ], [
            'catatan_laboran.required' => 'Catatan penyelesaian wajib diisi.',
        ]);

        if ($laporan->status === 'selesai') {
            return back()->with('error', 'Laporan ini sudah diselesaikan sebelumnya.');
        }

        DB::transaction(function () use ($laporan, $validated) {
            $laporan->update([
                'status' => 'selesai',
                'catatan_laboran' => $validated['catatan_laboran'],
                'handled_by' => Auth::id(),
            ]);

            $pc = Pc::whereKey($laporan->pc_id)->first();

            if ($pc) {
                $pc->update(['status' => 'tersedia']);
            }

            $kodeAset = $pc->kode_pc ?? 'aset';

            Notifier::send(
                $laporan->user_id,
                'Laporan Kerusakan Selesai',
                "Laporan kerusakan pada {$kodeAset} telah selesai ditangani. "
                    ."Catatan laboran: {$validated['catatan_laboran']}",
                'pemeliharaan',
                route('home', [], false),
            );

            ActivityLogger::record(
                'selesaikan_laporan',
                Laporan::class,
                $laporan->id,
                "Menyelesaikan laporan kerusakan {$kodeAset} ({$laporan->kategori_masalah})."
            );
        });

        $laporan->refresh()->loadMissing(['pc', 'user']);
        $namaAset = $laporan->pc->nama_perangkat ?? 'Aset laboratorium';
        $kodeAset = $laporan->pc->kode_pc ?? '-';

        WhatsAppService::kirimKePengguna(
            $laporan->user,
            "Status laporan kerusakan: Selesai\n"
            ."Aset: {$namaAset} ({$kodeAset})\n"
            ."Kategori: {$laporan->kategori_masalah}\n"
            ."Catatan laboran: {$laporan->catatan_laboran}\n"
            .'Lihat laporan: '.WhatsAppService::tautan('/laporan'),
        );

        return back()->with('success', 'Laporan kerusakan berhasil diselesaikan dan aset kembali tersedia.');
    }
}
