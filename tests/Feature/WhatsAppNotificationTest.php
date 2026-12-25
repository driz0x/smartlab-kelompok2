<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function aturWhatsApp(bool $aktif = true, string $driver = 'fonnte', string $token = 'token-rahasia-uji'): void
    {
        config([
            'services.whatsapp.enabled' => $aktif,
            'services.whatsapp.driver' => $driver,
            'services.whatsapp.timeout' => 1,
            'services.whatsapp.fonnte.url' => 'https://api.fonnte.com/send',
            'services.whatsapp.fonnte.token' => $token,
        ]);
    }

    private function mahasiswa(array $override = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Dimas Rizki',
            'role' => 'mahasiswa',
            'no_whatsapp' => '081234567890',
        ], $override));
    }

    private function laboran(array $override = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Admin Laboran',
            'role' => 'laboran',
            'no_whatsapp' => '081298765432',
        ], $override));
    }

    private function pc(): Pc
    {
        return Pc::create([
            'kode_pc' => 'PC-WA-01',
            'nama_perangkat' => 'Workstation WhatsApp 01',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i5, RAM 8GB, SSD 256GB',
            'lokasi' => 'Lab Komputer 1',
            'nomor_meja' => '01',
            'status' => 'tersedia',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadPeminjaman(Pc $pc, array $override = []): array
    {
        return array_merge([
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Pemrograman Web Lanjut',
            'sop_setuju' => '1',
        ], $override);
    }

    public function test_normalisasi_nomor_whatsapp_indonesia(): void
    {
        $this->assertSame('6281234567890', WhatsAppService::normalisasiNomor('081234567890'));
        $this->assertSame('6281234567890', WhatsAppService::normalisasiNomor('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsAppService::normalisasiNomor('+62 812 3456 7890'));
        $this->assertSame('6281234567890', WhatsAppService::normalisasiNomor('6281234567890'));
        $this->assertSame('6281234567890', WhatsAppService::normalisasiNomor('81234567890'));

        $this->assertNull(WhatsAppService::normalisasiNomor(null));
        $this->assertNull(WhatsAppService::normalisasiNomor(''));
        $this->assertNull(WhatsAppService::normalisasiNomor('12345'));
        $this->assertNull(WhatsAppService::normalisasiNomor('0212345678'));
        $this->assertNull(WhatsAppService::normalisasiNomor('0812abc'));
    }

    public function test_mode_log_dan_nonaktif_tidak_mengirim_request_http(): void
    {
        Http::fake();
        Log::spy();

        $this->aturWhatsApp(true, 'log');

        $this->assertTrue(WhatsAppService::kirim('081234567890', 'Pesan uji mode log.'));
        Http::assertNothingSent();

        Log::shouldHaveReceived('info')->atLeast()->once()->withArgs(
            fn (string $message, array $context): bool => str_contains((string) ($context['tujuan'] ?? ''), '*')
                && ! str_contains((string) ($context['tujuan'] ?? ''), '6281234567890')
        );

        $this->aturWhatsApp(false, 'fonnte');

        $this->assertFalse(WhatsAppService::kirim('081234567890', 'Pesan uji nonaktif.'));
        Http::assertNothingSent();
    }

    public function test_mode_fonnte_mengirim_header_tanpa_bearer_dan_tautan_penuh_config_app_url(): void
    {
        config(['app.url' => 'https://smartlab.example.id']);
        $this->aturWhatsApp(true, 'fonnte');
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $pesan = 'Buka persetujuan: '.WhatsAppService::tautan('/admin/peminjamans');

        $this->assertTrue(WhatsAppService::kirim('0812-3456-7890', $pesan));

        Http::assertSentCount(1);

        Http::assertSent(function (ClientRequest $request): bool {
            $header = $request->header('Authorization');
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->url() === 'https://api.fonnte.com/send'
                && $header === ['token-rahasia-uji']
                && ! str_starts_with((string) ($header[0] ?? ''), 'Bearer ')
                && ($data['target'] ?? null) === '6281234567890'
                && ($data['countryCode'] ?? null) === '62'
                && str_contains((string) ($data['message'] ?? ''), 'https://smartlab.example.id/admin/peminjamans')
                && ! str_contains((string) ($data['message'] ?? ''), '127.0.0.1')
                && ! str_contains((string) ($data['message'] ?? ''), 'localhost');
        });
    }

    public function test_pengajuan_peminjaman_mengirim_whatsapp_ke_laboran_yang_mengisi_nomor(): void
    {
        config(['app.url' => 'https://smartlab.example.id']);
        $this->aturWhatsApp(true, 'fonnte');
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.peminjaman.store'), $this->payloadPeminjaman($pc))
            ->assertRedirect(route('mahasiswa.peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();

        Http::assertSentCount(1);
        Http::assertSent(function (ClientRequest $request) use ($peminjaman): bool {
            $data = $request->data();
            $message = (string) ($data['message'] ?? '');

            return ($data['target'] ?? null) === '6281298765432'
                && str_contains($message, $peminjaman->kode_booking)
                && str_contains($message, 'Dimas Rizki')
                && str_contains($message, 'Workstation WhatsApp 01')
                && str_contains($message, 'https://smartlab.example.id/admin/peminjamans');
        });
    }

    public function test_error_500_dan_timeout_fonnte_tidak_menggagalkan_transaksi_pengajuan_dan_persetujuan(): void
    {
        $this->aturWhatsApp(true, 'fonnte');

        $laboran = $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        Http::fake([
            'https://api.fonnte.com/send' => Http::response('Internal Server Error', 500),
        ]);

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.peminjaman.store'), $this->payloadPeminjaman($pc))
            ->assertRedirect(route('mahasiswa.peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame('menunggu', $peminjaman->status);

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out.');
        });

        $this->actingAs($laboran)
            ->post(route('admin.peminjamans.approve', $peminjaman))
            ->assertRedirect();

        $peminjaman->refresh();

        $this->assertSame('disetujui', $peminjaman->status);
        $this->assertSame($laboran->id, $peminjaman->reviewed_by);
        $this->assertNotNull($peminjaman->reviewed_at);
    }

    public function test_status_peminjaman_dan_laporan_mengirim_whatsapp_ke_pihak_terkait(): void
    {
        config(['app.url' => 'https://smartlab.example.id']);
        $this->aturWhatsApp(true, 'fonnte');
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $laboran = $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-WA-001',
            'user_id' => $mahasiswa->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        $this->actingAs($laboran)
            ->post(route('admin.peminjamans.reject', $peminjaman), [
                'alasan_penolakan' => 'Jadwal bentrok dengan kegiatan laboratorium.',
            ])
            ->assertRedirect();

        Http::assertSent(function (ClientRequest $request): bool {
            $data = $request->data();
            $message = (string) ($data['message'] ?? '');

            return ($data['target'] ?? null) === '6281234567890'
                && str_contains($message, 'Ditolak')
                && str_contains($message, 'BKG-WA-001')
                && str_contains($message, 'Jadwal bentrok dengan kegiatan laboratorium.')
                && str_contains($message, 'https://smartlab.example.id/peminjaman');
        });
    }

    public function test_laporan_kerusakan_mengirim_whatsapp_ke_laboran_dan_pelapor(): void
    {
        config(['app.url' => 'https://smartlab.example.id']);
        $this->aturWhatsApp(true, 'fonnte');
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $laboran = $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc();

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Hardware',
                'prioritas' => 'tinggi',
                'deskripsi' => 'Layar monitor berkedip saat praktikum berlangsung.',
            ])
            ->assertRedirect(route('mahasiswa.laporan.index'));

        Http::assertSent(function (ClientRequest $request): bool {
            $data = $request->data();
            $message = (string) ($data['message'] ?? '');

            return ($data['target'] ?? null) === '6281298765432'
                && str_contains($message, 'Laporan kerusakan baru')
                && str_contains($message, 'https://smartlab.example.id/admin/laporans');
        });

        $laporan = Laporan::firstOrFail();

        $this->actingAs($laboran)
            ->post(route('admin.laporans.process', $laporan), [
                'catatan_laboran' => 'Sedang dicek teknisi.',
            ])
            ->assertRedirect();

        Http::assertSent(function (ClientRequest $request): bool {
            $data = $request->data();
            $message = (string) ($data['message'] ?? '');

            return ($data['target'] ?? null) === '6281234567890'
                && str_contains($message, 'Diproses')
                && str_contains($message, 'Sedang dicek teknisi.')
                && str_contains($message, 'https://smartlab.example.id/laporan');
        });

        $this->actingAs($laboran)
            ->post(route('admin.laporans.complete', $laporan), [
                'catatan_laboran' => 'Monitor telah diganti dengan unit baru.',
            ])
            ->assertRedirect();

        Http::assertSent(function (ClientRequest $request): bool {
            $data = $request->data();
            $message = (string) ($data['message'] ?? '');

            return ($data['target'] ?? null) === '6281234567890'
                && str_contains($message, 'Selesai')
                && str_contains($message, 'Monitor telah diganti dengan unit baru.');
        });
    }

    public function test_profil_mahasiswa_menyimpan_dan_memvalidasi_nomor_whatsapp(): void
    {
        $mahasiswa = $this->mahasiswa(['no_whatsapp' => null]);

        $this->actingAs($mahasiswa)
            ->patch(route('mahasiswa.profile.update'), ['no_whatsapp' => '0812-3456-7890'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('0812-3456-7890', $mahasiswa->fresh()->no_whatsapp);

        $this->actingAs($mahasiswa)
            ->from(route('mahasiswa.profile'))
            ->patch(route('mahasiswa.profile.update'), ['no_whatsapp' => '12345'])
            ->assertSessionHasErrors([
                'no_whatsapp' => 'Nomor WhatsApp tidak valid. Gunakan format nomor Indonesia, contoh 081234567890.',
            ]);
    }
}
