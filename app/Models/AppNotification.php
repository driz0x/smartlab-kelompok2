<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'judul',
        'pesan',
        'tipe',
        'tautan',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Normalisasi tautan notifikasi menjadi path relatif yang aman.
     *
     * Data lama yang menyimpan URL absolut ke host sendiri/lokal
     * (mis. http://127.0.0.1:8000/peminjaman?status=aktif) diambil hanya
     * path + query-nya. Skema berbahaya seperti javascript: ditolak.
     */
    public static function normalisasiTautan(?string $tautan): ?string
    {
        $nilai = trim((string) $tautan);

        if ($nilai === '') {
            return null;
        }

        // Hapus karakter kontrol yang dapat dipakai menyamarkan skema URL.
        $nilai = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $nilai));

        if ($nilai === '' || str_contains($nilai, '\\') || str_starts_with($nilai, '//')) {
            return null;
        }

        if (str_starts_with($nilai, '/')) {
            return $nilai;
        }

        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.\-]*):/', $nilai, $cocok)) {
            $skema = strtolower($cocok[1]);

            if (! in_array($skema, ['http', 'https'], true)) {
                return null;
            }

            $bagian = parse_url($nilai);

            if (! is_array($bagian) || empty($bagian['host'])) {
                return null;
            }

            if (! self::adalahHostInternal(strtolower((string) $bagian['host']))) {
                return null;
            }

            $path = (string) ($bagian['path'] ?? '/');

            if ($path === '') {
                $path = '/';
            } elseif (! str_starts_with($path, '/')) {
                $path = '/'.$path;
            }

            $query = isset($bagian['query']) && $bagian['query'] !== ''
                ? '?'.$bagian['query']
                : '';

            return $path.$query;
        }

        // Path relatif tanpa garis miring awal (mis. "home") tetap aman.
        return '/'.ltrim($nilai, '/');
    }

    private static function adalahHostInternal(string $host): bool
    {
        $host = trim($host, '[]');

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return true;
        }

        $hostInternal = [];

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (is_string($appHost) && $appHost !== '') {
            $hostInternal[] = strtolower(trim($appHost, '[]'));
        }

        if (app()->bound('request') && ($request = request())) {
            $requestHost = $request->getHost();

            if (is_string($requestHost) && $requestHost !== '') {
                $hostInternal[] = strtolower(trim($requestHost, '[]'));
            }
        }

        return in_array($host, $hostInternal, true);
    }

    public function getTautanAttribute(mixed $value): ?string
    {
        return self::normalisasiTautan(is_string($value) ? $value : null);
    }

    public function setTautanAttribute(mixed $value): void
    {
        $this->attributes['tautan'] = self::normalisasiTautan(is_string($value) ? $value : null);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function markAsRead(): bool
    {
        return $this->update(['read_at' => now()]);
    }
}
