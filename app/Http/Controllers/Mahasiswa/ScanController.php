<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pc;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    public function index(Request $request)
    {
        $kode = trim((string) $request->input('kode', ''));
        $hasil = $kode !== '' ? $this->resolve($kode) : null;

        return view('mahasiswa.scan.index', compact('hasil', 'kode'));
    }

    public function lookup(Request $request): JsonResponse
    {
        $kode = trim((string) $request->input('kode', ''));

        if ($kode === '') {
            return response()->json([
                'ditemukan' => false,
                'pesan' => 'Kode aset tidak boleh kosong.',
            ], 422);
        }

        return response()->json($this->resolve($kode));
    }

    /**
     * Terjemahkan payload QR menjadi data aset yang bisa ditindaklanjuti.
     *
     * Format payload yang dihasilkan modul Laboran:
     * "SmartLab | LAB-PC-001 | Nama Perangkat | Lab & Meja".
     * Kode aset polos (mis. LAB-PC-001) juga tetap diterima sebagai cadangan.
     *
     * @return array<string, mixed>
     */
    private function resolve(string $kode): array
    {
        $kodeBersih = $this->extractKode($kode);

        $pc = Pc::withStatusLaporanAktif()
            ->whereRaw('LOWER(kode_pc) = ?', [strtolower($kodeBersih)])
            ->first();

        if (! $pc) {
            return [
                'ditemukan' => false,
                'kode' => $kodeBersih,
                'pesan' => "Aset dengan kode {$kodeBersih} tidak ditemukan. Periksa kembali kode pada label atau hubungi laboran.",
            ];
        }

        return [
            'ditemukan' => true,
            'kode' => $pc->kode_pc,
            'pc' => [
                'id' => $pc->id,
                'kode_pc' => $pc->kode_pc,
                'nama_perangkat' => $pc->nama_perangkat,
                'kategori' => $pc->kategori,
                'spesifikasi' => $pc->spesifikasi,
                'lokasi' => $pc->lokasi,
                'nomor_meja' => $pc->nomor_meja,
                'lokasi_label' => $pc->lokasi_label,
                'gambar_url' => $pc->gambar_url,
                'status' => $pc->status,
            ],
            'aksi' => [
                'pinjam' => $pc->status === 'tersedia'
                    ? route('mahasiswa.katalog.show', $pc)
                    : null,
                'lapor' => route('mahasiswa.laporan.index', ['pc_id' => $pc->id]),
                'boleh_lapor' => ! $pc->terkunciUntukLaporan(),
                'alasan_lapor' => $pc->labelTerkunciLaporan(),
            ],
        ];
    }

    private function extractKode(string $payload): string
    {
        $payload = trim($payload);

        if (str_contains($payload, '|')) {
            $bagian = array_values(array_filter(
                array_map('trim', explode('|', $payload)),
                fn (string $item) => $item !== '',
            ));

            foreach ($bagian as $item) {
                if (strtolower($item) === 'smartlab') {
                    continue;
                }

                return $item;
            }
        }

        return $payload;
    }
}
