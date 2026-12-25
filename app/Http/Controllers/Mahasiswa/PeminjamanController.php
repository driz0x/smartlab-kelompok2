<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\WhatsAppService;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\TanggalIndonesia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        Peminjaman::sinkronkanStatusWaktu();

        // Filter status kini ditangani dinamis oleh Alpine.js di sisi klien;
        // parameter `status` (dan fallback `filter` lama) dipakai untuk
        // menentukan tab aktif saat halaman pertama kali dirender/di-refresh.
        $filter = $request->input('status', $request->input('filter', 'semua'));

        if (! in_array($filter, Peminjaman::STATUSES, true)) {
            $filter = 'semua';
        }

        $userId = Auth::id();

        $peminjamans = Peminjaman::with([
            'pc:id,kode_pc,nama_perangkat,kategori,gambar,lokasi,nomor_meja',
            'reviewer:id,name',
        ])
            ->where('user_id', $userId)
            ->orderByRaw("CASE WHEN status IN ('aktif', 'disetujui', 'menunggu') THEN 0 ELSE 1 END")
            ->latest()
            ->get([
                'id',
                'user_id',
                'pc_id',
                'kode_booking',
                'tanggal_pinjam',
                'jam_mulai',
                'jam_selesai',
                'dosen_pembimbing',
                'keperluan',
                'status',
                'sop_disetujui_at',
                'reviewed_by',
                'reviewed_at',
                'alasan_penolakan',
            ]);

        $statusCounts = Peminjaman::where('user_id', $userId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = ['semua' => (int) $statusCounts->sum()];

        foreach (Peminjaman::STATUSES as $status) {
            $counts[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        $navPeminjamanAktif = $counts['aktif'] + $counts['disetujui'];

        return view('mahasiswa.peminjaman.index', compact('peminjamans', 'counts', 'filter', 'navPeminjamanAktif'));
    }

    /**
     * Endpoint ringan polling status peminjaman & notifikasi untuk layout mahasiswa.
     */
    public function checkStatus(): JsonResponse
    {
        Peminjaman::sinkronkanStatusWaktu();

        $userId = Auth::id();
        $sekarang = now(Peminjaman::ZONA_WAKTU);
        $tautanAktif = route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false);

        $peminjamanAktif = Peminjaman::with(['pc:id,kode_pc,nama_perangkat'])
            ->where('user_id', $userId)
            ->where('status', 'aktif')
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_selesai')
            ->get([
                'id',
                'pc_id',
                'kode_booking',
                'tanggal_pinjam',
                'jam_mulai',
                'jam_selesai',
                'status',
            ]);

        $kodeBookingAktif = $peminjamanAktif
            ->pluck('kode_booking')
            ->filter()
            ->map(fn ($kode) => (string) $kode)
            ->values();

        $aktif = $peminjamanAktif
            ->map(function (Peminjaman $peminjaman) use ($sekarang, $tautanAktif) {
                $sisaDetik = $peminjaman->waktuSelesaiCarbon()->getTimestamp() - $sekarang->getTimestamp();
                $ambangMenit = $peminjaman->ambangPengingatMenit();
                $kondisi = $sisaDetik <= 0
                    ? 'terlambat'
                    : ($sisaDetik <= $ambangMenit * 60 ? 'hampir_habis' : 'normal');

                return [
                    'id' => $peminjaman->id,
                    'kode_booking' => $peminjaman->kode_booking,
                    'nama_aset' => $peminjaman->pc->nama_perangkat ?? 'Aset laboratorium',
                    'kode_aset' => $peminjaman->pc->kode_pc ?? '-',
                    'status' => $peminjaman->status,
                    'kondisi' => $kondisi,
                    'jam_mulai' => substr((string) $peminjaman->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $peminjaman->jam_selesai, 0, 5),
                    'waktu_mulai' => $peminjaman->waktuMulaiCarbon()->toIso8601String(),
                    'waktu_selesai' => $peminjaman->waktuSelesaiCarbon()->toIso8601String(),
                    'sisa_detik' => $sisaDetik,
                    'ambang_pengingat_menit' => $ambangMenit,
                    'tautan' => $tautanAktif,
                ];
            })
            ->values();

        // Hanya notifikasi pengingat yang belum dibaca dan terkait peminjaman
        // yang masih berstatus aktif yang boleh memicu toast.
        $pengingat = collect();

        $kandidatPengingat = AppNotification::where('user_id', $userId)
            ->where('judul', 'like', 'Waktu Peminjaman%')
            ->unread()
            ->latest()
            ->get(['id', 'judul', 'pesan', 'tipe', 'tautan', 'read_at', 'created_at']);

        foreach ($kandidatPengingat as $notification) {
            $terkaitAktif = $kodeBookingAktif->contains(
                fn (string $kode) => str_contains((string) $notification->pesan, $kode)
            );

            if ($terkaitAktif) {
                if ($pengingat->count() < 5) {
                    $pengingat->push($notification);
                }

                continue;
            }

            // Pengingat usang (sesi sudah selesai/dibatalkan/ditolak) ditutup
            // agar tidak muncul lagi sebagai toast maupun badge belum dibaca.
            $notification->markAsRead();
        }

        $pengingat = $pengingat
            ->map(fn (AppNotification $notification) => [
                'id' => $notification->id,
                'judul' => $notification->judul,
                'pesan' => $notification->pesan,
                'tipe' => $notification->tipe,
                'tautan' => $notification->tautan,
                'dibaca' => $notification->read_at !== null,
                'created_at' => $notification->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'unread_count' => AppNotification::where('user_id', $userId)->unread()->count(),
            'server_time' => $sekarang->toIso8601String(),
            'server_timestamp' => $sekarang->getTimestamp(),
            'aktif' => $aktif,
            'pengingat' => $pengingat,
            'pengingat_terbaru' => $pengingat->first(),
        ]);
    }

    public function create(Request $request)
    {
        $pcs = Pc::where('status', 'tersedia')->orderBy('kode_pc')->get();

        $pcTerpilih = null;

        if ($request->filled('pc')) {
            $pcTerpilih = Pc::where('status', 'tersedia')->find($request->input('pc'));
        }

        $defaultTanggal = $request->input('tanggal', now()->toDateString());

        return view('mahasiswa.peminjaman.create', compact('pcs', 'pcTerpilih', 'defaultTanggal'));
    }

    public function store(Request $request)
    {
        Peminjaman::sinkronkanStatusWaktu(true);

        try {
            $peminjaman = $this->buatPengajuan($request);
        } catch (ValidationException $exception) {
            // Submit asinkron dari modal: kirim daftar error agar isian form
            // tetap utuh di sisi klien dan pesan tampil di dalam modal.
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Periksa kembali data pengajuan peminjaman Anda.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            // Pengajuan dari pop-up modal tanpa JS: buka kembali modal di halaman asal
            // dengan input lama dan pesan error terpasang di dalam modal.
            if ($request->filled('asal_form')) {
                return back()
                    ->withInput()
                    ->withErrors($exception->errors())
                    ->with('buka_modal_peminjaman', true);
            }

            throw $exception;
        }

        if ($request->expectsJson()) {
            return $this->responsBerhasilJson($peminjaman);
        }

        return redirect()
            ->route('mahasiswa.peminjaman.index')
            ->with('success', "Pengajuan {$peminjaman->kode_booking} berhasil dikirim dan menunggu persetujuan laboran.");
    }

    /**
     * Respons JSON untuk modal feedback "Pengajuan Berhasil Dikirim!".
     */
    private function responsBerhasilJson(Peminjaman $peminjaman): JsonResponse
    {
        $peminjaman->loadMissing('pc');

        return response()->json([
            'message' => "Pengajuan {$peminjaman->kode_booking} berhasil dikirim dan menunggu persetujuan laboran.",
            'data' => [
                'id' => $peminjaman->id,
                'kode_booking' => $peminjaman->kode_booking,
                'nama_aset' => $peminjaman->pc->nama_perangkat ?? '-',
                'kode_aset' => $peminjaman->pc->kode_pc ?? '-',
                'status_label' => 'Menunggu Persetujuan',
                'tanggal_label' => TanggalIndonesia::tanggal($peminjaman->tanggal_pinjam),
                'waktu_label' => TanggalIndonesia::rentangWaktu(
                    (string) $peminjaman->jam_mulai,
                    (string) $peminjaman->jam_selesai,
                ),
                'redirect_url' => route('mahasiswa.peminjaman.index'),
            ],
        ], 201);
    }

    /**
     * Validasi + simpan pengajuan peminjaman (status awal selalu `menunggu`).
     *
     * @throws ValidationException
     */
    private function buatPengajuan(Request $request): Peminjaman
    {
        $validated = $request->validate([
            'pc_id' => ['required', Rule::exists('pcs', 'id')->whereNull('deleted_at')],
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'dosen_pembimbing' => ['required', 'string', 'max:100'],
            'keperluan' => ['required', 'string', 'max:500'],
            'sop_setuju' => ['accepted'],
        ], [
            'pc_id.required' => 'Pilih aset laboratorium yang ingin dipinjam.',
            'pc_id.exists' => 'Aset laboratorium yang dipilih tidak tersedia di sistem.',
            'tanggal_pinjam.after_or_equal' => 'Tanggal peminjaman tidak boleh di masa lalu.',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'dosen_pembimbing.required' => 'Nama dosen pembimbing wajib diisi.',
            'keperluan.required' => 'Tujuan/keperluan peminjaman wajib diisi.',
            'sop_setuju.accepted' => 'Anda wajib menyetujui SOP penggunaan laboratorium sebelum mengirim pengajuan.',
        ]);

        $pc = Pc::find($validated['pc_id']);

        if (! $pc) {
            throw ValidationException::withMessages([
                'pc_id' => 'Aset laboratorium tidak ditemukan atau sudah dihapus dari sistem.',
            ]);
        }

        if ($pc->status === 'maintenance') {
            throw ValidationException::withMessages([
                'pc_id' => "Aset {$pc->kode_pc} sedang dalam pemeliharaan dan belum dapat diajukan.",
            ]);
        }

        if ($pc->status !== 'tersedia') {
            throw ValidationException::withMessages([
                'pc_id' => "Aset {$pc->kode_pc} sedang digunakan. Silakan pilih unit lain yang tersedia.",
            ]);
        }

        if (Peminjaman::jadwalBentrok(
            (int) $pc->id,
            $validated['tanggal_pinjam'],
            $validated['jam_mulai'],
            $validated['jam_selesai'],
        )) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jadwal tersebut bentrok dengan pengajuan lain pada aset yang sama. Silakan pilih tanggal atau jam lain.',
            ]);
        }

        $peminjaman = DB::transaction(function () use ($validated, $pc) {
            $peminjaman = Peminjaman::create([
                'kode_booking' => Peminjaman::generateKodeBooking(),
                'user_id' => Auth::id(),
                'pc_id' => $pc->id,
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'dosen_pembimbing' => $validated['dosen_pembimbing'],
                'keperluan' => $validated['keperluan'],
                'status' => 'menunggu',
                'sop_disetujui_at' => now(),
            ]);

            ActivityLogger::record(
                'ajukan_peminjaman',
                Peminjaman::class,
                $peminjaman->id,
                'Mengajukan peminjaman '.$peminjaman->kode_booking.' untuk aset '.$pc->kode_pc
                    .' pada '.$peminjaman->tanggal_pinjam->translatedFormat('d M Y')
                    .' pukul '.substr($peminjaman->jam_mulai, 0, 5).'–'.substr($peminjaman->jam_selesai, 0, 5).'.',
            );

            $this->notifyLaboran(
                'Pengajuan Peminjaman Baru',
                Auth::user()->name.' mengajukan peminjaman '.$pc->nama_perangkat.' ('.$pc->kode_pc.')'
                    .' untuk '.$peminjaman->keperluan.' pada '
                    .$peminjaman->tanggal_pinjam->translatedFormat('d M Y').'.',
                'peminjaman',
            );

            return $peminjaman;
        });

        $namaMahasiswa = Auth::user()->name;
        $tanggal = $peminjaman->tanggal_pinjam->translatedFormat('d M Y');
        $jam = substr((string) $peminjaman->jam_mulai, 0, 5).'–'.substr((string) $peminjaman->jam_selesai, 0, 5);

        WhatsAppService::kirimKeLaboran(
            "Pengajuan peminjaman baru\n"
            ."Kode booking: {$peminjaman->kode_booking}\n"
            ."Mahasiswa: {$namaMahasiswa}\n"
            ."Aset: {$pc->nama_perangkat} ({$pc->kode_pc})\n"
            ."Jadwal: {$tanggal}, pukul {$jam} WIB\n"
            .'Buka persetujuan: '.WhatsAppService::tautan('/admin/peminjamans'),
        );

        return $peminjaman;
    }

    public function cancel(Peminjaman $peminjaman)
    {
        Peminjaman::sinkronkanStatusWaktu(true);

        $this->pastikanMilikSendiri($peminjaman);

        if (! $peminjaman->bisaDibatalkan()) {
            return back()->with('error', 'Hanya pengajuan berstatus menunggu yang dapat dibatalkan.');
        }

        DB::transaction(function () use ($peminjaman) {
            $peminjaman->update([
                'status' => 'dibatalkan',
                'reviewed_at' => now(),
            ]);
            $peminjaman->tandaiPengingatTerkaitSudahDibaca();

            $kodeAset = $peminjaman->pc->kode_pc ?? 'aset';

            ActivityLogger::record(
                'batalkan_peminjaman',
                Peminjaman::class,
                $peminjaman->id,
                "Membatalkan pengajuan peminjaman {$peminjaman->kode_booking} untuk aset {$kodeAset}.",
            );

            $this->notifyLaboran(
                'Pengajuan Peminjaman Dibatalkan',
                Auth::user()->name.' membatalkan pengajuan '.$peminjaman->kode_booking.' untuk aset '.$kodeAset.'.',
                'peminjaman',
            );
        });

        return back()->with('success', "Pengajuan {$peminjaman->kode_booking} berhasil dibatalkan.");
    }

    public function complete(Peminjaman $peminjaman)
    {
        Peminjaman::sinkronkanStatusWaktu(true);

        $this->pastikanMilikSendiri($peminjaman);

        if (! $peminjaman->bisaDiselesaikan()) {
            return back()->with('error', 'Hanya peminjaman berstatus aktif yang dapat diselesaikan.');
        }

        DB::transaction(function () use ($peminjaman) {
            $peminjaman->update([
                'status' => 'selesai',
            ]);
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
                "Menyelesaikan sesi peminjaman {$peminjaman->kode_booking} untuk aset {$kodeAset}.",
            );

            $this->notifyLaboran(
                'Sesi Peminjaman Selesai',
                Auth::user()->name.' menyelesaikan sesi peminjaman '.$peminjaman->kode_booking.' untuk aset '.$kodeAset.'.',
                'peminjaman',
            );
        });

        $peminjaman->loadMissing(['pc', 'user']);
        $namaAset = $peminjaman->pc->nama_perangkat ?? 'aset laboratorium';
        $kodeAset = $peminjaman->pc->kode_pc ?? '-';

        WhatsAppService::kirimKePengguna(
            $peminjaman->user,
            "Status peminjaman: Selesai\n"
            ."Kode booking: {$peminjaman->kode_booking}\n"
            ."Aset: {$namaAset} ({$kodeAset})\n"
            .'Lihat riwayat: '.WhatsAppService::tautan('/peminjaman'),
        );

        return back()->with('success', "Sesi peminjaman {$peminjaman->kode_booking} ditandai selesai. Terima kasih!");
    }

    private function pastikanMilikSendiri(Peminjaman $peminjaman): void
    {
        abort_unless((int) $peminjaman->user_id === (int) Auth::id(), 403);
    }

    /**
     * Kirim notifikasi ke seluruh laboran.
     */
    private function notifyLaboran(string $judul, string $pesan, string $tipe): void
    {
        User::where('role', 'laboran')->pluck('id')->each(function (int $laboranId) use ($judul, $pesan, $tipe) {
            Notifier::send($laboranId, $judul, $pesan, $tipe, route('admin.peminjamans.index', [], false));
        });
    }
}
