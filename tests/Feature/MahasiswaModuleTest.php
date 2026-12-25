<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MahasiswaModuleTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(): User
    {
        return User::factory()->create([
            'name' => 'Dimas Rizki',
            'nim_nip' => '240160121023',
            'role' => 'mahasiswa',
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

    /**
     * @param  array<string, mixed>  $override
     */
    private function pc(array $override = []): Pc
    {
        return Pc::create(array_merge([
            'kode_pc' => 'PC-LAB1-01',
            'nama_perangkat' => 'Workstation RPL 01',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i7, RAM 16GB, SSD 512GB',
            'lokasi' => 'Lab Komputer 1',
            'nomor_meja' => '01',
            'status' => 'tersedia',
        ], $override));
    }

    private function laporan(Pc $pc, User $user, string $status = 'menunggu'): Laporan
    {
        return Laporan::create([
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'sedang',
            'deskripsi' => 'Kerusakan layar yang perlu ditindaklanjuti laboran.',
            'status' => $status,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadLaporan(Pc $pc, array $override = []): array
    {
        return array_merge([
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'sedang',
            'deskripsi' => 'Layar sering mati sendiri saat praktikum berlangsung.',
        ], $override);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Pc $pc, array $override = []): array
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

    public function test_halaman_mahasiswa_dapat_diakses(): void
    {
        $user = $this->mahasiswa();
        $pc = $this->pc();

        $this->actingAs($user);

        $this->get(route('home'))->assertOk();
        $this->get(route('mahasiswa.katalog.index'))->assertOk();
        $this->get(route('mahasiswa.katalog.show', $pc))->assertOk();
        $this->get(route('mahasiswa.peminjaman.index'))->assertOk();
        $this->get(route('mahasiswa.peminjaman.create'))->assertOk();
        $this->get(route('mahasiswa.scan.index'))->assertOk();
        $this->get(route('mahasiswa.laporan.index'))->assertOk();
        $this->get(route('mahasiswa.notifications.index'))->assertOk();
        $this->get(route('mahasiswa.profile'))->assertOk();
    }

    public function test_logout_hanya_ada_di_halaman_profil_dan_memakai_modal_konfirmasi(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="logout-desktop"', false)
            ->assertDontSee('id="logout-mobile"', false)
            ->assertDontSee('aria-label="Keluar dari sistem"', false)
            ->assertDontSee('Keluar dari Sistem', false);

        $this->get(route('mahasiswa.profile'))
            ->assertOk()
            ->assertSee('Keluar dari Sistem')
            ->assertSee('id="logout-profil"', false)
            ->assertSee('open-confirm', false)
            ->assertSee('formId: \'logout-profil\'', false)
            ->assertSee('x-cloak', false)
            ->assertSee('style="display: none;"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('id="logout-desktop"', false)
            ->assertDontSee('id="logout-mobile"', false)
            ->assertDontSee('aria-label="Keluar dari sistem"', false)
            ->assertDontSee('window.confirm', false)
            ->assertDontSee('alert(', false);
    }

    public function test_halaman_home_tidak_membocorkan_kode_alpine_di_luar_atribut(): void
    {
        $user = $this->mahasiswa();

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk()
            ->assertSee('x-data="smartlabMahasiswaLayout()"', false)
            ->assertSee('x-show="notifUnread > 0"', false);

        $html = (string) $response->getContent();
        $tanpaScript = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? '';
        $tanpaGaya = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $tanpaScript) ?? '';
        $teksTerlihat = html_entity_decode(strip_tags($tanpaGaya), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringNotContainsString('openConfirm(detail)', $teksTerlihat);
        $this->assertStringNotContainsString('openConfirm($event.detail)', $teksTerlihat);
        $this->assertStringNotContainsString('this.notifUnread', $teksTerlihat);
        $this->assertStringNotContainsString('csrf-token', $teksTerlihat);
        $this->assertMatchesRegularExpression('/<div\s+x-data="smartlabMahasiswaLayout\(\)"/', $html);
    }

    public function test_laboran_tidak_dapat_mengakses_modul_mahasiswa(): void
    {
        $this->actingAs($this->laboran())
            ->get(route('home'))
            ->assertForbidden();
    }

    public function test_pengajuan_peminjaman_memerlukan_persetujuan_sop(): void
    {
        $pc = $this->pc();

        $this->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.peminjaman.store'), $this->payload($pc, ['sop_setuju' => null]))
            ->assertSessionHasErrors('sop_setuju');

        $this->assertDatabaseCount('peminjamans', 0);
    }

    public function test_pengajuan_peminjaman_tersimpan_menunggu_dengan_kode_booking(): void
    {
        $laboran = $this->laboran();
        $pc = $this->pc();

        $this->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.peminjaman.store'), $this->payload($pc))
            ->assertRedirect(route('mahasiswa.peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();

        $this->assertSame('menunggu', $peminjaman->status);
        $this->assertNotNull($peminjaman->sop_disetujui_at);
        $this->assertStringStartsWith('BKG-', $peminjaman->kode_booking);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $laboran->id,
            'tipe' => 'peminjaman',
            'tautan' => '/admin/peminjamans',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'ajukan_peminjaman',
            'target_tipe' => Peminjaman::class,
            'target_id' => $peminjaman->id,
        ]);
    }

    public function test_jadwal_bentrok_ditolak(): void
    {
        $user = $this->mahasiswa();
        $pc = $this->pc();

        Peminjaman::create([
            'kode_booking' => 'BKG-EXISTING-001',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Jaringan',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.peminjaman.store'), $this->payload($pc))
            ->assertSessionHasErrors('jam_mulai');

        $this->assertSame(1, Peminjaman::count());
    }

    public function test_pengajuan_menunggu_dapat_dibatalkan(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();
        $pc = $this->pc();

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261214-001',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.peminjaman.cancel', $peminjaman))
            ->assertRedirect();

        $this->assertSame('dibatalkan', $peminjaman->fresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'batalkan_peminjaman',
            'target_id' => $peminjaman->id,
        ]);
    }

    public function test_sesi_aktif_dapat_diselesaikan_dan_aset_kembali_tersedia(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261214-002',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum',
            'status' => 'aktif',
            'sop_disetujui_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.peminjaman.complete', $peminjaman))
            ->assertRedirect();

        $this->assertSame('selesai', $peminjaman->fresh()->status);
        $this->assertSame('tersedia', $pc->fresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'selesaikan_peminjaman',
            'target_id' => $peminjaman->id,
        ]);
    }

    public function test_peminjaman_disetujui_otomatis_aktif_saat_jam_mulai_dan_tombol_selesai_tampil(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-001',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Pemrograman Web',
            'status' => 'disetujui',
            'sop_disetujui_at' => now(),
        ]);

        try {
            Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Jakarta'));

            Peminjaman::sinkronkanStatusWaktu(true);

            $peminjaman->refresh();

            $this->assertSame('aktif', $peminjaman->status);
            $this->assertSame('dipinjam', $pc->fresh()->status);

            $this->assertDatabaseHas('notifications', [
                'user_id' => $user->id,
                'judul' => 'Sesi Peminjaman Dimulai',
                'tautan' => route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false),
            ]);

            $this->assertDatabaseMissing('notifications', [
                'user_id' => $user->id,
                'judul' => 'Sesi Peminjaman Dimulai',
                'tautan' => route('mahasiswa.peminjaman.index', ['status' => 'aktif']),
            ]);

            $this->actingAs($user)
                ->get(route('mahasiswa.peminjaman.index'))
                ->assertOk()
                ->assertSee('Selesaikan Sesi')
                ->assertSee('smartlabSesiTimer', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_sinkronisasi_waktu_dibatasi_30_detik_pada_request_get(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-004',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Basis Data',
            'status' => 'disetujui',
            'sop_disetujui_at' => now(),
        ]);

        try {
            $waktuMulai = Carbon::parse('2026-12-16 09:00:00', 'Asia/Jakarta');
            Carbon::setTestNow($waktuMulai);

            $this->actingAs($user)
                ->withSession([
                    Peminjaman::SESSION_SINKRONISASI_WAKTU => $waktuMulai->getTimestamp(),
                ])
                ->get(route('home'))
                ->assertOk()
                ->assertSessionHas(
                    Peminjaman::SESSION_SINKRONISASI_WAKTU,
                    $waktuMulai->getTimestamp()
                );

            // Masih dalam interval 30 detik: pengecekan DB dilewati.
            $this->assertSame('disetujui', $peminjaman->fresh()->status);

            Carbon::setTestNow(
                $waktuMulai->copy()->addSeconds(Peminjaman::INTERVAL_SINKRONISASI_WAKTU_DETIK)
            );

            $this->actingAs($user)
                ->withSession([
                    Peminjaman::SESSION_SINKRONISASI_WAKTU => $waktuMulai->getTimestamp(),
                ])
                ->get(route('home'))
                ->assertOk();

            $this->assertSame('aktif', $peminjaman->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pengingat_hampir_habis_dan_waktu_habis_tidak_duplikat(): void
    {
        $user = $this->mahasiswa();
        $laboran = $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-002',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '09:05',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Jaringan',
            'status' => 'aktif',
            'sop_disetujui_at' => now(),
        ]);

        try {
            Carbon::setTestNow(Carbon::parse('2026-12-16 09:04:30', 'Asia/Jakarta'));

            Peminjaman::sinkronkanStatusWaktu(true);
            Peminjaman::sinkronkanStatusWaktu(true);

            $this->assertSame(
                1,
                AppNotification::where('user_id', $user->id)
                    ->where('judul', 'Waktu Peminjaman Hampir Habis')
                    ->count()
            );

            $peminjaman->refresh();
            $this->assertNotNull($peminjaman->pengingat_hampir_habis_at);
            $this->assertNull($peminjaman->pengingat_habis_at);

            Carbon::setTestNow(Carbon::parse('2026-12-16 09:06:00', 'Asia/Jakarta'));

            Peminjaman::sinkronkanStatusWaktu(true);
            Peminjaman::sinkronkanStatusWaktu(true);

            $this->assertSame(
                1,
                AppNotification::where('user_id', $user->id)
                    ->where('judul', 'Waktu Peminjaman Telah Berakhir')
                    ->count()
            );

            $this->assertSame(
                1,
                AppNotification::where('user_id', $laboran->id)
                    ->where('judul', 'Sesi Peminjaman Melewati Batas Waktu')
                    ->count()
            );

            $peminjaman->refresh();
            $this->assertNotNull($peminjaman->pengingat_habis_at);

            $response = $this->actingAs($user)
                ->getJson(route('mahasiswa.peminjaman.checkStatus'))
                ->assertOk()
                ->assertJsonPath('aktif.0.kondisi', 'terlambat')
                ->assertJsonPath('pengingat_terbaru.judul', 'Waktu Peminjaman Telah Berakhir');

            $this->assertGreaterThanOrEqual(1, $response->json('unread_count'));
            $this->assertLessThan(0, $response->json('aktif.0.sisa_detik'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_penyelesaian_sesi_melewati_jam_selesai_tetap_berhasil_dan_aset_tersedia(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-003',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Basis Data',
            'status' => 'aktif',
            'sop_disetujui_at' => now(),
        ]);

        try {
            Carbon::setTestNow(Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta'));

            $this->assertTrue($peminjaman->bisaDiselesaikan());

            $this->actingAs($user)
                ->post(route('mahasiswa.peminjaman.complete', $peminjaman))
                ->assertRedirect();

            $this->assertSame('selesai', $peminjaman->fresh()->status);
            $this->assertSame('tersedia', $pc->fresh()->status);

            $this->assertDatabaseHas('activity_logs', [
                'aksi' => 'selesaikan_peminjaman',
                'target_id' => $peminjaman->id,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_mahasiswa_tidak_dapat_membatalkan_peminjaman_milik_orang_lain(): void
    {
        $pemilik = $this->mahasiswa();
        $lain = User::factory()->create(['role' => 'mahasiswa']);
        $pc = $this->pc();

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261214-003',
            'user_id' => $pemilik->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        $this->actingAs($lain)
            ->post(route('mahasiswa.peminjaman.cancel', $peminjaman))
            ->assertForbidden();
    }

    public function test_laporan_kerusakan_tersimpan_dan_aset_masuk_pemeliharaan(): void
    {
        $laboran = $this->laboran();
        $pc = $this->pc();

        $this->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Hardware',
                'prioritas' => 'tinggi',
                'deskripsi' => 'Layar sering mati sendiri saat praktikum berlangsung.',
            ])
            ->assertRedirect(route('mahasiswa.laporan.index'));

        $laporan = Laporan::firstOrFail();

        $this->assertSame('menunggu', $laporan->status);
        $this->assertSame('maintenance', $pc->fresh()->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $laboran->id,
            'tipe' => 'pemeliharaan',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'kirim_laporan',
            'target_id' => $laporan->id,
        ]);
    }

    public function test_pencarian_scan_mengenali_payload_qr_laboran(): void
    {
        $pc = $this->pc(['kode_pc' => 'LAB-PC-004']);

        $this->actingAs($this->mahasiswa())
            ->getJson(route('mahasiswa.scan.lookup', [
                'kode' => 'SmartLab | LAB-PC-004 | Komputer Lab 04 | Lab Komputer 2',
            ]))
            ->assertOk()
            ->assertJson([
                'ditemukan' => true,
                'pc' => [
                    'kode_pc' => 'LAB-PC-004',
                    'nama_perangkat' => 'Workstation RPL 01',
                ],
            ]);

        $this->assertSame('LAB-PC-004', $pc->kode_pc);
    }

    public function test_notifikasi_dapat_ditandai_dibaca(): void
    {
        $user = $this->mahasiswa();

        $notification = AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Peminjaman Disetujui',
            'pesan' => 'Pengajuan Anda telah disetujui.',
            'tipe' => 'persetujuan',
            'read_at' => null,
        ]);

        $this->actingAs($user)
            ->patch(route('mahasiswa.notifications.read', $notification))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);

        AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Laporan Selesai',
            'pesan' => 'Laporan kerusakan telah ditangani.',
            'tipe' => 'pemeliharaan',
            'read_at' => null,
        ]);

        $this->actingAs($user)
            ->patch(route('mahasiswa.notifications.readAll'))
            ->assertRedirect();

        $this->assertSame(0, AppNotification::where('user_id', $user->id)->whereNull('read_at')->count());
    }

    public function test_tautan_notifikasi_lama_host_lokal_dinormalisasi_dan_skema_berbahaya_ditolak(): void
    {
        $user = $this->mahasiswa();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-003',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Basis Data',
            'status' => 'aktif',
            'sop_disetujui_at' => now(),
        ]);

        $idLama = DB::table('notifications')->insertGetId([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Telah Berakhir',
            'pesan' => "Waktu peminjaman {$peminjaman->kode_booking} telah berakhir.",
            'tipe' => 'pengingat',
            'tautan' => 'http://127.0.0.1:8000/peminjaman?status=aktif',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idLamaLocalhost = DB::table('notifications')->insertGetId([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Hampir Habis',
            'pesan' => "Waktu peminjaman {$peminjaman->kode_booking} hampir habis.",
            'tipe' => 'pengingat',
            'tautan' => 'http://localhost/peminjaman?status=aktif',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $idBerbahaya = DB::table('notifications')->insertGetId([
            'user_id' => $user->id,
            'judul' => 'Notifikasi Berbahaya',
            'pesan' => 'Payload dengan skema berbahaya.',
            'tipe' => 'peminjaman',
            'tautan' => 'javascript:alert(1)',
            'read_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            '/peminjaman?status=aktif',
            AppNotification::findOrFail($idLama)->tautan
        );
        $this->assertSame(
            '/peminjaman?status=aktif',
            AppNotification::findOrFail($idLamaLocalhost)->tautan
        );
        $this->assertNull(AppNotification::findOrFail($idBerbahaya)->tautan);
        $this->assertNull(AppNotification::normalisasiTautan('javascript:alert(1)'));
        $this->assertNull(AppNotification::normalisasiTautan('//evil.example/path'));

        $response = $this->actingAs($user)
            ->getJson(route('mahasiswa.peminjaman.checkStatus'))
            ->assertOk()
            ->assertJsonPath('pengingat.0.tautan', '/peminjaman?status=aktif');

        $this->assertStringNotContainsString('127.0.0.1', (string) json_encode($response->json()));
        $this->assertStringNotContainsString('localhost', (string) json_encode($response->json()));
    }

    public function test_pengingat_usang_peminjaman_selesai_tidak_muncul_di_toast_dan_ditandai_dibaca(): void
    {
        $user = $this->mahasiswa();
        $pc = $this->pc();

        Peminjaman::create([
            'kode_booking' => 'BKG-20261216-003',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Basis Data',
            'status' => 'selesai',
            'sop_disetujui_at' => now(),
            'pengingat_hampir_habis_at' => now()->subMinutes(10),
            'pengingat_habis_at' => now()->subMinutes(5),
        ]);

        $pengingatHampir = AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Hampir Habis',
            'pesan' => 'Waktu peminjaman BKG-20261216-003 hampir habis.',
            'tipe' => 'pengingat',
            'tautan' => '/peminjaman?status=aktif',
        ]);

        $pengingatHabis = AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Telah Berakhir',
            'pesan' => 'Waktu peminjaman BKG-20261216-003 telah berakhir.',
            'tipe' => 'pengingat',
            'tautan' => '/peminjaman?status=aktif',
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('mahasiswa.peminjaman.checkStatus'))
            ->assertOk()
            ->assertJsonPath('aktif', [])
            ->assertJsonPath('pengingat', [])
            ->assertJsonPath('unread_count', 0);

        $this->assertNull($response->json('pengingat_terbaru'));
        $this->assertNotNull($pengingatHampir->fresh()->read_at);
        $this->assertNotNull($pengingatHabis->fresh()->read_at);
    }

    public function test_pengingat_ditandai_dibaca_saat_mahasiswa_menyelesaikan_sesi(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-003',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Basis Data',
            'status' => 'aktif',
            'sop_disetujui_at' => now(),
        ]);

        try {
            Carbon::setTestNow(Carbon::parse('2026-12-16 10:05:00', 'Asia/Jakarta'));

            Peminjaman::sinkronkanStatusWaktu(true);

            $pengingat = AppNotification::where('user_id', $user->id)
                ->where('judul', 'Waktu Peminjaman Telah Berakhir')
                ->firstOrFail();

            $this->assertNull($pengingat->read_at);

            $this->actingAs($user)
                ->getJson(route('mahasiswa.peminjaman.checkStatus'))
                ->assertOk()
                ->assertJsonPath('pengingat_terbaru.judul', 'Waktu Peminjaman Telah Berakhir');

            $this->actingAs($user)
                ->post(route('mahasiswa.peminjaman.complete', $peminjaman))
                ->assertRedirect();

            $this->assertSame('selesai', $peminjaman->fresh()->status);
            $this->assertNotNull($pengingat->fresh()->read_at);

            $response = $this->actingAs($user)
                ->getJson(route('mahasiswa.peminjaman.checkStatus'))
                ->assertOk()
                ->assertJsonPath('aktif', [])
                ->assertJsonPath('pengingat', [])
                ->assertJsonPath('unread_count', 0);

            $this->assertNull($response->json('pengingat_terbaru'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pengingat_ditandai_dibaca_saat_laboran_menyelesaikan_sesi(): void
    {
        $user = $this->mahasiswa();
        $laboran = $this->laboran();
        $pc = $this->pc(['status' => 'dipinjam']);

        $peminjaman = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-005',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => '2026-12-16',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum Basis Data',
            'status' => 'aktif',
            'sop_disetujui_at' => now(),
        ]);

        $pengingat = AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Telah Berakhir',
            'pesan' => 'Waktu peminjaman BKG-20261216-005 telah berakhir.',
            'tipe' => 'pengingat',
            'tautan' => '/peminjaman?status=aktif',
        ]);

        $pengingatLaboran = AppNotification::create([
            'user_id' => $laboran->id,
            'judul' => 'Sesi Peminjaman Melewati Batas Waktu',
            'pesan' => 'Sesi peminjaman BKG-20261216-005 melewati batas waktu.',
            'tipe' => 'peminjaman',
            'tautan' => '/admin/peminjamans',
        ]);

        $this->actingAs($laboran)
            ->post(route('admin.peminjamans.complete', $peminjaman))
            ->assertRedirect();

        $this->assertSame('selesai', $peminjaman->fresh()->status);
        $this->assertNotNull($pengingat->fresh()->read_at);
        $this->assertNotNull($pengingatLaboran->fresh()->read_at);

        $response = $this->actingAs($user)
            ->getJson(route('mahasiswa.peminjaman.checkStatus'))
            ->assertOk()
            ->assertJsonPath('pengingat', []);

        $this->assertNull($response->json('pengingat_terbaru'));
    }

    public function test_pengingat_ditandai_dibaca_saat_pengajuan_dibatalkan_atau_ditolak(): void
    {
        $user = $this->mahasiswa();
        $laboran = $this->laboran();
        $pc = $this->pc();

        $dibatalkan = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-006',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        $pengingatBatal = AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Hampir Habis',
            'pesan' => 'Waktu peminjaman BKG-20261216-006 hampir habis.',
            'tipe' => 'pengingat',
            'tautan' => '/peminjaman?status=aktif',
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.peminjaman.cancel', $dibatalkan))
            ->assertRedirect();

        $this->assertSame('dibatalkan', $dibatalkan->fresh()->status);
        $this->assertNotNull($pengingatBatal->fresh()->read_at);

        $ditolak = Peminjaman::create([
            'kode_booking' => 'BKG-20261216-007',
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Fathoni, M.Kom.',
            'keperluan' => 'Praktikum',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ]);

        $pengingatTolak = AppNotification::create([
            'user_id' => $user->id,
            'judul' => 'Waktu Peminjaman Telah Berakhir',
            'pesan' => 'Waktu peminjaman BKG-20261216-007 telah berakhir.',
            'tipe' => 'pengingat',
            'tautan' => '/peminjaman?status=aktif',
        ]);

        $this->actingAs($laboran)
            ->post(route('admin.peminjamans.reject', $ditolak), [
                'alasan_penolakan' => 'Jadwal bentrok dengan kegiatan laboratorium.',
            ])
            ->assertRedirect();

        $this->assertSame('ditolak', $ditolak->fresh()->status);
        $this->assertNotNull($pengingatTolak->fresh()->read_at);
    }

    public function test_gambar_default_mengikuti_kategori_dan_lokasi_adaptif(): void
    {
        $pc = $this->pc();
        $this->assertStringContainsString('images/assets/pc.svg', $pc->gambar_url);
        $this->assertSame('Lab Komputer 1 • Meja 01', $pc->lokasi_label);

        $laptop = $this->pc([
            'kode_pc' => 'LAP-LAB1-01',
            'nama_perangkat' => 'Laptop Asus VivoBook 14',
            'kategori' => 'Laptop',
            'nomor_meja' => null,
        ]);
        $this->assertStringContainsString('images/assets/laptop.svg', $laptop->gambar_url);
        $this->assertSame('Lab Komputer 1', $laptop->lokasi_label);

        $proyektor = $this->pc([
            'kode_pc' => 'PRJ-RUANG-01',
            'nama_perangkat' => 'Proyektor Epson',
            'kategori' => 'Proyektor',
            'nomor_meja' => null,
        ]);
        $this->assertStringContainsString('images/assets/proyektor.svg', $proyektor->gambar_url);

        // Foto unggahan yang berkasnya tidak ada harus jatuh ke ilustrasi default kategori.
        $laptop->update(['gambar' => 'uploads/assets/foto-tidak-ada.jpg']);
        $this->assertStringContainsString('images/assets/laptop.svg', $laptop->fresh()->gambar_url);
    }

    public function test_halaman_detail_aset_menampilkan_foto_besar_dan_tombol_pengajuan(): void
    {
        $pc = $this->pc();

        $this->actingAs($this->mahasiswa())
            ->get(route('mahasiswa.katalog.show', $pc))
            ->assertOk()
            ->assertSee('Detail Perangkat', false)
            ->assertSee('Aturan SOP Penggunaan Aset Lab')
            ->assertSee('Jadwal Pemakaian Terdekat')
            ->assertSee('Ajukan Peminjaman Perangkat Ini')
            ->assertSee($pc->gambar_url, false);
    }

    public function test_katalog_menampilkan_gambar_aset_semua_kategori(): void
    {
        $this->pc();
        $this->pc([
            'kode_pc' => 'LAP-LAB1-01',
            'nama_perangkat' => 'Laptop Asus VivoBook 14',
            'kategori' => 'Laptop',
            'nomor_meja' => null,
        ]);
        $this->pc([
            'kode_pc' => 'PRN-LAB1-01',
            'nama_perangkat' => 'Printer HP LaserJet',
            'kategori' => 'Printer',
            'nomor_meja' => null,
        ]);

        $this->actingAs($this->mahasiswa())
            ->get(route('mahasiswa.katalog.index'))
            ->assertOk()
            ->assertSee('Katalog Aset Laboratorium')
            ->assertSee('images/assets/pc.svg', false)
            ->assertSee('images/assets/laptop.svg', false)
            ->assertSee('images/assets/printer.svg', false)
            ->assertSee('smartlabBukaPeminjaman', false)
            ->assertSee('x-data="peminjamanForm(JSON.parse(', false)
            ->assertSee('style="display: none;"', false)
            ->assertDontSee('@js(', false);
    }

    public function test_pengajuan_dari_modal_berhasil_untuk_aset_lintas_kategori(): void
    {
        $laptop = $this->pc([
            'kode_pc' => 'LAP-LAB1-01',
            'nama_perangkat' => 'Laptop Asus VivoBook 14',
            'kategori' => 'Laptop',
            'nomor_meja' => null,
        ]);

        $this->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.peminjaman.store'), $this->payload($laptop, [
                'asal_form' => 'modal',
                'keperluan' => 'Peminjaman laptop untuk presentasi kegiatan akademik.',
            ]))
            ->assertRedirect(route('mahasiswa.peminjaman.index'))
            ->assertSessionHasNoErrors();

        $peminjaman = Peminjaman::firstOrFail();

        $this->assertSame($laptop->id, $peminjaman->pc_id);
        $this->assertSame('menunggu', $peminjaman->status);
    }

    public function test_error_validasi_modal_membuka_ulang_dengan_input_lama(): void
    {
        $pc = $this->pc();

        $response = $this->from(route('mahasiswa.katalog.index'))
            ->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.peminjaman.store'), $this->payload($pc, [
                'asal_form' => 'modal',
                'sop_setuju' => null,
                'keperluan' => 'Peminjaman untuk praktikum jaringan.',
            ]));

        $response->assertRedirect(route('mahasiswa.katalog.index'));
        $response->assertSessionHasErrors('sop_setuju');
        $response->assertSessionHas('buka_modal_peminjaman', true);

        $this->assertSame((string) $pc->id, (string) session('_old_input.pc_id'));
        $this->assertSame('Peminjaman untuk praktikum jaringan.', session('_old_input.keperluan'));
        $this->assertSame(0, Peminjaman::count());
    }

    public function test_pengajuan_modal_json_sukses_mengembalikan_ringkasan_201(): void
    {
        $pc = $this->pc();
        $tanggal = now()->addDay();

        $response = $this->actingAs($this->mahasiswa())
            ->postJson(route('mahasiswa.peminjaman.store'), $this->payload($pc, [
                'asal_form' => 'modal',
                'tanggal_pinjam' => $tanggal->toDateString(),
                'jam_mulai' => '09:00',
                'jam_selesai' => '12:00',
            ]));

        $response->assertCreated()
            ->assertJsonPath('data.nama_aset', 'Workstation RPL 01')
            ->assertJsonPath('data.kode_aset', 'PC-LAB1-01')
            ->assertJsonPath('data.status_label', 'Menunggu Persetujuan')
            ->assertJsonPath('data.waktu_label', '09.00–12.00 WIB')
            ->assertJsonPath('data.redirect_url', route('mahasiswa.peminjaman.index'))
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'kode_booking',
                    'nama_aset',
                    'kode_aset',
                    'status_label',
                    'tanggal_label',
                    'waktu_label',
                    'redirect_url',
                ],
            ]);

        $peminjaman = Peminjaman::firstOrFail();

        $response->assertJsonPath('data.id', $peminjaman->id);
        $response->assertJsonPath('data.kode_booking', $peminjaman->kode_booking);

        $tanggalLabel = (string) $response->json('data.tanggal_label');

        $this->assertStringStartsWith($tanggal->format('d').' ', $tanggalLabel);
        $this->assertStringEndsWith($tanggal->format('Y'), $tanggalLabel);
        $this->assertMatchesRegularExpression(
            '/^\d{2} (Jan|Feb|Mar|Apr|Mei|Jun|Jul|Agu|Sep|Okt|Nov|Des) \d{4}$/',
            $tanggalLabel,
        );

        $this->assertSame('menunggu', $peminjaman->status);
    }

    public function test_pengajuan_modal_json_validasi_gagal_mengembalikan_422(): void
    {
        $pc = $this->pc();

        $response = $this->actingAs($this->mahasiswa())
            ->postJson(route('mahasiswa.peminjaman.store'), $this->payload($pc, [
                'asal_form' => 'modal',
                'sop_setuju' => null,
                'dosen_pembimbing' => '',
            ]));

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['sop_setuju', 'dosen_pembimbing'],
            ])
            ->assertJsonValidationErrors(['sop_setuju', 'dosen_pembimbing']);

        $this->assertSame(0, Peminjaman::count());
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

    public function test_laporan_json_sukses_dengan_foto_bukti_mengembalikan_201(): void
    {
        $this->laboran();
        $pc = $this->pc();

        File::ensureDirectoryExists(public_path('uploads/laporan'));

        $response = $this->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Hardware',
                'prioritas' => 'tinggi',
                'deskripsi' => 'Layar sering mati sendiri saat praktikum berlangsung.',
                'foto_bukti' => $this->fotoBuktiDummy(),
            ], [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.nama_aset', 'Workstation RPL 01')
            ->assertJsonPath('data.kode_aset', 'PC-LAB1-01')
            ->assertJsonPath('data.kategori_masalah', 'Hardware')
            ->assertJsonPath('data.prioritas_label', 'Prioritas Tinggi')
            ->assertJsonPath('data.status_label', 'Menunggu Penanganan')
            ->assertJsonPath('data.redirect_url', route('mahasiswa.laporan.index'))
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'nama_aset',
                    'kode_aset',
                    'kategori_masalah',
                    'prioritas_label',
                    'status_label',
                    'tanggal_label',
                    'redirect_url',
                ],
            ]);

        $laporan = Laporan::firstOrFail();

        $response->assertJsonPath('data.id', $laporan->id);

        $this->assertSame('menunggu', $laporan->status);
        $this->assertSame('maintenance', $pc->fresh()->status);
        $this->assertNotNull($laporan->foto_bukti);
        $this->assertFileExists(public_path($laporan->foto_bukti));

        $this->assertMatchesRegularExpression(
            '/^\d{2} (Jan|Feb|Mar|Apr|Mei|Jun|Jul|Agu|Sep|Okt|Nov|Des) \d{4}$/',
            (string) $response->json('data.tanggal_label'),
        );

        File::delete(public_path($laporan->foto_bukti));
    }

    public function test_laporan_json_validasi_gagal_mengembalikan_422(): void
    {
        $pc = $this->pc();

        $response = $this->actingAs($this->mahasiswa())
            ->post(route('mahasiswa.laporan.store'), [
                'pc_id' => $pc->id,
                'kategori_masalah' => 'Tidak Dikenal',
                'deskripsi' => 'pendek',
            ], [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['kategori_masalah', 'deskripsi'],
            ])
            ->assertJsonValidationErrors(['kategori_masalah', 'deskripsi']);

        $this->assertSame(0, Laporan::count());
        $this->assertSame('tersedia', $pc->fresh()->status);
    }

    public function test_dropdown_laporan_mengunci_aset_pemeliharaan_dan_laporan_aktif(): void
    {
        $user = $this->mahasiswa();

        $pcMaintenance = $this->pc([
            'kode_pc' => 'PC-MAINT-01',
            'nama_perangkat' => 'Workstation Maintenance',
            'status' => 'maintenance',
        ]);
        $pcDiproses = $this->pc([
            'kode_pc' => 'PC-PROSES-01',
            'nama_perangkat' => 'Workstation Diproses',
            'status' => 'tersedia',
        ]);
        $pcMenunggu = $this->pc([
            'kode_pc' => 'PC-MENUNGGU-01',
            'nama_perangkat' => 'Workstation Menunggu',
            'status' => 'tersedia',
        ]);
        $pcNormal = $this->pc([
            'kode_pc' => 'PC-NORMAL-01',
            'nama_perangkat' => 'Workstation Normal',
            'status' => 'tersedia',
        ]);

        $this->laporan($pcDiproses, $user, 'diproses');
        $this->laporan($pcMenunggu, $user, 'menunggu');
        $this->laporan($pcNormal, $user, 'selesai');

        $response = $this->actingAs($user)->get(route('mahasiswa.laporan.index'));

        $response->assertOk()
            ->assertSee('value="'.$pcMaintenance->id.'" disabled', false)
            ->assertSee('value="'.$pcDiproses->id.'" disabled', false)
            ->assertSee('value="'.$pcMenunggu->id.'" disabled', false)
            ->assertDontSee('value="'.$pcNormal->id.'" disabled', false)
            ->assertSee('PC-MAINT-01 — Workstation Maintenance (Lab Komputer 1) [Sedang dalam pemeliharaan - tidak dapat dipilih]', false)
            ->assertSee('PC-PROSES-01 — Workstation Diproses (Lab Komputer 1) [Sedang dalam pemeliharaan - tidak dapat dipilih]', false)
            ->assertSee('PC-MENUNGGU-01 — Workstation Menunggu (Lab Komputer 1) [Laporan sedang menunggu - tidak dapat dipilih]', false)
            ->assertSee('PC-NORMAL-01 — Workstation Normal (Lab Komputer 1)', false)
            ->assertSee('dikunci sementara untuk mencegah laporan ganda.');
    }

    public function test_query_dan_old_pc_terkunci_tidak_terpilih_serta_menampilkan_peringatan(): void
    {
        $user = $this->mahasiswa();
        $pc = $this->pc([
            'kode_pc' => 'PC-MAINT-02',
            'nama_perangkat' => 'Workstation Rusak',
            'status' => 'maintenance',
        ]);

        $response = $this->actingAs($user)
            ->get(route('mahasiswa.laporan.index', ['pc_id' => $pc->id]));

        $response->assertOk()
            ->assertSee('value="'.$pc->id.'" disabled', false)
            ->assertDontSee('value="'.$pc->id.'" selected', false)
            ->assertDontSee('name="pc_id" value="'.$pc->id.'"', false)
            ->assertSee('sedang dalam pemeliharaan laboran')
            ->assertSee('tidak dapat dipilih untuk laporan baru');

        $responseOld = $this->withSession(['_old_input' => ['pc_id' => $pc->id]])
            ->get(route('mahasiswa.laporan.index'));

        $responseOld->assertOk()
            ->assertSee('value="'.$pc->id.'" disabled', false)
            ->assertDontSee('value="'.$pc->id.'" selected', false)
            ->assertDontSee('name="pc_id" value="'.$pc->id.'"', false)
            ->assertSee('tidak dapat dipilih untuk laporan baru');
    }

    public function test_store_laporan_menolak_aset_pemeliharaan_dan_laporan_aktif(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();

        $pcMaintenance = $this->pc([
            'kode_pc' => 'PC-MAINT-03',
            'nama_perangkat' => 'Workstation Maintenance',
            'status' => 'maintenance',
        ]);

        $this->actingAs($user)
            ->post(route('mahasiswa.laporan.store'), $this->payloadLaporan($pcMaintenance))
            ->assertSessionHasErrors('pc_id');

        $this->assertSame(0, Laporan::count());

        $pcMenunggu = $this->pc([
            'kode_pc' => 'PC-MENUNGGU-02',
            'nama_perangkat' => 'Workstation Menunggu',
            'status' => 'tersedia',
        ]);
        $this->laporan($pcMenunggu, $user, 'menunggu');

        $this->post(route('mahasiswa.laporan.store'), $this->payloadLaporan($pcMenunggu))
            ->assertSessionHasErrors('pc_id');

        $this->assertSame(1, Laporan::count());

        $pcDiproses = $this->pc([
            'kode_pc' => 'PC-PROSES-02',
            'nama_perangkat' => 'Workstation Diproses',
            'status' => 'tersedia',
        ]);
        $this->laporan($pcDiproses, $user, 'diproses');

        $this->postJson(route('mahasiswa.laporan.store'), $this->payloadLaporan($pcDiproses))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pc_id']);

        $this->assertSame(2, Laporan::count());
        $this->assertSame('tersedia', $pcMenunggu->fresh()->status);
        $this->assertSame('tersedia', $pcDiproses->fresh()->status);
    }

    public function test_aset_dengan_laporan_selesai_dapat_dilaporkan_kembali(): void
    {
        $user = $this->mahasiswa();
        $this->laboran();

        $pc = $this->pc([
            'kode_pc' => 'PC-SELESAI-01',
            'nama_perangkat' => 'Workstation Selesai',
            'status' => 'tersedia',
        ]);
        $this->laporan($pc, $user, 'selesai');

        $this->actingAs($user)
            ->post(route('mahasiswa.laporan.store'), $this->payloadLaporan($pc))
            ->assertRedirect(route('mahasiswa.laporan.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Laporan::where('pc_id', $pc->id)->count());
        $this->assertDatabaseHas('laporans', [
            'pc_id' => $pc->id,
            'status' => 'menunggu',
        ]);
        $this->assertSame('maintenance', $pc->fresh()->status);
    }

    public function test_scan_menonaktifkan_tombol_lapor_untuk_aset_terkunci(): void
    {
        $user = $this->mahasiswa();
        $this->pc([
            'kode_pc' => 'LAB-PC-009',
            'nama_perangkat' => 'Komputer Terkunci',
            'status' => 'maintenance',
        ]);
        $this->pc([
            'kode_pc' => 'LAB-PC-010',
            'nama_perangkat' => 'Komputer Tersedia',
            'status' => 'tersedia',
        ]);

        $this->actingAs($user)
            ->getJson(route('mahasiswa.scan.lookup', ['kode' => 'LAB-PC-009']))
            ->assertOk()
            ->assertJsonPath('aksi.boleh_lapor', false)
            ->assertJsonPath('aksi.alasan_lapor', 'Sedang dalam pemeliharaan - tidak dapat dipilih');

        $this->actingAs($user)
            ->getJson(route('mahasiswa.scan.lookup', ['kode' => 'LAB-PC-010']))
            ->assertOk()
            ->assertJsonPath('aksi.boleh_lapor', true)
            ->assertJsonPath('aksi.alasan_lapor', null)
            ->assertJsonPath('aksi.lapor', route('mahasiswa.laporan.index', [
                'pc_id' => Pc::where('kode_pc', 'LAB-PC-010')->value('id'),
            ]));
    }
}
