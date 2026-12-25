<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Services\WhatsAppService;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        Peminjaman::sinkronkanStatusWaktu();

        $status = $request->input('status', 'menunggu');

        $kolomPc = 'id,kode_pc,nama_perangkat,kategori,gambar,lokasi,nomor_meja';

        $query = Peminjaman::with([
            'user:id,name,nim_nip',
            "pc:{$kolomPc}",
            'reviewer:id,name',
        ])->select([
            'id',
            'kode_booking',
            'user_id',
            'pc_id',
            'tanggal_pinjam',
            'jam_mulai',
            'jam_selesai',
            'dosen_pembimbing',
            'keperluan',
            'status',
            'reviewed_by',
            'reviewed_at',
            'alasan_penolakan',
        ]);

        if (in_array($status, Peminjaman::STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $status = 'semua';
        }

        if ($request->filled('search')) {
            $search = '%'.strtolower((string) $request->search).'%';

            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(kode_booking) LIKE ?', [$search])
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(nim_nip) LIKE ?', [$search]);
                    })
                    ->orWhereHas('pc', function ($pcQuery) use ($search) {
                        $pcQuery->whereRaw('LOWER(kode_pc) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(nama_perangkat) LIKE ?', [$search]);
                    });
            });
        }

        $peminjamans = $query->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        $statusCounts = Peminjaman::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'semua' => (int) $statusCounts->sum(),
            'menunggu' => (int) ($statusCounts['menunggu'] ?? 0),
            'disetujui' => (int) ($statusCounts['disetujui'] ?? 0),
            'ditolak' => (int) ($statusCounts['ditolak'] ?? 0),
            'aktif' => (int) ($statusCounts['aktif'] ?? 0),
            'selesai' => (int) ($statusCounts['selesai'] ?? 0),
        ];

        return view('admin.peminjamans.index', compact('peminjamans', 'counts', 'status'));
    }

    public function approve(Peminjaman $peminjaman)
    {
        Peminjaman::sinkronkanStatusWaktu(true);

        if ($peminjaman->status !== 'menunggu') {
            return back()->with('error', "Pengajuan {$peminjaman->kode_booking} sudah diproses sebelumnya.");
        }

        DB::transaction(function () use ($peminjaman) {
            $pc = Pc::whereKey($peminjaman->pc_id)->lockForUpdate()->first();

            if (! $pc) {
                throw ValidationException::withMessages([
                    'peminjaman' => 'Aset yang diajukan sudah tidak tersedia di sistem.',
                ]);
            }

            if ($pc->status === 'maintenance') {
                throw ValidationException::withMessages([
                    'peminjaman' => "Aset {$pc->kode_pc} sedang dalam pemeliharaan dan belum dapat disetujui.",
                ]);
            }

            $bentrok = Peminjaman::where('pc_id', $pc->id)
                ->whereKeyNot($peminjaman->id)
                ->whereIn('status', ['disetujui', 'aktif'])
                ->whereDate('tanggal_pinjam', $peminjaman->tanggal_pinjam->toDateString())
                ->where('jam_mulai', '<', $peminjaman->jam_selesai)
                ->where('jam_selesai', '>', $peminjaman->jam_mulai)
                ->exists();

            if ($bentrok) {
                throw ValidationException::withMessages([
                    'peminjaman' => "Jadwal {$pc->kode_pc} pada {$peminjaman->tanggal_pinjam->translatedFormat('d M Y')} pukul "
                        .substr($peminjaman->jam_mulai, 0, 5).'–'.substr($peminjaman->jam_selesai, 0, 5)
                        .' bentrok dengan peminjaman lain yang sudah disetujui.',
                ]);
            }

            $langsungAktif = now(Peminjaman::ZONA_WAKTU)
                ->greaterThanOrEqualTo($peminjaman->waktuMulaiCarbon());

            $peminjaman->update([
                'status' => $langsungAktif ? 'aktif' : 'disetujui',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'alasan_penolakan' => null,
            ]);

            $pc->update(['status' => 'dipinjam']);

            if ($langsungAktif) {
                Notifier::send(
                    $peminjaman->user_id,
                    'Sesi Peminjaman Dimulai',
                    "Pengajuan {$peminjaman->kode_booking} untuk {$pc->nama_perangkat} telah disetujui dan sesi peminjaman langsung aktif. "
                        .'Aset siap digunakan hingga pukul '.$peminjaman->waktuSelesaiCarbon()->format('H:i').' WIB.',
                    'peminjaman',
                    route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false),
                );
            } else {
                Notifier::send(
                    $peminjaman->user_id,
                    'Peminjaman Disetujui',
                    "Pengajuan {$peminjaman->kode_booking} untuk {$pc->nama_perangkat} telah disetujui. "
                        .'Silakan ambil perangkat sesuai jadwal yang diajukan.',
                    'persetujuan',
                    route('home', [], false),
                );
            }

            ActivityLogger::record(
                'setujui_peminjaman',
                Peminjaman::class,
                $peminjaman->id,
                "Menyetujui peminjaman {$peminjaman->kode_booking} untuk aset {$pc->kode_pc}."
            );
        });

        $peminjaman->refresh()->loadMissing(['pc', 'user']);
        $namaAset = $peminjaman->pc->nama_perangkat ?? 'aset laboratorium';
        $kodeAset = $peminjaman->pc->kode_pc ?? '-';
        $statusLabel = $peminjaman->status === 'aktif' ? 'Disetujui (sesi aktif)' : 'Disetujui';

        WhatsAppService::kirimKePengguna(
            $peminjaman->user,
            "Status peminjaman: {$statusLabel}\n"
            ."Kode booking: {$peminjaman->kode_booking}\n"
            ."Aset: {$namaAset} ({$kodeAset})\n"
            .'Lihat peminjaman: '.WhatsAppService::tautan('/peminjaman'),
        );

        return back()->with('success', "Pengajuan {$peminjaman->kode_booking} berhasil disetujui.");
    }

    /**
     * Tandai selesai sesi peminjaman aktif oleh laboran (cadangan bila mahasiswa lupa).
     */
    public function complete(Peminjaman $peminjaman)
    {
        Peminjaman::sinkronkanStatusWaktu(true);

        if ($peminjaman->status !== 'aktif') {
            return back()->with('error', 'Hanya peminjaman berstatus aktif yang dapat ditandai selesai.');
        }

        DB::transaction(function () use ($peminjaman) {
            $peminjaman->loadMissing(['pc', 'user']);

            $peminjaman->update(['status' => 'selesai']);
            $peminjaman->tandaiPengingatTerkaitSudahDibaca();

            $pc = Pc::whereKey($peminjaman->pc_id)->lockForUpdate()->first();
            $kodeAset = $pc->kode_pc ?? 'aset';

            if ($pc) {
                $masihDipakai = Peminjaman::where('pc_id', $pc->id)
                    ->whereKeyNot($peminjaman->id)
                    ->whereIn('status', ['aktif', 'disetujui'])
                    ->exists();

                if (! $masihDipakai && $pc->status === 'dipinjam') {
                    $pc->update(['status' => 'tersedia']);
                }
            }

            ActivityLogger::record(
                'selesaikan_peminjaman',
                Peminjaman::class,
                $peminjaman->id,
                "Laboran menandai selesai sesi peminjaman {$peminjaman->kode_booking} untuk aset {$kodeAset}.",
            );

            Notifier::send(
                $peminjaman->user_id,
                'Sesi Peminjaman Selesai',
                "Sesi peminjaman {$peminjaman->kode_booking} untuk aset {$kodeAset} telah ditandai selesai oleh laboran. Terima kasih telah mengembalikan perangkat.",
                'peminjaman',
                route('mahasiswa.peminjaman.index', [], false),
            );
        });

        $peminjaman->refresh()->loadMissing(['pc', 'user']);
        $namaAset = $peminjaman->pc->nama_perangkat ?? 'aset laboratorium';
        $kodeAset = $peminjaman->pc->kode_pc ?? '-';

        WhatsAppService::kirimKePengguna(
            $peminjaman->user,
            "Status peminjaman: Selesai\n"
            ."Kode booking: {$peminjaman->kode_booking}\n"
            ."Aset: {$namaAset} ({$kodeAset})\n"
            .'Lihat peminjaman: '.WhatsAppService::tautan('/peminjaman'),
        );

        return back()->with('success', "Sesi peminjaman {$peminjaman->kode_booking} berhasil ditandai selesai.");
    }

    public function reject(Request $request, Peminjaman $peminjaman)
    {
        Peminjaman::sinkronkanStatusWaktu(true);

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($peminjaman->status !== 'menunggu') {
            return back()->with('error', "Pengajuan {$peminjaman->kode_booking} sudah diproses sebelumnya.");
        }

        DB::transaction(function () use ($peminjaman, $validated) {
            $peminjaman->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
            $peminjaman->tandaiPengingatTerkaitSudahDibaca();

            $namaAset = $peminjaman->pc->nama_perangkat ?? 'aset laboratorium';

            Notifier::send(
                $peminjaman->user_id,
                'Peminjaman Ditolak',
                "Pengajuan {$peminjaman->kode_booking} untuk {$namaAset} ditolak. "
                    ."Alasan: {$validated['alasan_penolakan']}",
                'penolakan',
                route('home', [], false),
            );

            ActivityLogger::record(
                'tolak_peminjaman',
                Peminjaman::class,
                $peminjaman->id,
                "Menolak peminjaman {$peminjaman->kode_booking}. Alasan: {$validated['alasan_penolakan']}"
            );
        });

        $peminjaman->refresh()->loadMissing(['pc', 'user']);
        $namaAset = $peminjaman->pc->nama_perangkat ?? 'aset laboratorium';
        $kodeAset = $peminjaman->pc->kode_pc ?? '-';

        WhatsAppService::kirimKePengguna(
            $peminjaman->user,
            "Status peminjaman: Ditolak\n"
            ."Kode booking: {$peminjaman->kode_booking}\n"
            ."Aset: {$namaAset} ({$kodeAset})\n"
            ."Alasan penolakan: {$peminjaman->alasan_penolakan}\n"
            .'Lihat peminjaman: '.WhatsAppService::tautan('/peminjaman'),
        );

        return back()->with('success', "Pengajuan {$peminjaman->kode_booking} berhasil ditolak.");
    }
}
