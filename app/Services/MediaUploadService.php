<?php

namespace App\Services;

use App\Exceptions\MediaUploadException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class MediaUploadService
{
    /**
     * Unggah foto ke Supabase Storage bila kredensial tersedia, atau ke
     * penyimpanan lokal `public/uploads/{folder}` sebagai fallback.
     *
     * @return string URL publik penuh (Supabase) atau path relatif `uploads/...` (lokal).
     *
     * @throws MediaUploadException
     */
    public function upload(UploadedFile $file, string $folder = 'assets', ?string $prefix = null): string
    {
        $folder = trim($folder, '/') ?: 'assets';
        $ekstensi = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $slugPrefix = Str::slug((string) $prefix);
        $nama = ($slugPrefix !== '' ? $slugPrefix.'-' : '')
            .now()->format('YmdHis')
            .'-'
            .Str::lower(Str::random(6))
            .'.'
            .$ekstensi;

        if ($this->supabaseAktif()) {
            return $this->uploadKeSupabase($file, $folder, $nama);
        }

        return $this->simpanLokal($file, $folder, $nama);
    }

    /**
     * Hapus foto lama secara aman, baik objek Supabase Storage maupun berkas
     * lokal di `public/uploads/`. Kegagalan penghapusan hanya dicatat ke log.
     */
    public function delete(?string $path): void
    {
        $path = trim((string) $path);

        if ($path === '') {
            return;
        }

        try {
            if (Str::startsWith(strtolower($path), ['http://', 'https://'])) {
                $this->hapusDiSupabase($path);

                return;
            }

            $this->hapusLokal($path);
        } catch (Throwable $exception) {
            Log::warning('Gagal menghapus foto lama dari penyimpanan.', [
                'path' => $path,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function supabaseAktif(): bool
    {
        return trim((string) config('services.supabase.url')) !== ''
            && trim((string) config('services.supabase.service_role_key')) !== '';
    }

    private function supabaseUrl(): string
    {
        return rtrim(trim((string) config('services.supabase.url')), '/');
    }

    private function supabaseKey(): string
    {
        return trim((string) config('services.supabase.service_role_key'));
    }

    private function supabaseBucket(): string
    {
        return trim((string) config('services.supabase.bucket', 'smartlab')) ?: 'smartlab';
    }

    /**
     * @throws MediaUploadException
     */
    private function uploadKeSupabase(UploadedFile $file, string $folder, string $nama): string
    {
        $baseUrl = $this->supabaseUrl();
        $key = $this->supabaseKey();
        $bucket = $this->supabaseBucket();
        $path = $folder.'/'.$nama;
        $endpoint = "{$baseUrl}/storage/v1/object/{$bucket}/{$path}";

        try {
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $isiBerkas = file_get_contents($file->getRealPath());

            if ($isiBerkas === false) {
                throw new MediaUploadException('Berkas foto tidak dapat dibaca.');
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$key,
                'apikey' => $key,
                'x-upsert' => 'true',
                'Content-Type' => $mime,
            ])
                ->withBody($isiBerkas, $mime)
                ->post($endpoint);

            if (! $response->successful()) {
                Log::error('Gagal mengunggah foto ke Supabase Storage.', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'response' => Str::limit($response->body(), 500),
                ]);

                throw new MediaUploadException('Gagal mengunggah foto ke Supabase Storage.');
            }

            return "{$baseUrl}/storage/v1/object/public/{$bucket}/{$path}";
        } catch (MediaUploadException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Gagal mengunggah foto ke Supabase Storage.', [
                'endpoint' => $endpoint,
                'message' => $exception->getMessage(),
            ]);

            throw new MediaUploadException('Gagal mengunggah foto ke Supabase Storage.', 0, $exception);
        }
    }

    /**
     * @throws MediaUploadException
     */
    private function simpanLokal(UploadedFile $file, string $folder, string $nama): string
    {
        $folderPath = public_path('uploads/'.$folder);

        try {
            if (! is_dir($folderPath) && ! mkdir($folderPath, 0775, true) && ! is_dir($folderPath)) {
                throw new MediaUploadException('Direktori unggahan lokal tidak dapat dibuat.');
            }

            $file->move($folderPath, $nama);

            return 'uploads/'.$folder.'/'.$nama;
        } catch (MediaUploadException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::error('Gagal menyimpan foto ke penyimpanan lokal.', [
                'folder' => $folderPath,
                'nama' => $nama,
                'message' => $exception->getMessage(),
            ]);

            throw new MediaUploadException('Gagal menyimpan foto ke penyimpanan lokal.', 0, $exception);
        }
    }

    private function hapusDiSupabase(string $url): void
    {
        if (! $this->supabaseAktif()) {
            return;
        }

        $baseUrl = $this->supabaseUrl();
        $bucket = $this->supabaseBucket();
        $prefix = "{$baseUrl}/storage/v1/object/public/{$bucket}/";

        if (! str_starts_with($url, $prefix)) {
            return;
        }

        $path = ltrim(substr($url, strlen($prefix)), '/');

        if ($path === '' || str_contains($path, '..')) {
            return;
        }

        $key = $this->supabaseKey();
        $endpoint = "{$baseUrl}/storage/v1/object/{$bucket}/{$path}";

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$key,
            'apikey' => $key,
        ])->delete($endpoint);

        if (! $response->successful() && $response->status() !== 404) {
            Log::warning('Supabase Storage menolak penghapusan foto lama.', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'response' => Str::limit($response->body(), 500),
            ]);
        }
    }

    private function hapusLokal(string $path): void
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));

        if (! str_starts_with($normalized, 'uploads/') || str_contains($normalized, '..')) {
            return;
        }

        $absolute = public_path($normalized);

        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}
