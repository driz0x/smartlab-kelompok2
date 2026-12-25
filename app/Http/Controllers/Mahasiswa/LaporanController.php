<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Exceptions\MediaUploadException;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\User;
use App\Services\MediaUploadService;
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

class LaporanController extends Controller
{
    public function __construct(private readonly MediaUploadService $mediaUploadService) {}

    public function index(Request $request)
    {
        $user = Auth::user();

        $laporans = Laporan::with(['pc:id,kode_pc,nama_perangkat', 'handler:id,name'])
            ->where('user_id', $user->id)
            ->latest()
            ->get([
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

        $pcs = Pc::withStatusLaporanAktif()
            ->orderBy('kode_pc')
            ->get(['id', 'kode_pc', 'nama_perangkat', 'lokasi', 'nomor_meja', 'status']);

        $pcTerpilih = null;
        $pcTerkunci = null;

        // Reuse koleksi $pcs (sudah memuat status laporan aktif) agar tanpa query tambahan.
        if ($request->filled('pc_id') || $request->filled('pc')) {
            $pcTerpilih = $pcs->firstWhere('id', (int) ($request->input('pc_id') ?? $request->input('pc')));
        } elseif ($request->filled('kode')) {
            $kodeDicari = strtolower((string) $request->input('kode'));
            $pcTerpilih = $pcs->first(
                fn (Pc $pc) => strtolower((string) $pc->kode_pc) === $kodeDicari
            );
        }

        // Aset terkunci tidak boleh langsung terpilih dari tautan Scan QR/katalog.
        if ($pcTerpilih && $pcTerpilih->terkunciUntukLaporan()) {
            $pcTerkunci = $pcTerpilih;
            $pcTerpilih = null;
        }

        $counts = [
            'total' => $laporans->count(),
            'menunggu' => $laporans->where('status', 'menunggu')->count(),
            'diproses' => $laporans->where('status', 'diproses')->count(),
            'selesai' => $laporans->where('status', 'selesai')->count(),
        ];

        return view('mahasiswa.laporan.index', compact('laporans', 'pcs', 'pcTerpilih', 'pcTerkunci', 'counts'));
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'pc_id' => ['required', Rule::exists('pcs', 'id')->whereNull('deleted_at')],
                'kategori_masalah' => ['required', Rule::in(Laporan::KATEGORI_MASALAH)],
                'prioritas' => ['nullable', Rule::in(Laporan::PRIORITAS)],
                'deskripsi' => ['required', 'string', 'min:10', 'max:250'],
                'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ], [
                'pc_id.required' => 'Pilih perangkat yang mengalami kerusakan.',
                'pc_id.exists' => 'Perangkat yang dipilih tidak tersedia di sistem.',
                'kategori_masalah.required' => 'Pilih jenis kerusakan terlebih dahulu.',
                'kategori_masalah.in' => 'Jenis kerusakan yang dipilih tidak dikenali sistem.',
                'prioritas.in' => 'Tingkat prioritas yang dipilih tidak dikenali sistem.',
                'deskripsi.required' => 'Deskripsi kerusakan wajib diisi.',
                'deskripsi.min' => 'Deskripsi kerusakan minimal 10 karakter.',
                'deskripsi.max' => 'Deskripsi kerusakan maksimal 250 karakter.',
                'foto_bukti.image' => 'Foto bukti harus berupa gambar.',
                'foto_bukti.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WEBP.',
                'foto_bukti.max' => 'Ukuran foto bukti maksimal 5 MB.',
                'foto_bukti.uploaded' => 'Foto bukti gagal diunggah. Pastikan ukuran berkas tidak melebihi batas unggah server.',
            ]);
        } catch (ValidationException $exception) {
            // Submit asinkron: kirim daftar error agar form & pratinjau foto tetap utuh.
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Periksa kembali data laporan kerusakan Anda.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            throw $exception;
        }

        $pc = Pc::withStatusLaporanAktif()->find($validated['pc_id']);

