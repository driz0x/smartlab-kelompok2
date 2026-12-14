<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Laboran (Admin)
        $laboran = User::updateOrCreate(
            ['email' => 'laboran@smartlab.ac.id'],
            [
                'name' => 'Admin Laboran',
                'nim_nip' => '123456789012',
                'role' => 'laboran',
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Akun Mahasiswa
        $mahasiswa = User::updateOrCreate(
            ['email' => 'dimas@smartlab.ac.id'],
            [
                'name' => 'Dimas Rizki',
                'nim_nip' => '240160121023',
                'role' => 'mahasiswa',
                'password' => Hash::make('password123'),
            ]
        );

        // 3. Data Master Aset Laboratorium (lintas kategori)
        $pcs = [
            [
                'kode_pc' => 'PC-LAB1-01',
                'nama_perangkat' => 'Workstation RPL 01',
                'kategori' => 'PC & Komputer',
                'spesifikasi' => 'Intel Core i7, RAM 16GB, SSD 512GB, RTX 3050',
                'gambar' => null,
                'lokasi' => 'Lab Komputer 1',
                'nomor_meja' => '01',
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'PC-LAB1-02',
                'nama_perangkat' => 'Workstation RPL 02',
                'kategori' => 'PC & Komputer',
                'spesifikasi' => 'Intel Core i7, RAM 16GB, SSD 512GB, RTX 3050',
                'gambar' => null,
                'lokasi' => 'Lab Komputer 1',
                'nomor_meja' => '02',
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'PC-LAB1-03',
                'nama_perangkat' => 'Workstation RPL 03',
                'kategori' => 'PC & Komputer',
                'spesifikasi' => 'AMD Ryzen 5, RAM 8GB, SSD 256GB',
                'gambar' => null,
                'lokasi' => 'Lab Komputer 1',
                'nomor_meja' => '03',
                'status' => 'dipinjam',
            ],
            [
                'kode_pc' => 'PC-LAB2-01',
                'nama_perangkat' => 'PC Jaringan & AI 01',
                'kategori' => 'PC & Komputer',
                'spesifikasi' => 'Intel Core i7, RAM 32GB, SSD 1TB',
                'gambar' => null,
                'lokasi' => 'Lab Komputer 2',
                'nomor_meja' => '01',
                'status' => 'maintenance',
            ],
            [
                'kode_pc' => 'PC-LAB2-02',
                'nama_perangkat' => 'PC Jaringan & AI 02',
                'kategori' => 'PC & Komputer',
                'spesifikasi' => 'Intel Core i5, RAM 16GB, SSD 512GB',
                'gambar' => null,
                'lokasi' => 'Lab Komputer 2',
                'nomor_meja' => '02',
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'LAP-LAB1-01',
                'nama_perangkat' => 'Laptop Asus VivoBook 14',
                'kategori' => 'Laptop',
                'spesifikasi' => 'Intel Core i5, RAM 16GB, SSD 512GB, layar 14 inci',
                'gambar' => null,
                'lokasi' => 'Lemari Aset Lab Komputer 1',
                'nomor_meja' => null,
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'LAP-LAB1-02',
                'nama_perangkat' => 'Laptop Lenovo ThinkPad E14',
                'kategori' => 'Laptop',
                'spesifikasi' => 'Intel Core i7, RAM 16GB, SSD 1TB, layar 14 inci',
                'gambar' => null,
                'lokasi' => 'Lemari Aset Lab Komputer 1',
                'nomor_meja' => null,
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'PRJ-RUANG-01',
                'nama_perangkat' => 'Proyektor Epson EB-X06',
                'kategori' => 'Proyektor',
                'spesifikasi' => 'XGA 3600 lumens, HDMI + VGA, remote tersedia',
                'gambar' => null,
                'lokasi' => 'Ruang Sidang Laboratorium',
                'nomor_meja' => null,
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'PRN-LAB1-01',
                'nama_perangkat' => 'Printer HP LaserJet Pro M404',
                'kategori' => 'Printer',
                'spesifikasi' => 'Monokrom laser, duplex, koneksi LAN',
                'gambar' => null,
                'lokasi' => 'Lab Komputer 1',
                'nomor_meja' => null,
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'NET-RTR-01',
                'nama_perangkat' => 'Router MikroTik RB4011',
                'kategori' => 'Jaringan & Periferal',
                'spesifikasi' => '10 port Gigabit Ethernet, SFP+, RouterOS',
                'gambar' => null,
                'lokasi' => 'Ruang Server Lab',
                'nomor_meja' => null,
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'NET-SW-01',
                'nama_perangkat' => 'Switch Cisco Catalyst 2960',
                'kategori' => 'Jaringan & Periferal',
                'spesifikasi' => '24 port Fast Ethernet, 2 port uplink Gigabit',
                'gambar' => null,
                'lokasi' => 'Ruang Server Lab',
                'nomor_meja' => null,
                'status' => 'tersedia',
            ],
        ];

        foreach ($pcs as $pc) {
            Pc::updateOrCreate(['kode_pc' => $pc['kode_pc']], $pc);
        }

        $pcDipinjam = Pc::where('kode_pc', 'PC-LAB1-03')->first();
        $pcRusak = Pc::where('kode_pc', 'PC-LAB2-01')->first();
        $pcDiajukan = Pc::where('kode_pc', 'PC-LAB1-01')->first();
        $pcDisetujui = Pc::where('kode_pc', 'PC-LAB2-02')->first();

        // 4. Contoh peminjaman: aktif, menunggu, dan disetujui.
        if ($mahasiswa && $pcDipinjam) {
            Peminjaman::updateOrCreate(
                ['kode_booking' => 'BKG-20261209-01'],
                [
                    'user_id' => $mahasiswa->id,
                    'pc_id' => $pcDipinjam->id,
                    'tanggal_pinjam' => now()->toDateString(),
                    'jam_mulai' => '09:00:00',
                    'jam_selesai' => '12:00:00',
                    'dosen_pembimbing' => 'Fathoni, M.Kom.',
                    'keperluan' => 'Praktikum Desain Antarmuka Pengguna (UI/UX)',
                    'status' => 'aktif',
                    'sop_disetujui_at' => now()->subDay(),
                    'reviewed_by' => $laboran?->id,
                    'reviewed_at' => now()->subDay(),
                    'alasan_penolakan' => null,
                ]
            );
        }

        if ($mahasiswa && $pcDiajukan) {
            Peminjaman::updateOrCreate(
                ['kode_booking' => 'BKG-20261213-02'],
                [
                    'user_id' => $mahasiswa->id,
                    'pc_id' => $pcDiajukan->id,
                    'tanggal_pinjam' => now()->addDay()->toDateString(),
                    'jam_mulai' => '13:00:00',
                    'jam_selesai' => '15:00:00',
                    'dosen_pembimbing' => 'Fathoni, M.Kom.',
                    'keperluan' => 'Praktikum Pemrograman Web Lanjut',
                    'status' => 'menunggu',
                    'sop_disetujui_at' => now(),
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'alasan_penolakan' => null,
                ]
            );
        }

        if ($mahasiswa && $pcDisetujui) {
            Peminjaman::updateOrCreate(
                ['kode_booking' => 'BKG-20261213-03'],
                [
                    'user_id' => $mahasiswa->id,
                    'pc_id' => $pcDisetujui->id,
                    'tanggal_pinjam' => now()->addDay()->toDateString(),
                    'jam_mulai' => '15:00:00',
                    'jam_selesai' => '17:00:00',
                    'dosen_pembimbing' => 'Fathoni, M.Kom.',
                    'keperluan' => 'Praktikum Jaringan Komputer',
                    'status' => 'disetujui',
                    'sop_disetujui_at' => now()->subHours(2),
                    'reviewed_by' => $laboran?->id,
                    'reviewed_at' => now()->subHour(),
                    'alasan_penolakan' => null,
                ]
            );
        }

        // 5. Contoh tiket kerusakan.
        if ($mahasiswa && $pcRusak) {
            Laporan::firstOrCreate(
                [
                    'user_id' => $mahasiswa->id,
                    'pc_id' => $pcRusak->id,
                    'kategori_masalah' => 'Hardware',
                ],
                [
                    'deskripsi' => 'Monitor berkedip dan port LAN tidak terdeteksi saat praktikum jaringan.',
                    'status' => 'menunggu',
                ]
            );
        }

        // 6. Data dummy notifikasi.
        if ($laboran) {
            AppNotification::firstOrCreate(
                [
                    'user_id' => $laboran->id,
                    'judul' => 'Pengajuan Peminjaman Baru',
                    'tipe' => 'peminjaman',
                ],
                [
                    'pesan' => 'Dimas Rizki mengajukan peminjaman Workstation RPL 01 untuk praktikum Pemrograman Web Lanjut.',
                    'tautan' => '/admin/dashboard',
                    'read_at' => null,
                ]
            );
        }

        if ($mahasiswa) {
            AppNotification::firstOrCreate(
                [
                    'user_id' => $mahasiswa->id,
                    'judul' => 'Peminjaman Disetujui',
                    'tipe' => 'persetujuan',
                ],
                [
                    'pesan' => 'Pengajuan peminjaman PC Jaringan & AI 02 Anda telah disetujui oleh laboran.',
                    'tautan' => '/home',
                    'read_at' => null,
                ]
            );
        }

        // 7. Data dummy log aktivitas.
        $peminjamanMenunggu = Peminjaman::where('kode_booking', 'BKG-20261213-02')->first();
        $peminjamanDisetujui = Peminjaman::where('kode_booking', 'BKG-20261213-03')->first();

        if ($mahasiswa && $peminjamanMenunggu) {
            ActivityLog::firstOrCreate(
                [
                    'user_id' => $mahasiswa->id,
                    'aksi' => 'ajukan_peminjaman',
                    'target_tipe' => Peminjaman::class,
                    'target_id' => $peminjamanMenunggu->id,
                ],
                [
                    'keterangan' => 'Mengajukan peminjaman dengan kode booking '.$peminjamanMenunggu->kode_booking.'.',
                ]
            );
        }

        if ($laboran && $peminjamanDisetujui) {
            ActivityLog::firstOrCreate(
                [
                    'user_id' => $laboran->id,
                    'aksi' => 'setujui_peminjaman',
                    'target_tipe' => Peminjaman::class,
                    'target_id' => $peminjamanDisetujui->id,
                ],
                [
                    'keterangan' => 'Menyetujui peminjaman dengan kode booking '.$peminjamanDisetujui->kode_booking.'.',
                ]
            );
        }
    }
}
