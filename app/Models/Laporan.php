<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    public const STATUSES = ['menunggu', 'diproses', 'selesai'];

    protected $table = 'laporans';

    protected $fillable = [
        'user_id',
        'pc_id',
        'kategori_masalah',
        'deskripsi',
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
