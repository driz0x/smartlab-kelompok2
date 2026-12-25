<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppService
{
    private const HOST_LOKAL = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];

    /**
     * Tentukan apakah notifikasi WhatsApp diaktifkan.
     */
    public static function aktif(): bool
    {
        return (bool) filter_var(
            config('services.whatsapp.enabled', false),
            FILTER_VALIDATE_BOOLEAN,
        );
    }

    /**
     * Normalisasi nomor WhatsApp Indonesia menjadi format 628xxxxxxxxxx.
     *
     * Menerima awalan 08..., 628..., 8..., serta +62 dengan pemisah spasi/strip.
     * Mengembalikan null bila format tidak valid.
     */
    public static function normalisasiNomor(?string $nomor): ?string
    {
        $nomor = trim((string) $nomor);

        if ($nomor === '') {
            return null;
        }

        $bersih = preg_replace('/[\s\-+]+/', '', $nomor);

        if (! is_string($bersih) || $bersih === '' || ! ctype_digit($bersih)) {
            return null;
        }

        if (str_starts_with($bersih, '08')) {
            $hasil = '628'.substr($bersih, 2);
        } elseif (str_starts_with($bersih, '628')) {
            $hasil = $bersih;
        } elseif (str_starts_with($bersih, '8')) {
            $hasil = '62'.$bersih;
        } else {
            return null;
        }

        return preg_match('/^628[1-9]\d{6,10}$/', $hasil) === 1 ? $hasil : null;
    }

    /**
     * Bentuk URL tautan penuh berbasis APP_URL dan path relatif.
     *
     * Tidak pernah mengembalikan host lokal (localhost/127.0.0.1); bila
     * APP_URL mengarah ke host lokal, fallback ke host request non-lokal
     * atau path relatif saja.
     */
    public static function tautan(string $path): string
    {
        $path = '/'.ltrim($path, '/');
        $base = rtrim((string) config('app.url'), '/');
        $host = parse_url($base, PHP_URL_HOST);
        $host = is_string($host) ? strtolower(trim($host, '[]')) : '';

        if ($base !== '' && $host !== '' && ! in_array($host, self::HOST_LOKAL, true)) {
            return $base.$path;
        }

        if (app()->bound('request')) {
            $request = request();
            $requestHost = strtolower(trim((string) $request->getHost(), '[]'));

            if ($requestHost !== '' && ! in_array($requestHost, self::HOST_LOKAL, true)) {
                return rtrim($request->getSchemeAndHttpHost(), '/').$path;
            }
        }

        return $path;
    }

    /**
     * Samarkan nomor tujuan untuk log agar tidak membocorkan data pribadi.
     */
    public static function maskNomor(string $nomor): string
    {
        $panjang = strlen($nomor);

        if ($panjang <= 6) {
            return str_repeat('*', $panjang);
        }

        return substr($nomor, 0, 4)
            .str_repeat('*', max(3, $panjang - 7))
            .substr($nomor, -3);
    }

    /**
     * Kirim pesan WhatsApp secara fail-safe ke satu nomor.
     *
     * Kegagalan atau timeout tidak pernah dilempar ke pemanggil agar transaksi
     * database tetap berhasil. Token tidak pernah ditulis ke log.
     */
    public static function kirim(?string $nomor, string $pesan): bool
    {
        if (! self::aktif()) {
            return false;
        }

        $tujuan = self::normalisasiNomor($nomor);

        if ($tujuan === null) {
            return false;
        }

        $driver = strtolower(trim((string) config('services.whatsapp.driver', 'log')));

        try {
            return match ($driver) {
                'log' => self::kirimViaLog($tujuan, $pesan),
                'fonnte' => self::kirimViaFonnte($tujuan, $pesan),
                'meta' => self::kirimViaMeta($tujuan, $pesan),
                default => self::catatDriverTidakDikenal($driver, $tujuan),
            };
        } catch (Throwable $exception) {
            self::catatKegagalan($driver, $tujuan, $exception->getMessage());

            return false;
        }
    }

    /**
     * Kirim notifikasi WhatsApp ke satu pengguna bila nomornya tersedia.
     */
    public static function kirimKePengguna(?User $user, string $pesan): bool
    {
        if (! $user) {
            return false;
        }

        return self::kirim($user->no_whatsapp ?? null, $pesan);
    }

    /**
     * Kirim notifikasi WhatsApp ke seluruh laboran yang mengisi nomor WhatsApp.
     */
    public static function kirimKeLaboran(string $pesan): int
    {
        if (! self::aktif()) {
            return 0;
        }

        $terkirim = 0;

        User::query()
            ->where('role', 'laboran')
            ->whereNotNull('no_whatsapp')
            ->where('no_whatsapp', '<>', '')
            ->get(['id', 'no_whatsapp'])
            ->each(function (User $laboran) use ($pesan, &$terkirim): void {
                if (self::kirim($laboran->no_whatsapp, $pesan)) {
                    $terkirim++;
                }
            });

        return $terkirim;
    }

    private static function kirimViaLog(string $nomor, string $pesan): bool
    {
        Log::info('Simulasi pengiriman notifikasi WhatsApp (driver log).', [
            'tujuan' => self::maskNomor($nomor),
            'ringkasan' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $pesan)), 160),
        ]);

        return true;
    }

    private static function kirimViaFonnte(string $nomor, string $pesan): bool
    {
        $token = trim((string) config('services.whatsapp.fonnte.token'));

        if ($token === '') {
            self::catatKegagalan('fonnte', $nomor, 'Token Fonnte belum dikonfigurasi.');

            return false;
        }

        $url = trim((string) config('services.whatsapp.fonnte.url'));

        if ($url === '') {
            $url = 'https://api.fonnte.com/send';
        }

        $timeout = max(1, (int) config('services.whatsapp.timeout', 4));

        $response = Http::timeout($timeout)
            ->withHeaders(['Authorization' => $token])
            ->post($url, [
                'target' => $nomor,
                'message' => $pesan,
                'countryCode' => '62',
            ]);

        if (! $response->successful()) {
            self::catatKegagalan('fonnte', $nomor, 'HTTP '.$response->status(), $token);

            return false;
        }

        $data = $response->json();

        if (
            is_array($data)
            && array_key_exists('status', $data)
            && filter_var($data['status'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === false
        ) {
            $alasan = trim((string) ($data['reason'] ?? $data['detail'] ?? ''));
            self::catatKegagalan(
                'fonnte',
                $nomor,
                $alasan !== '' ? 'Fonnte menolak: '.$alasan : 'Fonnte mengembalikan status false.',
                $token,
            );

            return false;
        }

        Log::info('Notifikasi WhatsApp diterima provider.', [
            'driver' => 'fonnte',
            'tujuan' => self::maskNomor($nomor),
            'http_status' => $response->status(),
        ]);

        return true;
    }

    /**
     * Placeholder terstruktur untuk Meta WhatsApp Cloud API.
     *
     * Cabang ini siap diaktifkan setelah kredensial Meta diisi pada konfigurasi.
     */
    private static function kirimViaMeta(string $nomor, string $pesan): bool
    {
        $token = trim((string) config('services.whatsapp.meta.token'));
        $phoneNumberId = trim((string) config('services.whatsapp.meta.phone_number_id'));

        if ($token === '' || $phoneNumberId === '') {
            self::catatKegagalan('meta', $nomor, 'Kredensial Meta WhatsApp belum dikonfigurasi.');

            return false;
        }

        $graphUrl = rtrim(
            (string) config('services.whatsapp.meta.graph_url', 'https://graph.facebook.com/v20.0'),
            '/',
        );
        $timeout = max(1, (int) config('services.whatsapp.timeout', 4));

        $response = Http::timeout($timeout)
            ->withToken($token)
            ->post($graphUrl.'/'.$phoneNumberId.'/messages', [
                'messaging_product' => 'whatsapp',
                'to' => $nomor,
                'type' => 'text',
                'text' => ['body' => $pesan],
            ]);

        if (! $response->successful()) {
            self::catatKegagalan('meta', $nomor, 'HTTP '.$response->status(), $token);

            return false;
        }

        return true;
    }

    private static function catatDriverTidakDikenal(string $driver, string $nomor): bool
    {
        Log::warning('Driver notifikasi WhatsApp tidak dikenali.', [
            'driver' => $driver,
            'tujuan' => self::maskNomor($nomor),
        ]);

        return false;
    }

    private static function catatKegagalan(
        string $driver,
        string $nomor,
        string $pesanError,
        ?string $token = null,
    ): void {
        if (is_string($token) && $token !== '') {
            $pesanError = str_replace($token, '[token]', $pesanError);
        }

        Log::warning('Gagal mengirim notifikasi WhatsApp.', [
            'driver' => $driver,
            'tujuan' => self::maskNomor($nomor),
            'error' => Str::limit($pesanError, 300),
        ]);
    }
}
