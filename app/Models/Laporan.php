<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    public const STATUSES = ['menunggu', 'diproses', 'selesai'];

    public const KATEGORI_MASALAH = [
        'Hardware',
        'Software',
        'Jaringan',
        'Periferal',
        'Lainnya',
    ];

    public const PRIORITAS = ['rendah', 'sedang', 'tinggi'];

    protected $table = 'laporans';

    protected $fillable = [
        'user_id',
        'pc_id',
        'kategori_masalah',
        'prioritas',
        'deskripsi',
        'foto_bukti',
        'catatan_laboran',
        'handled_by',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pc(): BelongsTo
    {
        return $this->belongsTo(Pc::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
