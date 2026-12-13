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
}
