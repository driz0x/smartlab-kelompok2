<?php

namespace App\Models;

use App\Support\Notifier;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Peminjaman extends Model
{
    public const STATUSES = [
        'menunggu',
        'disetujui',
        'ditolak',
        'aktif',
        'selesai',
        'dibatalkan',
    ];

    public const ZONA_WAKTU = 'Asia/Jakarta';

    /**
     * Interval minimal sinkronisasi status waktu pada request GET biasa (detik).
     */
    public const INTERVAL_SINKRONISASI_WAKTU_DETIK = 30;

    /**
     * Key session untuk menyimpan timestamp sinkronisasi terakhir.
     */
    public const SESSION_SINKRONISASI_WAKTU = 'smartlab_last_time_sync';

    protected $table = 'peminjamans';

    protected $fillable = [
        'kode_booking',
        'user_id',
        'pc_id',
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
        'pengingat_hampir_habis_at',
        'pengingat_habis_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'sop_disetujui_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'pengingat_hampir_habis_at' => 'datetime',
            'pengingat_habis_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pc(): BelongsTo
    {
        return $this->belongsTo(Pc::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Status yang masih menahan slot jadwal aset.
     */
    public const STATUS_MENAHAN_SLOT = ['menunggu', 'disetujui', 'aktif'];

    /**
     * Buat kode booking unik berformat BKG-YYYYMMDD-XXX.
     */
    public static function generateKodeBooking(): string
    {
        $prefix = 'BKG-'.now()->format('Ymd').'-';
        $urutan = static::where('kode_booking', 'like', $prefix.'%')->count() + 1;

        do {
            $kode = $prefix.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
            $urutan++;
        } while (static::where('kode_booking', $kode)->exists());

        return $kode;
    }

    /**
     * Cek apakah jadwal yang diminta bentrok dengan pengajuan lain pada aset yang sama.
     */
    public static function jadwalBentrok(
        int $pcId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $abaikanId = null,
    ): bool {
        return static::query()
            ->where('pc_id', $pcId)
            ->when($abaikanId, fn ($query) => $query->whereKeyNot($abaikanId))
            ->whereIn('status', self::STATUS_MENAHAN_SLOT)
            ->whereDate('tanggal_pinjam', $tanggal)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->exists();
    }

    /**
     * Gabungkan tanggal pinjam dengan jam (HH:MM) pada zona waktu WIB.
     */
    private function gabungTanggalJam(?string $jam): Carbon
    {
        $tanggal = $this->tanggal_pinjam instanceof \DateTimeInterface
            ? $this->tanggal_pinjam->format('Y-m-d')
            : substr((string) $this->tanggal_pinjam, 0, 10);

        $jamNormal = substr((string) $jam, 0, 5);

        return Carbon::createFromFormat('Y-m-d H:i', $tanggal.' '.$jamNormal, self::ZONA_WAKTU)
            ->startOfMinute();
    }

    public function waktuMulaiCarbon(): Carbon
    {
        return $this->gabungTanggalJam($this->jam_mulai);
    }

    public function waktuSelesaiCarbon(): Carbon
    {
        return $this->gabungTanggalJam($this->jam_selesai);
    }

    /**
     * Total durasi sesi dalam menit (minimal 1 menit).
     */
    public function durasiMenit(): int
    {
        $detik = $this->waktuSelesaiCarbon()->getTimestamp() - $this->waktuMulaiCarbon()->getTimestamp();

        return max(1, (int) round($detik / 60));
    }

    /**
     * Ambang pengingat adaptif: 15 menit untuk sesi normal,
     * dan 1-2 menit untuk sesi singkat saat pengujian.
     */
    public function ambangPengingatMenit(): int
    {
        return min(15, max(1, (int) floor($this->durasiMenit() * 0.3)));
    }

    /**
     * Sisa detik menuju waktu selesai (negatif bila sudah terlambat).
     */
    public function sisaDetik(): int
    {
        return $this->waktuSelesaiCarbon()->getTimestamp() - now(self::ZONA_WAKTU)->getTimestamp();
    }

    /**
     * Kondisi waktu sesi untuk indikator UI.
     */
    public function kondisiWaktu(): string
    {
        if ($this->status === 'aktif') {
            $sisaDetik = $this->sisaDetik();

            if ($sisaDetik <= 0) {
                return 'terlambat';
            }

            if ($sisaDetik <= $this->ambangPengingatMenit() * 60) {
                return 'hampir_habis';
            }

            return 'normal';
        }

        if ($this->status === 'disetujui') {
            return now(self::ZONA_WAKTU)->greaterThanOrEqualTo($this->waktuMulaiCarbon())
                ? 'siap'
                : 'menunggu_mulai';
        }

        return $this->status;
    }

    /**
     * Ambil session dari request aktif (null saat dipanggil di CLI/test tanpa request).
     */
    private static function sesiRequestAktif(): ?Session
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        return $request && $request->hasSession() ? $request->session() : null;
    }

    /**
     * Sinkronkan status peminjaman berdasarkan waktu WIB secara aman & idempoten:
     * - disetujui -> aktif saat waktu mulai tiba
     * - kirim pengingat hampir habis sekali
     * - kirim peringatan waktu habis sekali (mahasiswa & laboran)
     *
     * Pada request GET biasa, sinkronisasi dibatasi maksimal sekali per 30 detik
     * menggunakan timestamp di session agar tidak membebani database di setiap
     * perpindahan halaman. Gunakan $paksa = true pada aksi/submit/persetujuan
     * bila status terbaru harus dipastikan langsung.
     */
    public static function sinkronkanStatusWaktu(bool $paksa = false): void
    {
        $sekarang = now(self::ZONA_WAKTU);
        $session = self::sesiRequestAktif();
        $request = app()->bound('request') ? request() : null;
        $requestGet = $request !== null && $request->isMethod('GET');
        $timestampSekarang = $sekarang->getTimestamp();

        if (! $paksa && $requestGet && $session) {
            $terakhir = (int) $session->get(self::SESSION_SINKRONISASI_WAKTU, 0);
            $selisih = $timestampSekarang - $terakhir;

            if ($terakhir > 0 && $selisih >= 0 && $selisih < self::INTERVAL_SINKRONISASI_WAKTU_DETIK) {
                return;
            }
        }

        if ($session) {
            $session->put(self::SESSION_SINKRONISASI_WAKTU, $timestampSekarang);
        }

        $kolomDasar = ['id', 'user_id', 'pc_id', 'kode_booking', 'tanggal_pinjam', 'jam_mulai', 'jam_selesai', 'status'];

        $calonAktif = static::query()
            ->where('status', 'disetujui')
            ->get($kolomDasar);

        $peminjamanAktif = static::query()
            ->where('status', 'aktif')
            ->get([...$kolomDasar, 'pengingat_hampir_habis_at', 'pengingat_habis_at']);

        if ($calonAktif->isEmpty() && $peminjamanAktif->isEmpty()) {
            return;
        }

        // Ambil seluruh data aset yang dibutuhkan sekali saja untuk kedua tahap,
        // sehingga tidak ada query tambahan di dalam loop.
        $pcIds = $calonAktif->pluck('pc_id')
            ->merge($peminjamanAktif->pluck('pc_id'))
            ->filter()
            ->unique()
            ->values();

        $pcMap = $pcIds->isNotEmpty()
            ? Pc::whereIn('id', $pcIds->all())
                ->get(['id', 'kode_pc', 'nama_perangkat', 'status'])
                ->keyBy('id')
            : collect();

        $siapAktif = $calonAktif->filter(
            fn (self $peminjaman) => $sekarang->greaterThanOrEqualTo($peminjaman->waktuMulaiCarbon())
        );

        foreach ($siapAktif as $peminjaman) {
            DB::transaction(function () use ($peminjaman, $kolomDasar, $pcMap) {
                $fresh = static::whereKey($peminjaman->id)
                    ->lockForUpdate()
                    ->first($kolomDasar);

                if (! $fresh || $fresh->status !== 'disetujui') {
                    return;
                }

                $fresh->update(['status' => 'aktif']);

                $pc = $pcMap->get($fresh->pc_id);

                if ($pc && $pc->status !== 'dipinjam') {
                    $pc->update(['status' => 'dipinjam']);
                }

                $namaAset = $pc->nama_perangkat ?? 'aset laboratorium';
                $kodeAset = $pc->kode_pc ?? '-';
                $jamSelesai = $fresh->waktuSelesaiCarbon()->format('H:i');

                Notifier::send(
                    $fresh->user_id,
                    'Sesi Peminjaman Dimulai',
                    "Sesi peminjaman {$fresh->kode_booking} untuk {$namaAset} ({$kodeAset}) telah dimulai dan aset siap/sedang digunakan hingga pukul {$jamSelesai} WIB.",
                    'peminjaman',
                    route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false),
                );
            });
        }

        if ($peminjamanAktif->isEmpty()) {
            return;
        }

        // Kandidat pengingat waktu habis dihitung di memori agar daftar laboran
        // dan nama mahasiswa cukup diambil satu kali bila memang dibutuhkan.
        $kandidatHabis = $peminjamanAktif->filter(function (self $peminjaman) use ($sekarang) {
            if ($peminjaman->pengingat_habis_at !== null) {
                return false;
            }

            return $peminjaman->waktuSelesaiCarbon()->getTimestamp() <= $sekarang->getTimestamp();
        });

        $laboranIds = [];
        $namaMahasiswaMap = [];

        if ($kandidatHabis->isNotEmpty()) {
            $laboranIds = User::where('role', 'laboran')->pluck('id')->all();
            $namaMahasiswaMap = User::whereIn('id', $kandidatHabis->pluck('user_id')->unique()->all())
                ->pluck('name', 'id')
                ->all();
        }

        $kolomAktif = [...$kolomDasar, 'pengingat_hampir_habis_at', 'pengingat_habis_at'];

        foreach ($peminjamanAktif as $peminjaman) {
            $sisaDetik = $peminjaman->waktuSelesaiCarbon()->getTimestamp() - $sekarang->getTimestamp();

            if ($sisaDetik <= 0) {
                if ($peminjaman->pengingat_habis_at !== null) {
                    continue;
                }

                DB::transaction(function () use ($peminjaman, $sekarang, $kolomAktif, $pcMap, $laboranIds, $namaMahasiswaMap) {
                    $fresh = static::whereKey($peminjaman->id)
                        ->lockForUpdate()
                        ->first($kolomAktif);

                    if (! $fresh || $fresh->status !== 'aktif' || $fresh->pengingat_habis_at !== null) {
                        return;
                    }

                    $fresh->update(['pengingat_habis_at' => $sekarang]);

                    $pc = $pcMap->get($fresh->pc_id);
                    $namaAset = $pc->nama_perangkat ?? 'aset laboratorium';
                    $kodeAset = $pc->kode_pc ?? '-';
                    $jamSelesai = $fresh->waktuSelesaiCarbon()->format('H:i');
                    $tautanMahasiswa = route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false);

                    Notifier::send(
                        $fresh->user_id,
                        'Waktu Peminjaman Telah Berakhir',
                        "Waktu peminjaman {$fresh->kode_booking} untuk {$namaAset} ({$kodeAset}) telah berakhir pada pukul {$jamSelesai} WIB. Segera kembalikan aset dan tekan tombol Selesaikan Sesi.",
                        'pengingat',
                        $tautanMahasiswa,
                    );

                    $namaMahasiswa = $namaMahasiswaMap[$fresh->user_id] ?? 'Mahasiswa';
                    $tautanLaboran = route('admin.peminjamans.index', [], false);

                    foreach ($laboranIds as $laboranId) {
                        Notifier::send(
                            (int) $laboranId,
                            'Sesi Peminjaman Melewati Batas Waktu',
                            "Sesi peminjaman {$fresh->kode_booking} milik {$namaMahasiswa} untuk {$namaAset} ({$kodeAset}) telah melewati jadwal selesai pukul {$jamSelesai} WIB.",
                            'peminjaman',
                            $tautanLaboran,
                        );
                    }
                });

                continue;
            }

            $ambangDetik = $peminjaman->ambangPengingatMenit() * 60;

            if ($sisaDetik > $ambangDetik || $peminjaman->pengingat_hampir_habis_at !== null) {
                continue;
            }

            DB::transaction(function () use ($peminjaman, $sekarang, $kolomAktif, $pcMap) {
                $fresh = static::whereKey($peminjaman->id)
                    ->lockForUpdate()
                    ->first($kolomAktif);

                if (! $fresh || $fresh->status !== 'aktif' || $fresh->pengingat_hampir_habis_at !== null) {
                    return;
                }

                $fresh->update(['pengingat_hampir_habis_at' => $sekarang]);

                $pc = $pcMap->get($fresh->pc_id);
                $namaAset = $pc->nama_perangkat ?? 'aset laboratorium';
                $kodeAset = $pc->kode_pc ?? '-';
                $jamSelesai = $fresh->waktuSelesaiCarbon()->format('H:i');

                Notifier::send(
                    $fresh->user_id,
                    'Waktu Peminjaman Hampir Habis',
                    "Waktu peminjaman {$fresh->kode_booking} untuk {$namaAset} ({$kodeAset}) hampir habis dan berakhir pukul {$jamSelesai} WIB. Bersiaplah mengakhiri sesi dan kembalikan aset.",
                    'pengingat',
                    route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false),
                );
            });
        }
    }

    /**
     * Tandai notifikasi pengingat sesi (hampir habis / waktu habis / peringatan
     * laboran) milik kode booking ini sebagai sudah dibaca saat sesi berakhir.
     */
    public function tandaiPengingatTerkaitSudahDibaca(): int
    {
        $kodeBooking = trim((string) $this->kode_booking);

        if ($kodeBooking === '') {
            return 0;
        }

        $polaKode = '%'.$kodeBooking.'%';

        return AppNotification::query()
            ->whereNull('read_at')
            ->where(function ($query) use ($polaKode) {
                $query->where(function ($queryMahasiswa) use ($polaKode) {
                    $queryMahasiswa->where('user_id', $this->user_id)
                        ->where('judul', 'like', 'Waktu Peminjaman%')
                        ->where('pesan', 'like', $polaKode);
                })->orWhere(function ($queryLaboran) use ($polaKode) {
                    $queryLaboran->where('judul', 'Sesi Peminjaman Melewati Batas Waktu')
                        ->where('pesan', 'like', $polaKode);
                });
            })
            ->update(['read_at' => now()]);
    }

    public function bisaDibatalkan(): bool
    {
        return $this->status === 'menunggu';
    }

    public function bisaDiselesaikan(): bool
    {
        // Selalu boleh diselesaikan selama sesi aktif, termasuk saat terlambat.
        return $this->status === 'aktif';
    }

    public function labelStatus(): string
    {
        return ucfirst($this->status);
    }
}
