<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pengujian keamanan statis dan dinamis SmartLab.
 *
 * Cakupan: SQL Injection, brute force/rate limiting, XSS, broken access
 * control/IDOR, file upload berbahaya, mass assignment, session fixation &
 * logout, serta verifikasi programatis middleware CSRF.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswa(string $nimNip = '240160121001', string $nama = 'Mahasiswa Uji'): User
    {
        return User::factory()->create([
            'name' => $nama,
            'nim_nip' => $nimNip,
            'role' => 'mahasiswa',
        ]);
    }

    private function laboran(string $nimNip = '123456789001', string $nama = 'Laboran Uji'): User
    {
        return User::factory()->create([
            'name' => $nama,
            'nim_nip' => $nimNip,
            'role' => 'laboran',
        ]);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function pc(string $kode = 'PC-SEC-01', array $override = []): Pc
    {
        return Pc::create(array_merge([
            'kode_pc' => $kode,
            'nama_perangkat' => 'Workstation Uji Keamanan',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'Intel Core i5, RAM 8GB, SSD 256GB',
            'lokasi' => 'Lab Komputer Uji',
            'nomor_meja' => '01',
            'status' => 'tersedia',
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function peminjaman(User $user, Pc $pc, array $override = []): Peminjaman
    {
        return Peminjaman::create(array_merge([
            'kode_booking' => 'BKG-SEC-'.Str::upper(Str::random(10)),
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Dosen Pembimbing Uji',
            'keperluan' => 'Praktikum pengujian keamanan aplikasi',
            'status' => 'menunggu',
            'sop_disetujui_at' => now(),
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function laporan(User $user, Pc $pc, string $status = 'menunggu', array $override = []): Laporan
    {
        return Laporan::create(array_merge([
            'user_id' => $user->id,
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'sedang',
            'deskripsi' => 'Kerusakan perangkat untuk kebutuhan pengujian keamanan.',
            'status' => $status,
        ], $override));
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadPc(string $kode = 'PC-SEC-BARU'): array
    {
        return [
            'kode_pc' => $kode,
            'nama_perangkat' => 'Workstation Baru Uji Keamanan',
            'kategori' => 'PC & Komputer',
            'spesifikasi' => 'AMD Ryzen 5, RAM 16GB, SSD 512GB',
            'lokasi' => 'Lab Komputer Uji',
            'nomor_meja' => '10',
            'status' => 'tersedia',
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadPengajuan(Pc $pc, array $override = []): array
    {
        return array_merge([
            'pc_id' => $pc->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'dosen_pembimbing' => 'Dosen Pembimbing Uji',
            'keperluan' => 'Praktikum pengujian keamanan aplikasi',
            'sop_setuju' => '1',
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadLaporan(Pc $pc, array $override = []): array
    {
        return array_merge([
            'pc_id' => $pc->id,
            'kategori_masalah' => 'Hardware',
            'prioritas' => 'sedang',
            'deskripsi' => 'Layar monitor berkedip saat praktikum berlangsung.',
        ], $override);
    }

    private function berkasPhp(string $nama, string $mime = 'application/x-php'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'smartlab-keamanan-');
        file_put_contents($path, '<?php echo 1; ?>');

        return new UploadedFile($path, $nama, $mime, null, true);
    }

    private function nonaktifkanSupabase(): void
    {
        config([
            'services.supabase.url' => null,
            'services.supabase.service_role_key' => null,
            'services.supabase.bucket' => 'smartlab',
        ]);
    }

    /**
     * @return list<string>
     */
    private function daftarBerkasUnggahan(): array
    {
        $berkas = [];

        foreach (['assets', 'laporan'] as $folder) {
            $direktori = public_path('uploads/'.$folder);

            if (! is_dir($direktori)) {
                continue;
            }

            foreach (File::allFiles($direktori) as $file) {
                $berkas[] = $folder.'/'.str_replace('\\', '/', $file->getRelativePathname());
            }
        }

        sort($berkas);

        return $berkas;
    }

    public function test_payload_sql_injection_tidak_membobol_login_dan_tabel_database_tetap_utuh(): void
    {
        $user = $this->mahasiswa();
        $pc = $this->pc();

        $payloads = [
            "' OR '1'='1' --",
            "'; DROP TABLE pcs;--",
        ];

        foreach ($payloads as $payload) {
            $response = $this->post('/login', [
                'login' => $payload,
                'password' => 'password',
            ]);

            $response->assertStatus(302);
            $response->assertSessionHasErrors('login');
            $this->assertGuest();
        }

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('pcs'));
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('pcs', 1);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
        ]);
        $this->assertDatabaseHas('pcs', [
            'id' => $pc->id,
            'kode_pc' => $pc->kode_pc,
        ]);
    }

    public function test_payload_sql_injection_aman_pada_katalog_kelola_aset_persetujuan_pemeliharaan_dan_scan_qr_manual(): void
    {
        $mahasiswa = $this->mahasiswa();
        $laboran = $this->laboran();
        $pc = $this->pc();
        $peminjaman = $this->peminjaman($mahasiswa, $pc);
        $laporan = $this->laporan($mahasiswa, $pc);

        $payloads = [
            "' OR '1'='1' --",
            "'; DROP TABLE pcs;--",
        ];

        foreach ($payloads as $payload) {
            $this->actingAs($mahasiswa)
                ->get(route('mahasiswa.katalog.index', ['search' => $payload]))
                ->assertOk();

            $this->actingAs($mahasiswa)
                ->get(route('mahasiswa.scan.index', ['kode' => $payload]))
                ->assertOk();

            $this->actingAs($mahasiswa)
                ->getJson(route('mahasiswa.scan.lookup', ['kode' => $payload]))
                ->assertOk()
                ->assertJsonPath('ditemukan', false);

            $this->actingAs($laboran)
                ->get(route('admin.pcs.index', ['search' => $payload]))
                ->assertOk();

            $this->actingAs($laboran)
                ->get(route('admin.peminjamans.index', ['search' => $payload]))
                ->assertOk();

            $this->actingAs($laboran)
                ->get(route('admin.laporans.index', ['search' => $payload]))
                ->assertOk();

            $this->assertTrue(Schema::hasTable('users'));
            $this->assertTrue(Schema::hasTable('pcs'));
            $this->assertDatabaseCount('pcs', 1);
            $this->assertDatabaseHas('pcs', ['id' => $pc->id, 'kode_pc' => $pc->kode_pc]);
            $this->assertDatabaseHas('peminjamans', ['id' => $peminjaman->id]);
            $this->assertDatabaseHas('laporans', ['id' => $laporan->id]);
        }
    }

    public function test_brute_force_login_dibatasi_setelah_lima_kegagalan(): void
    {
        $user = $this->mahasiswa();

        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            $response = $this->post('/login', [
                'login' => $user->email,
                'password' => 'sandi-salah-'.$percobaan,
            ]);

            $response->assertStatus(302);
            $response->assertSessionHasErrors('login');
            $this->assertGuest();
        }

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_id_sesi_berubah_setelah_login_dan_logout_menghapus_autentikasi(): void
    {
        $user = $this->mahasiswa();

        $this->get('/login')->assertOk();
        $idSebelumLogin = session()->getId();
        $this->assertNotSame('', $idSebelumLogin);

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $idSetelahLogin = session()->getId();
        $this->assertNotSame($idSebelumLogin, $idSetelahLogin, 'ID sesi harus berubah setelah login untuk mencegah session fixation.');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_tamu_ditolak_dari_halaman_dan_aksi_terproteksi(): void
    {
        foreach ([
            route('home'),
            route('mahasiswa.katalog.index'),
            route('mahasiswa.peminjaman.index'),
            route('mahasiswa.scan.index'),
            route('mahasiswa.laporan.index'),
            route('mahasiswa.notifications.index'),
            route('mahasiswa.profile'),
            route('admin.dashboard'),
            route('admin.pcs.index'),
            route('admin.peminjamans.index'),
            route('admin.laporans.index'),
            route('admin.notifications.index'),
            route('admin.profile'),
            route('admin.users.index'),
            route('profile.edit'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post(route('mahasiswa.peminjaman.store'), [])->assertRedirect(route('login'));
        $this->post(route('mahasiswa.laporan.store'), [])->assertRedirect(route('login'));
        $this->post(route('admin.pcs.store'), [])->assertRedirect(route('login'));
        $this->patch(route('profile.update'), [])->assertRedirect(route('login'));
    }

    public function test_mahasiswa_tidak_dapat_mengakses_atau_menjalankan_aksi_modul_admin(): void
    {
        $mahasiswa = $this->mahasiswa();
        $laboran = $this->laboran();
        $pc = $this->pc();
        $peminjaman = $this->peminjaman($mahasiswa, $pc);
        $laporan = $this->laporan($mahasiswa, $pc);

        $this->actingAs($mahasiswa);

        foreach ([
            route('admin.dashboard'),
            route('admin.pcs.index'),
            route('admin.peminjamans.index'),
            route('admin.laporans.index'),
            route('admin.notifications.index'),
            route('admin.profile'),
            route('admin.users.index'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->post(route('admin.pcs.store'), $this->payloadPc())->assertForbidden();
        $this->put(route('admin.pcs.update', $pc), $this->payloadPc($pc->kode_pc))->assertForbidden();
        $this->patch(route('admin.pcs.updateStatus', $pc), ['status' => 'maintenance'])->assertForbidden();
        $this->delete(route('admin.pcs.destroy', $pc))->assertForbidden();

        $this->post(route('admin.peminjamans.approve', $peminjaman))->assertForbidden();
        $this->post(route('admin.peminjamans.reject', $peminjaman), ['alasan_penolakan' => 'Ditolak tanpa izin'])->assertForbidden();
        $this->post(route('admin.peminjamans.complete', $peminjaman))->assertForbidden();

        $this->post(route('admin.laporans.process', $laporan), ['catatan_laboran' => 'Diproses tanpa izin'])->assertForbidden();
        $this->post(route('admin.laporans.complete', $laporan), ['catatan_laboran' => 'Diselesaikan tanpa izin'])->assertForbidden();

        $this->patch(route('admin.notifications.readAll'))->assertForbidden();
        $this->put(route('admin.profile.update'), [
            'name' => 'Nama Diubah Tanpa Izin',
            'nim_nip' => $mahasiswa->nim_nip,
            'email' => $mahasiswa->email,
        ])->assertForbidden();
        $this->put(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertForbidden();

        $this->post(route('admin.users.store'), [
            'name' => 'Admin Palsu',
            'nim_nip' => '999999999901',
            'email' => 'admin.palsu@example.com',
            'role' => 'laboran',
            'password' => 'password123',
        ])->assertForbidden();
        $this->put(route('admin.users.update', $laboran), [
            'name' => 'Laboran Diubah Tanpa Izin',
            'nim_nip' => $laboran->nim_nip,
            'email' => $laboran->email,
            'role' => 'mahasiswa',
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $laboran))->assertForbidden();

        $this->assertSame('tersedia', $pc->fresh()->status);
        $this->assertSame('menunggu', $peminjaman->fresh()->status);
        $this->assertSame('menunggu', $laporan->fresh()->status);
        $this->assertSame('laboran', $laboran->fresh()->role);
        $this->assertSame('Laboran Uji', $laboran->fresh()->name);
        $this->assertSame(2, User::count());
        $this->assertDatabaseCount('pcs', 1);
    }

    public function test_mahasiswa_tidak_dapat_mengakses_atau_mengubah_transaksi_milik_mahasiswa_lain(): void
    {
        $pemilik = $this->mahasiswa('240160121002', 'Pemilik Transaksi');
        $penyusup = $this->mahasiswa('240160121003', 'Mahasiswa Lain');
        $pc = $this->pc();
        $pcAktif = $this->pc('PC-SEC-02', ['status' => 'dipinjam']);

        $peminjamanMenunggu = $this->peminjaman($pemilik, $pc, ['status' => 'menunggu']);
        $peminjamanAktif = $this->peminjaman($pemilik, $pcAktif, [
            'status' => 'aktif',
            'tanggal_pinjam' => now()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '23:59',
        ]);

        $laporanPemilik = $this->laporan($pemilik, $pc, 'menunggu', [
            'deskripsi' => 'Laporan rahasia milik pemilik transaksi.',
        ]);

        $notifikasiPemilik = AppNotification::create([
            'user_id' => $pemilik->id,
            'judul' => 'Notifikasi Pemilik',
            'pesan' => 'Pesan rahasia milik pemilik transaksi.',
            'tipe' => 'peminjaman',
        ]);

        $this->actingAs($penyusup);

        $this->get(route('mahasiswa.peminjaman.index'))
            ->assertOk()
            ->assertDontSee($peminjamanMenunggu->kode_booking);

        $this->get(route('mahasiswa.laporan.index'))
            ->assertOk()
            ->assertDontSee($laporanPemilik->deskripsi);

        $this->post(route('mahasiswa.peminjaman.cancel', $peminjamanMenunggu))->assertForbidden();
        $this->post(route('mahasiswa.peminjaman.complete', $peminjamanAktif))->assertForbidden();
        $this->patch(route('mahasiswa.notifications.read', $notifikasiPemilik))->assertForbidden();

        $this->assertSame('menunggu', $peminjamanMenunggu->fresh()->status);
        $this->assertSame('aktif', $peminjamanAktif->fresh()->status);
        $this->assertSame('dipinjam', $pcAktif->fresh()->status);
        $this->assertNull($notifikasiPemilik->fresh()->read_at);
    }

    public function test_payload_xss_pada_data_tersimpan_dan_pencarian_ter_escape(): void
    {
        $payloadScript = '<script>alert(1)</script>';
        $payloadImg = '<img src=x onerror=alert(1)>';

        $mahasiswa = $this->mahasiswa('240160121004', $payloadScript);
        $laboran = $this->laboran();
        $pc = $this->pc('PC-SEC-03', [
            'nama_perangkat' => 'Aset '.$payloadImg,
        ]);

        $this->laporan($mahasiswa, $pc, 'menunggu', [
            'deskripsi' => $payloadScript.' '.$payloadImg,
            'catatan_laboran' => $payloadImg,
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.profile'))
            ->assertOk()
            ->assertDontSee($payloadScript, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.laporan.index'))
            ->assertOk()
            ->assertDontSee($payloadScript, false)
            ->assertDontSee($payloadImg, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.katalog.index', ['search' => $payloadScript]))
            ->assertOk()
            ->assertDontSee($payloadScript, false)
            ->assertDontSee($payloadImg, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $this->actingAs($laboran)
            ->get(route('admin.laporans.index'))
            ->assertOk()
            ->assertDontSee($payloadScript, false)
            ->assertDontSee($payloadImg, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);

        $this->actingAs($laboran)
            ->get(route('admin.pcs.index', ['search' => $payloadImg]))
            ->assertOk()
            ->assertDontSee($payloadScript, false)
            ->assertDontSee($payloadImg, false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);

        $this->actingAs($laboran)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee($payloadScript, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_upload_php_dan_php_disamarkan_jpg_ditolak_serta_tidak_tersimpan(): void
    {
        $this->nonaktifkanSupabase();

        $laboran = $this->laboran();
        $mahasiswa = $this->mahasiswa();
        $pc = $this->pc('PC-SEC-04');

        $pembuatBerkas = [
            'php_berisi_kode' => fn (): UploadedFile => $this->berkasPhp('shell.php', 'application/x-php'),
            'php_disamarkan_jpg' => fn (): UploadedFile => $this->berkasPhp('shell.jpg', 'image/jpeg'),
        ];

        $sebelum = $this->daftarBerkasUnggahan();

        try {
            foreach ($pembuatBerkas as $label => $buatBerkas) {
                $kodePc = 'PC-SEC-'.Str::upper(substr(md5($label), 0, 8));

                $responsAset = $this->actingAs($laboran)->post(route('admin.pcs.store'), [
                    ...$this->payloadPc($kodePc),
                    'gambar' => $buatBerkas(),
                ]);

                $responsAset->assertStatus(302);
                $responsAset->assertSessionHasErrors('gambar');
                $this->assertDatabaseMissing('pcs', ['kode_pc' => $kodePc]);

                $responsLaporan = $this->actingAs($mahasiswa)->post(route('mahasiswa.laporan.store'), [
                    ...$this->payloadLaporan($pc),
                    'foto_bukti' => $buatBerkas(),
                ]);

                $responsLaporan->assertStatus(302);
                $responsLaporan->assertSessionHasErrors('foto_bukti');
                $this->assertDatabaseCount('laporans', 0);
                $this->assertSame('tersedia', $pc->fresh()->status);
            }

            $sesudah = $this->daftarBerkasUnggahan();
            $this->assertSame($sebelum, $sesudah, 'Berkas berbahaya tidak boleh tersimpan di public/uploads.');
        } finally {
            foreach (array_diff($this->daftarBerkasUnggahan(), $sebelum) as $berkasBaru) {
                File::delete(public_path('uploads/'.$berkasBaru));
            }
        }
    }

    public function test_field_role_status_dan_kepemilikan_tidak_dapat_diisi_lewat_mass_assignment(): void
    {
        $mahasiswa = $this->mahasiswa('240160121005');
        $laboran = $this->laboran();
        $pc = $this->pc('PC-SEC-05');
        $nimNipAwal = $mahasiswa->nim_nip;

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.peminjaman.store'), $this->payloadPengajuan($pc, [
                'status' => 'disetujui',
                'user_id' => $laboran->id,
                'reviewed_by' => $laboran->id,
                'reviewed_at' => now()->toDateTimeString(),
                'kode_booking' => 'BKG-PALSU',
            ]))
            ->assertRedirect(route('mahasiswa.peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame('menunggu', $peminjaman->status);
        $this->assertSame($mahasiswa->id, $peminjaman->user_id);
        $this->assertNull($peminjaman->reviewed_by);
        $this->assertNull($peminjaman->reviewed_at);
        $this->assertNotSame('BKG-PALSU', $peminjaman->kode_booking);
        $this->assertStringStartsWith('BKG-', $peminjaman->kode_booking);

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.laporan.store'), $this->payloadLaporan($pc, [
                'status' => 'selesai',
                'user_id' => $laboran->id,
                'handled_by' => $laboran->id,
                'catatan_laboran' => 'Catatan laboran palsu',
            ]))
            ->assertRedirect(route('mahasiswa.laporan.index'));

        $laporan = Laporan::firstOrFail();
        $this->assertSame('menunggu', $laporan->status);
        $this->assertSame($mahasiswa->id, $laporan->user_id);
        $this->assertNull($laporan->handled_by);
        $this->assertNull($laporan->catatan_laboran);

        $this->patch(route('profile.update'), [
            'name' => 'Nama Profil Baru',
            'email' => 'profil.baru@example.com',
            'role' => 'admin',
            'nim_nip' => '999999999902',
            'password' => 'passwordpalsu',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $mahasiswa->refresh();
        $this->assertSame('Nama Profil Baru', $mahasiswa->name);
        $this->assertSame('profil.baru@example.com', $mahasiswa->email);
        $this->assertSame('mahasiswa', $mahasiswa->role);
        $this->assertSame($nimNipAwal, $mahasiswa->nim_nip);
        $this->assertTrue(Hash::check('password', $mahasiswa->password));

        $this->actingAs($laboran)
            ->put(route('admin.profile.update'), [
                'name' => 'Laboran Diperbarui',
                'nim_nip' => $laboran->nim_nip,
                'email' => $laboran->email,
                'role' => 'mahasiswa',
                'password' => 'passwordpalsu',
            ])
            ->assertSessionHasNoErrors();

        $laboran->refresh();
        $this->assertSame('Laboran Diperbarui', $laboran->name);
        $this->assertSame('laboran', $laboran->role);
        $this->assertTrue(Hash::check('password', $laboran->password));
    }

    public function test_semua_rute_mutasi_aplikasi_berada_dalam_grup_middleware_web_untuk_csrf(): void
    {
        $this->app->make(HttpKernel::class)->bootstrap();

        $router = $this->app['router'];
        $middlewareWeb = $router->getMiddlewareGroups()['web'] ?? [];

        $this->assertNotEmpty($middlewareWeb);
        $this->assertTrue(
            collect($middlewareWeb)->contains(
                fn (string $middleware): bool => str_contains($middleware, 'PreventRequestForgery')
                    || str_contains($middleware, 'Csrf')
            ),
            'Middleware CSRF harus terdaftar pada grup middleware web.'
        );

        $ruteMutasi = [];

        foreach ($router->getRoutes() as $route) {
            $metodeMutasi = array_values(array_intersect(
                $route->methods(),
                ['POST', 'PUT', 'PATCH', 'DELETE'],
            ));

            if ($metodeMutasi === [] || str_starts_with($route->uri(), 'storage/')) {
                continue;
            }

            $ruteMutasi[] = $route->uri();
            $this->assertContains(
                'web',
                $route->gatherMiddleware(),
                "Rute mutasi {$route->uri()} harus berada di grup middleware web agar CSRF berlaku."
            );
        }

        $this->assertGreaterThanOrEqual(15, count($ruteMutasi));

        foreach ([
            'login',
            'logout',
            'peminjaman',
            'laporan',
            'profile',
            'admin/pcs',
            'admin/peminjamans/{peminjaman}/setujui',
            'admin/users/{user}',
        ] as $uriWajib) {
            $this->assertContains($uriWajib, $ruteMutasi);
        }
    }
}
