<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Smoke test seluruh halaman modul Admin/Laboran.
 *
 * Fokusnya memastikan setiap view tetap bisa dirender (tidak ada error Blade /
 * Alpine) setelah perbaikan tata letak responsif, termasuk saat data pengguna
 * mengandung karakter kutip tunggal yang sensitif terhadap atribut Alpine.
 */
class AdminModuleRenderTest extends TestCase
{
    use RefreshDatabase;

    private function laboran(): User
    {
        return User::factory()->create([
            'name' => 'Admin Laboran',
            'nim_nip' => '123456789012',
            'role' => 'laboran',
        ]);
    }

    public function test_seluruh_halaman_admin_dapat_dirender(): void
    {
        $laboran = $this->laboran();

        $mahasiswa = User::factory()->create([
            'name' => "O'Brien Pratama",
            'nim_nip' => '240160121099',
            'role' => 'mahasiswa',
        ]);

        $pc = Pc::create([
            'kode_pc' => 'PC-LAB1-99',
            'nama_perangkat' => 'Workstation Pengujian Layout',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i5, RAM 8GB, SSD 256GB',
            'lokasi' => 'Lab Komputer 1',
            'nomor_meja' => '99',
            'status' => 'tersedia',
        ]);

        Peminjaman::create([
            'kode_booking' => 'BKG-20260101-999',
            'user_id' => $mahasiswa->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'dosen_pembimbing' => "Dr. O'Connor",
            'keperluan' => 'Praktikum pemrograman web dengan judul yang cukup panjang untuk menguji pembungkusan teks.',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        Laporan::create([
            'user_id' => $mahasiswa->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'tinggi',
            'deskripsi' => 'Monitor tidak menampilkan gambar setelah kabel daya dipindahkan ke stopkontak lain.',
            'status' => 'menunggu',
        ]);

        AppNotification::create([
            'user_id' => $laboran->id,
            'judul' => 'Pengajuan peminjaman baru',
            'pesan' => 'Ada pengajuan peminjaman baru yang menunggu persetujuan laboran.',
            'tipe' => 'peminjaman',
        ]);

        foreach ([
            'admin.dashboard',
            'admin.pcs.index',
            'admin.peminjamans.index',
            'admin.laporans.index',
            'admin.users.index',
            'admin.notifications.index',
            'admin.profile',
        ] as $route) {
            $this->actingAs($laboran)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_nama_pengguna_dengan_kutip_tunggal_tidak_merusak_atribut_alpine(): void
    {
        $laboran = $this->laboran();

        User::factory()->create([
            'name' => "O'Brien Pratama",
            'nim_nip' => '240160121098',
            'role' => 'mahasiswa',
        ]);

        $response = $this->actingAs($laboran)->get(route('admin.users.index'));

        $response->assertOk();

        // Kutip tunggal harus ter-escape oleh @js() agar atribut Alpine tetap valid.
        $response->assertSee('O\u0027Brien', false);
        $response->assertDontSee("O'Brien Pratama\")", false);
    }

    /**
     * Berkas PNG 1×1 valid tanpa membutuhkan ekstensi GD.
     */
    private function fotoBuktiDummy(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'smartlab-bukti-');

        file_put_contents(
            $path,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
        );

        return new UploadedFile($path, 'bukti-kerusakan.png', 'image/png', null, true);
    }

    private function mahasiswa(string $nama = 'Mahasiswa Pelapor'): User
    {
        return User::factory()->create([
            'name' => $nama,
            'nim_nip' => '240160121097',
            'role' => 'mahasiswa',
        ]);
    }

    private function pc(string $kode = 'PC-LAB1-97'): Pc
    {
        return Pc::create([
            'kode_pc' => $kode,
            'nama_perangkat' => 'Workstation Pengujian Foto',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i5, RAM 8GB, SSD 256GB',
            'lokasi' => 'Lab Komputer 1',
            'nomor_meja' => '97',
            'status' => 'tersedia',
        ]);
    }

    public function test_mahasiswa_mengunggah_foto_bukti_dan_path_tersimpan_di_database(): void
    {
        $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        File::ensureDirectoryExists(public_path('uploads/laporan'));

        $response = $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Hardware',
                'prioritas' => 'tinggi',
                'deskripsi' => 'Layar monitor berkedip saat praktikum berlangsung.',
                'foto_bukti' => $this->fotoBuktiDummy(),
            ], [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertCreated();

        $laporan = Laporan::firstOrFail();

        $this->assertSame('menunggu', $laporan->status);
        $this->assertNotNull($laporan->foto_bukti);
        $this->assertStringStartsWith('uploads/laporan/', $laporan->foto_bukti);
        $this->assertFileExists(public_path($laporan->foto_bukti));
        $this->assertSame(asset($laporan->foto_bukti), $laporan->foto_bukti_url);

        File::delete(public_path($laporan->foto_bukti));
    }

    public function test_halaman_pemeliharaan_menampilkan_pratinjau_foto_bukti(): void
    {
        $laboran = $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        $laporan = Laporan::create([
            'user_id' => $mahasiswa->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'tinggi',
            'deskripsi' => 'Keyboard beberapa tombol tidak merespons saat ditekan.',
            'foto_bukti' => 'uploads/laporan/bukti-kerusakan.png',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($laboran)->get(route('admin.laporans.index'));

        $response->assertOk()
            ->assertSee('data-foto-bukti', false)
            ->assertSee('Foto Bukti')
            ->assertSee(asset($laporan->foto_bukti), false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false)
            ->assertSee('object-cover', false)
            ->assertSee('Foto tidak dapat dimuat');
    }

    public function test_halaman_pemeliharaan_tidak_menampilkan_pratinjau_foto_untuk_laporan_tanpa_foto(): void
    {
        $laboran = $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        Laporan::create([
            'user_id' => $mahasiswa->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Software',
            'prioritas' => 'sedang',
            'deskripsi' => 'Aplikasi laboratorium gagal dibuka setelah login.',
            'status' => 'menunggu',
        ]);

        $response = $this->actingAs($laboran)->get(route('admin.laporans.index'));

        $response->assertOk()
            ->assertDontSee('data-foto-bukti', false)
            ->assertDontSee('uploads/laporan/', false);
    }
}
