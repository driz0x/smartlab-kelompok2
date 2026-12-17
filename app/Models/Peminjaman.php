<?php

namespace App\Models;

use App\Support\Notifier;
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
     * Sinkronkan status peminjaman berdasarkan waktu WIB secara aman & idempoten:
     * - disetujui -> aktif saat waktu mulai tiba
     * - kirim pengingat hampir habis sekali
     * - kirim peringatan waktu habis sekali (mahasiswa & laboran)
     */
    public static function sinkronkanStatusWaktu(): void
    {
        $sekarang = now(self::ZONA_WAKTU);

        $calonAktif = static::with('pc')
            ->where('status', 'disetujui')
            ->get();

        foreach ($calonAktif as $peminjaman) {
            if (! $sekarang->greaterThanOrEqualTo($peminjaman->waktuMulaiCarbon())) {
                continue;
            }

            DB::transaction(function () use ($peminjaman) {
                $fresh = static::whereKey($peminjaman->id)->lockForUpdate()->first();

                if (! $fresh || $fresh->status !== 'disetujui') {
                    return;
                }

                $fresh->update(['status' => 'aktif']);

                $pc = Pc::whereKey($fresh->pc_id)->first();

                if ($pc) {
                    $pc->update(['status' => 'dipinjam']);
                }

                $fresh->loadMissing('pc');
                $namaAset = $fresh->pc->nama_perangkat ?? 'aset laboratorium';
                $kodeAset = $fresh->pc->kode_pc ?? '-';
                $jamSelesai = $fresh->waktuSelesaiCarbon()->format('H:i');

                Notifier::send(
                    $fresh->user_id,
                    'Sesi Peminjaman Dimulai',
                    "Sesi peminjaman {$fresh->kode_booking} untuk {$namaAset} ({$kodeAset}) telah dimulai dan aset siap/sedang digunakan hingga pukul {$jamSelesai} WIB.",
                    'peminjaman',
                    route('mahasiswa.peminjaman.index', ['status' => 'aktif']),
                );
            });
        }

        $peminjamanAktif = static::with('pc')
            ->where('status', 'aktif')
            ->get();

        foreach ($peminjamanAktif as $peminjaman) {
            $sekarang = now(self::ZONA_WAKTU);
            $waktuSelesai = $peminjaman->waktuSelesaiCarbon();
            $sisaDetik = $waktuSelesai->getTimestamp() - $sekarang->getTimestamp();

            if ($sisaDetik <= 0) {
                if ($peminjaman->pengingat_habis_at !== null) {
                    continue;
                }

                DB::transaction(function () use ($peminjaman, $sekarang) {
                    $fresh = static::with('pc')->whereKey($peminjaman->id)->lockForUpdate()->first();

                    if (! $fresh || $fresh->status !== 'aktif' || $fresh->pengingat_habis_at !== null) {
                        return;
                    }

                    $fresh->update(['pengingat_habis_at' => $sekarang]);

                    $namaAset = $fresh->pc->nama_perangkat ?? 'aset laboratorium';
                    $kodeAset = $fresh->pc->kode_pc ?? '-';
                    $jamSelesai = $fresh->waktuSelesaiCarbon()->format('H:i');
                    $tautanMahasiswa = route('mahasiswa.peminjaman.index', ['status' => 'aktif']);

                    Notifier::send(
                        $fresh->user_id,
                        'Waktu Peminjaman Telah Berakhir',
                        "Waktu peminjaman {$fresh->kode_booking} untuk {$namaAset} ({$kodeAset}) telah berakhir pada pukul {$jamSelesai} WIB. Segera kembalikan aset dan tekan tombol Selesaikan Sesi.",
                        'pengingat',
                        $tautanMahasiswa,
                    );

                    User::where('role', 'laboran')->pluck('id')->each(function (int $laboranId) use ($fresh, $namaAset, $kodeAset, $jamSelesai) {
                        $namaMahasiswa = $fresh->user->name ?? 'Mahasiswa';

                        Notifier::send(
                            $laboranId,
                            'Sesi Peminjaman Melewati Batas Waktu',
                            "Sesi peminjaman {$fresh->kode_booking} milik {$namaMahasiswa} untuk {$namaAset} ({$kodeAset}) telah melewati jadwal selesai pukul {$jamSelesai} WIB.",
                            'peminjaman',
                            route('admin.peminjamans.index'),
                        );
                    });
                });

                continue;
            }

            if ($sisaDetik < 1) {
                continue;
            }

            $ambangDetik = $peminjaman->ambangPengingatMenit() * 60;

            if ($sisaDetik > $ambangDetik || $peminjaman->pengingat_hampir_habis_at !== null) {
                continue;
            }

            DB::transaction(function () use ($peminjaman, $sekarang) {
                $fresh = static::with('pc')->whereKey($peminjaman->id)->lockForUpdate()->first();

                if (! $fresh || $fresh->status !== 'aktif' || $fresh->pengingat_hampir_habis_at !== null) {
                    return;
                }

                $fresh->update(['pengingat_hampir_habis_at' => $sekarang]);

                $namaAset = $fresh->pc->nama_perangkat ?? 'aset laboratorium';
                $kodeAset = $fresh->pc->kode_pc ?? '-';
                $jamSelesai = $fresh->waktuSelesaiCarbon()->format('H:i');

                Notifier::send(
                    $fresh->user_id,
                    'Waktu Peminjaman Hampir Habis',
                    "Waktu peminjaman {$fresh->kode_booking} untuk {$namaAset} ({$kodeAset}) hampir habis dan berakhir pukul {$jamSelesai} WIB. Bersiaplah mengakhiri sesi dan kembalikan aset.",
                    'pengingat',
                    route('mahasiswa.peminjaman.index', ['status' => 'aktif']),
                );
            });
        }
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