        if (! $pc) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Perangkat tidak ditemukan atau sudah dihapus.',
                    'errors' => ['pc_id' => ['Perangkat tidak ditemukan atau sudah dihapus.']],
                ], 422);
            }

            return back()->withInput()->with('error', 'Perangkat tidak ditemukan atau sudah dihapus.');
        }

        if ($pc->terkunciUntukLaporan()) {
            $pesanTerkunci = $pc->sedangDalamPemeliharaan()
                ? 'Perangkat ini sedang dalam pemeliharaan laboran sehingga belum dapat dilaporkan.'
                : 'Perangkat ini masih memiliki laporan aktif yang sedang menunggu atau diproses. Tunggu hingga laporan tersebut selesai sebelum mengirim laporan baru.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Perangkat yang dipilih tidak dapat dilaporkan.',
                    'errors' => ['pc_id' => [$pesanTerkunci]],
                ], 422);
            }

            throw ValidationException::withMessages(['pc_id' => $pesanTerkunci]);
        }

        $foto = null;

        if ($request->hasFile('foto_bukti')) {
            try {
                $foto = $this->mediaUploadService->upload(
                    $request->file('foto_bukti'),
                    'laporan',
                    'laporan-'.$pc->kode_pc,
                );
            } catch (MediaUploadException $exception) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Periksa kembali data laporan kerusakan Anda.',
                        'errors' => ['foto_bukti' => ['Foto bukti gagal diunggah ke penyimpanan. Silakan coba lagi.']],
                    ], 422);
                }

                throw ValidationException::withMessages([
                    'foto_bukti' => 'Foto bukti gagal diunggah ke penyimpanan. Silakan coba lagi.',
                ]);
            }
        }

        $laporan = DB::transaction(function () use ($validated, $pc, $foto) {
            $laporan = Laporan::create([
                'user_id' => Auth::id(),
                'pc_id' => $pc->id,
                'kategori_masalah' => $validated['kategori_masalah'],
                'prioritas' => $validated['prioritas'] ?? 'sedang',
                'deskripsi' => $validated['deskripsi'],
                'foto_bukti' => $foto,
                'status' => 'menunggu',
            ]);

            if ($pc->status === 'tersedia') {
                $pc->update(['status' => 'maintenance']);
            }

            ActivityLogger::record(
                'kirim_laporan',
                Laporan::class,
                $laporan->id,
                "Mengirim laporan kerusakan {$validated['kategori_masalah']} pada aset {$pc->kode_pc}.",
            );

            User::where('role', 'laboran')->pluck('id')->each(function (int $laboranId) use ($pc, $validated) {
                Notifier::send(
                    $laboranId,
                    'Laporan Kerusakan Baru',
                    Auth::user()->name.' melaporkan kerusakan '.$validated['kategori_masalah']
                        .' pada '.$pc->nama_perangkat.' ('.$pc->kode_pc.').',
                    'pemeliharaan',
                    route('admin.laporans.index', [], false),
                );
            });

            return $laporan;
        });

        $namaPelapor = Auth::user()->name;

        WhatsAppService::kirimKeLaboran(
            "Laporan kerusakan baru\n"
            ."Pelapor: {$namaPelapor}\n"
            ."Aset: {$pc->nama_perangkat} ({$pc->kode_pc})\n"
            ."Kategori: {$validated['kategori_masalah']}\n"
            .'Prioritas: '.ucfirst((string) ($laporan->prioritas ?? 'sedang'))."\n"
            ."Deskripsi: {$validated['deskripsi']}\n"
            .'Tindak lanjut: '.WhatsAppService::tautan('/admin/laporans'),
        );

        if ($request->expectsJson()) {
            return $this->responsBerhasilJson($laporan, $pc);
        }

        return redirect()
            ->route('mahasiswa.laporan.index')
            ->with('success', 'Laporan kerusakan berhasil dikirim. Laboran akan menindaklanjuti laporan Anda.');
    }

    /**
     * Respons JSON untuk modal feedback "Laporan Kerusakan Terkirim!".
     */
    private function responsBerhasilJson(Laporan $laporan, Pc $pc): JsonResponse
    {
        return response()->json([
            'message' => 'Laporan kerusakan berhasil dikirim. Laboran akan menindaklanjuti laporan Anda.',
            'data' => [
                'id' => $laporan->id,
                'nama_aset' => $pc->nama_perangkat,
                'kode_aset' => $pc->kode_pc,
                'kategori_masalah' => $laporan->kategori_masalah,
                'prioritas_label' => 'Prioritas '.ucfirst((string) $laporan->prioritas),
                'status_label' => 'Menunggu Penanganan',
                'tanggal_label' => TanggalIndonesia::tanggal($laporan->created_at),
                'redirect_url' => route('mahasiswa.laporan.index'),
            ],
        ], 201);
    }
}
