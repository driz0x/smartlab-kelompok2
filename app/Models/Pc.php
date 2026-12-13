<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pc extends Model
{
    use SoftDeletes;

    public const KATEGORI = [
        'PC & Komputer',
        'Laptop',
        'Printer',
        'Proyektor',
        'Jaringan & Periferal',
    ];

    public const STATUSES = ['tersedia', 'dipinjam', 'maintenance'];

    protected $fillable = [
        'kode_pc',
        'nama_perangkat',
        'kategori',
        'spesifikasi',
        'lokasi',
        'nomor_meja',
        'status',
    ];

    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }
}
