<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Pc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediaUploadSupabaseTest extends TestCase
{
    use RefreshDatabase;

    private const SUPABASE_URL = 'https://proyek-smartlab.supabase.co';

    private const SERVICE_ROLE_KEY = 'service-role-rahasia';

    private function aktifkanSupabase(): void
    {
        config([
            'services.supabase.url' => self::SUPABASE_URL,
            'services.supabase.service_role_key' => self::SERVICE_ROLE_KEY,
            'services.supabase.bucket' => 'smartlab',
        ]);
    }

    private function nonaktifkanSupabase(): void
    {
        config([
            'services.supabase.url' => null,
            'services.supabase.service_role_key' => null,
            'services.supabase.bucket' => 'smartlab',
        ]);
    }

    private function laboran(): User
    {
        return User::factory()->create([
            'name' => 'Admin Laboran',
            'nim_nip' => '123456789012',
            'role' => 'laboran',
        ]);
    }

    private function mahasiswa(): User
    {
        return User::factory()->create([
            'name' => 'Mahasiswa Pelapor',
            'nim_nip' => '240160121097',
            'role' => 'mahasiswa',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadPc(string $kode = 'PC-LAB1-77'): array
    {
        return [
            'kode_pc' => $kode,
            'nama_perangkat' => 'Workstation Unggah Foto',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i5, RAM 8GB, SSD 256GB',
            'lokasi' => 'Lab Komputer 1',
            'nomor_meja' => '77',
            'status' => 'tersedia',
        ];
    }

    private function pc(string $kode = 'PC-LAB1-78', ?string $gambar = null): Pc
    {
        return Pc::create([
            'kode_pc' => $kode,
            'nama_perangkat' => 'Workstation Unggah Foto',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i5, RAM 8GB, SSD 256GB',
            'gambar' => $gambar,
            'lokasi' => 'Lab Komputer 1',
            'nomor_meja' => '78',
            'status' => 'tersedia',
        ]);
    }

    /**
     * Berkas PNG 1×1 valid tanpa membutuhkan ekstensi GD.
     */
    private function fotoPng(string $nama = 'foto-aset.png'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'smartlab-foto-');

        file_put_contents(
            $path,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
        );

        return new UploadedFile($path, $nama, 'image/png', null, true);
    }

    private function fakeSupabaseSukses(): void
    {
        Http::fake([
            self::SUPABASE_URL.'/storage/v1/object/smartlab/*' => Http::response(['Key' => 'smartlab/ok'], 200),
        ]);
    }

    private function assertRequestSupabaseSesuai(ClientRequest $request, string $folder): void
    {
        $this->assertMatchesRegularExpression(
            '#^'.preg_quote(self::SUPABASE_URL, '#').'/storage/v1/object/smartlab/'.$folder.'/[^/]+$#',
            $request->url(),
        );
        $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::SERVICE_ROLE_KEY));
        $this->assertTrue($request->hasHeader('apikey', self::SERVICE_ROLE_KEY));
        $this->assertTrue($request->hasHeader('x-upsert', 'true'));
        $this->assertTrue($request->hasHeader('Content-Type', 'image/png'));
        $this->assertNotSame('', $request->body());
    }

    public function test_store_aset_mengunggah_foto_ke_supabase_dan_menyimpan_url_publik(): void
    {
        $this->aktifkanSupabase();
        $this->fakeSupabaseSukses();

        $response = $this->actingAs($this->laboran())
            ->post(route('admin.pcs.store'), [
                ...$this->payloadPc(),
                'gambar' => $this->fotoPng(),
            ]);

        $response->assertRedirect(route('admin.pcs.index'));
        $response->assertSessionHasNoErrors();

        $pc = Pc::firstOrFail();

        $this->assertStringStartsWith(
            self::SUPABASE_URL.'/storage/v1/object/public/smartlab/assets/',
            (string) $pc->gambar,
        );
        $this->assertLessThanOrEqual(255, strlen((string) $pc->gambar));
        $this->assertSame($pc->gambar, $pc->gambar_url);

        Http::assertSent(function (ClientRequest $request): bool {
            if ($request->method() !== 'POST') {
                return false;
            }

            $this->assertRequestSupabaseSesuai($request, 'assets');

            return true;
        });
    }

    public function test_update_aset_mengunggah_foto_baru_ke_supabase_dan_menghapus_foto_lama(): void
    {
        $this->aktifkanSupabase();
        $this->fakeSupabaseSukses();

        $fotoLama = self::SUPABASE_URL.'/storage/v1/object/public/smartlab/assets/foto-lama.png';
        $pc = $this->pc('PC-LAB1-79', $fotoLama);

        $response = $this->actingAs($this->laboran())
            ->put(route('admin.pcs.update', $pc), [
                ...$this->payloadPc('PC-LAB1-79'),
                'gambar' => $this->fotoPng(),
            ]);

        $response->assertRedirect(route('admin.pcs.index'));
        $response->assertSessionHasNoErrors();

        $pc->refresh();

        $this->assertStringStartsWith(
            self::SUPABASE_URL.'/storage/v1/object/public/smartlab/assets/',
            (string) $pc->gambar,
        );
        $this->assertNotSame($fotoLama, $pc->gambar);
        $this->assertSame($pc->gambar, $pc->gambar_url);

        Http::assertSent(function (ClientRequest $request): bool {
            if ($request->method() !== 'POST') {
                return false;
            }

            $this->assertRequestSupabaseSesuai($request, 'assets');

            return true;
        });
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
            && $request->url() === self::SUPABASE_URL.'/storage/v1/object/smartlab/assets/foto-lama.png');
    }

    public function test_upload_aset_gagal_di_supabase_mengembalikan_error_validasi_bukan_500(): void
    {
        $this->aktifkanSupabase();
        Http::fake([
            self::SUPABASE_URL.'/storage/v1/object/smartlab/*' => Http::response(['message' => 'storage error'], 500),
        ]);

        $response = $this->actingAs($this->laboran())
            ->from(route('admin.pcs.index'))
            ->post(route('admin.pcs.store'), [
                ...$this->payloadPc(),
                'gambar' => $this->fotoPng(),
            ]);

        $response->assertRedirect(route('admin.pcs.index'));
        $response->assertSessionHasErrors('gambar');
        $this->assertSame(
            'Foto aset gagal diunggah ke penyimpanan. Silakan coba lagi.',
            session('errors')->first('gambar'),
        );

        $this->assertSame(0, Pc::count());
    }

    public function test_store_laporan_dengan_foto_ke_supabase_menyimpan_url_publik(): void
    {
        $this->aktifkanSupabase();
        $this->fakeSupabaseSukses();

        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        $response = $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Hardware',
                'prioritas' => 'tinggi',
                'deskripsi' => 'Layar monitor berkedip saat praktikum berlangsung.',
                'foto_bukti' => $this->fotoPng('bukti-kerusakan.png'),
            ]);

        $response->assertRedirect(route('mahasiswa.laporan.index'));
        $response->assertSessionHasNoErrors();

        $laporan = Laporan::firstOrFail();

        $this->assertStringStartsWith(
            self::SUPABASE_URL.'/storage/v1/object/public/smartlab/laporan/',
            (string) $laporan->foto_bukti,
        );
        $this->assertLessThanOrEqual(255, strlen((string) $laporan->foto_bukti));
        $this->assertSame($laporan->foto_bukti, $laporan->foto_bukti_url);

        Http::assertSent(function (ClientRequest $request): bool {
            if ($request->method() !== 'POST') {
                return false;
            }

            $this->assertRequestSupabaseSesuai($request, 'laporan');

            return true;
        });
    }

    public function test_upload_laporan_gagal_di_supabase_mengembalikan_422(): void
    {
        $this->aktifkanSupabase();
        Http::fake([
            self::SUPABASE_URL.'/storage/v1/object/smartlab/*' => Http::response(['message' => 'forbidden'], 403),
        ]);

        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        $response = $this->actingAs($mahasiswa)
            ->postJson(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Hardware',
                'prioritas' => 'sedang',
                'deskripsi' => 'Keyboard beberapa tombol tidak merespons saat digunakan.',
                'foto_bukti' => $this->fotoPng('bukti-gagal.png'),
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('foto_bukti')
            ->assertJsonPath(
                'errors.foto_bukti.0',
                'Foto bukti gagal diunggah ke penyimpanan. Silakan coba lagi.',
            );

        $this->assertSame(0, Laporan::count());
        $this->assertSame('tersedia', $pc->fresh()->status);
    }

    public function test_upload_lokal_tanpa_konfigurasi_supabase_menggunakan_public_uploads(): void
    {
        $this->nonaktifkanSupabase();

        $response = $this->actingAs($this->laboran())
            ->post(route('admin.pcs.store'), [
                ...$this->payloadPc('PC-LAB1-81'),
                'gambar' => $this->fotoPng(),
            ]);

        $response->assertRedirect(route('admin.pcs.index'));
        $response->assertSessionHasNoErrors();

        $pc = Pc::firstOrFail();

        $this->assertStringStartsWith('uploads/assets/', (string) $pc->gambar);
        $this->assertFileExists(public_path($pc->gambar));
        $this->assertSame(asset($pc->gambar), $pc->gambar_url);

        File::delete(public_path($pc->gambar));
    }

    public function test_model_menampilkan_url_supabase_langsung_dan_path_relatif_dengan_asset(): void
    {
        $this->nonaktifkanSupabase();

        $urlSupabase = self::SUPABASE_URL.'/storage/v1/object/public/smartlab/assets/foto.png';
        $pc = $this->pc('PC-LAB1-82', $urlSupabase);
        $this->assertSame($urlSupabase, $pc->gambar_url);

        $pathRelatif = 'uploads/assets/foto-relatif-'.uniqid().'.png';
        File::ensureDirectoryExists(public_path('uploads/assets'));
        File::put(public_path($pathRelatif), 'dummy');

        try {
            $pcRelatif = $this->pc('PC-LAB1-83', $pathRelatif);
            $this->assertSame(asset($pathRelatif), $pcRelatif->gambar_url);
        } finally {
            File::delete(public_path($pathRelatif));
        }

        $user = $this->mahasiswa();

        $laporanSupabase = Laporan::create([
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'sedang',
            'deskripsi' => 'Kerusakan layar yang perlu ditindaklanjuti laboran.',
            'foto_bukti' => $urlSupabase,
            'status' => 'menunggu',
        ]);
        $this->assertSame($urlSupabase, $laporanSupabase->foto_bukti_url);

        $laporanRelatif = Laporan::create([
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'sedang',
            'deskripsi' => 'Kerusakan layar yang perlu ditindaklanjuti laboran.',
            'foto_bukti' => 'uploads/laporan/bukti-relatif.png',
            'status' => 'menunggu',
        ]);
        $this->assertSame(asset('uploads/laporan/bukti-relatif.png'), $laporanRelatif->foto_bukti_url);
    }
}
