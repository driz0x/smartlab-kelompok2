<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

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

    /**
     * Ilustrasi bawaan (SVG) per kategori aset lab.
     *
     * @var array<string, string>
     */
    public const GAMBAR_DEFAULT = [
        'pc' => 'images/assets/pc.svg',
        'laptop' => 'images/assets/laptop.svg',
        'printer' => 'images/assets/printer.svg',
        'proyektor' => 'images/assets/proyektor.svg',
        'jaringan' => 'images/assets/jaringan.svg',
    ];

    protected $fillable = [
        'kode_pc',
        'nama_perangkat',
        'kategori',
        'spesifikasi',
        'gambar',
        'lokasi',
        'nomor_meja',
        'status',
    ];

    /**
     * @var list<string>
     */
    protected $appends = ['gambar_url', 'lokasi_label'];

    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    /**
     * Muat penanda tiket laporan aktif per aset dalam satu query (dua subquery
     * EXISTS) agar dropdown laporan tidak memicu N+1 di dalam loop Blade.
     */
    public function scopeWithStatusLaporanAktif(Builder $query): Builder
    {
        return $query->withExists([
            'laporans as laporan_diproses_exists' => fn (Builder $laporan) => $laporan
                ->where('status', Laporan::STATUS_DIPROSES),
            'laporans as laporan_menunggu_exists' => fn (Builder $laporan) => $laporan
                ->where('status', Laporan::STATUS_MENUNGGU),
        ]);
    }

    /**
     * Aset dikunci bila unit sedang pemeliharaan atau tiketnya sudah diproses
     * laboran. Keduanya memakai penanda "sedang dalam pemeliharaan".
     */
    public function sedangDalamPemeliharaan(): bool
    {
        return $this->status === 'maintenance'
            || (bool) ($this->laporan_diproses_exists ?? false);
    }

    /**
     * Aset dengan tiket yang masih menunggu antrean laboran.
     */
    public function memilikiLaporanMenunggu(): bool
    {
        return (bool) ($this->laporan_menunggu_exists ?? false);
    }

    /**
     * Apakah aset boleh dipilih pada form laporan kerusakan baru.
     */
    public function terkunciUntukLaporan(): bool
    {
        return $this->sedangDalamPemeliharaan() || $this->memilikiLaporanMenunggu();
    }

    /**
     * Label alasan penguncian yang ditampilkan di dropdown & tombol pintas.
     */
    public function labelTerkunciLaporan(): ?string
    {
        if ($this->sedangDalamPemeliharaan()) {
            return 'Sedang dalam pemeliharaan - tidak dapat dipilih';
        }

        if ($this->memilikiLaporanMenunggu()) {
            return 'Laporan sedang menunggu - tidak dapat dipilih';
        }

        return null;
    }

    /**
     * URL foto aset. Memakai unggahan laboran bila tersedia, jika tidak
     * jatuh ke ilustrasi default sesuai kategori perangkat.
     */
    public function getGambarUrlAttribute(): string
    {
        $gambar = trim((string) ($this->attributes['gambar'] ?? ''));

        if ($gambar !== '') {
            if (Str::startsWith(strtolower($gambar), ['http://', 'https://'])) {
                return $gambar;
            }

            $kandidat = str_contains($gambar, '/')
                ? [$gambar]
                : ['uploads/assets/'.$gambar, 'images/assets/'.$gambar];

            foreach ($kandidat as $path) {
                if (is_file(public_path($path))) {
                    return asset($path);
                }
            }
        }

        return asset(static::gambarDefault($this->kategori));
    }

    /**
     * Path ilustrasi default untuk kategori aset tertentu.
     */
    public static function gambarDefault(?string $kategori): string
    {
        $kategori = (string) $kategori;

        $kunci = match (true) {
            str_contains($kategori, 'Laptop') => 'laptop',
            str_contains($kategori, 'Printer') => 'printer',
            str_contains($kategori, 'Proyektor') => 'proyektor',
            str_contains($kategori, 'Jaringan'), str_contains($kategori, 'Periferal') => 'jaringan',
            default => 'pc',
        };

        return self::GAMBAR_DEFAULT[$kunci];
    }

    /**
     * Label lokasi adaptif: aset portabel tanpa nomor meja tidak
     * menampilkan teks meja kosong.
     */
    public function getLokasiLabelAttribute(): string
    {
        $lokasi = trim((string) ($this->lokasi ?? ''));

        if ($lokasi === '') {
            return 'Lokasi belum diisi';
        }

        return $this->nomor_meja
            ? $lokasi.' • Meja '.$this->nomor_meja
            : $lokasi;
    }
}
