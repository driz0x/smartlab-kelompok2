<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'sop_disetujui_at' => 'datetime',
            'reviewed_at' => 'datetime',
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

    public function bisaDibatalkan(): bool
    {
        return $this->status === 'menunggu';
    }

    public function bisaDiselesaikan(): bool
    {
        return $this->status === 'aktif';
    }

    public function labelStatus(): string
    {
        return ucfirst($this->status);
    }
}
