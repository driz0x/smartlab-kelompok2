<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Laporan extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    /**
     * Status tiket yang masih dianggap aktif dan mengunci aset dari laporan baru.
     *
     * @var list<string>
     */
    public const STATUS_AKTIF = [self::STATUS_MENUNGGU, self::STATUS_DIPROSES];

    public const STATUSES = [self::STATUS_MENUNGGU, self::STATUS_DIPROSES, self::STATUS_SELESAI];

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

    /**
     * URL publik foto bukti kerusakan.
     *
     * Foto disimpan sebagai path relatif (`uploads/laporan/...`) di direktori
     * publik, sehingga sisi mahasiswa dan laboran memakai pembentukan URL yang
     * sama melalui accessor ini.
     */
    protected function fotoBuktiUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $foto = trim((string) $this->foto_bukti);

            if ($foto === '') {
                return null;
            }

            if (Str::startsWith(strtolower($foto), ['http://', 'https://'])) {
                return $foto;
            }

            return asset($foto);
        });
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
