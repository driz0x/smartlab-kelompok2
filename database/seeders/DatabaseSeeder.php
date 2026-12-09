<?php

namespace Database\Seeders;

use App\Models\Pc;
use App\Models\Peminjaman;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Laboran (Admin)
        User::updateOrCreate(
            ['email' => 'laboran@smartlab.ac.id'],
            [
                'name' => 'Admin Laboran',
                'nim_nip' => '123456789012',
                'role' => 'laboran',
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Akun Mahasiswa
        User::updateOrCreate(
            ['email' => 'dimas@smartlab.ac.id'],
            [
                'name' => 'Dimas Rizki',
                'nim_nip' => '240160121023',
                'role' => 'mahasiswa',
                'password' => Hash::make('password123'),
            ]
        );

        // 3. Data Master PC Laboratorium
        $pcs = [
            [
                'kode_pc' => 'PC-LAB1-01',
                'nama_perangkat' => 'Workstation RPL 01',
                'spesifikasi' => 'Intel Core i7, RAM 16GB, SSD 512GB, RTX 3050',
                'lokasi' => 'Lab Komputer 1',
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'PC-LAB1-02',
                'nama_perangkat' => 'Workstation RPL 02',
                'spesifikasi' => 'Intel Core i7, RAM 16GB, SSD 512GB, RTX 3050',
                'lokasi' => 'Lab Komputer 1',
                'status' => 'tersedia',
            ],
            [
                'kode_pc' => 'PC-LAB1-03',
                'nama_perangkat' => 'Workstation RPL 03',
                'spesifikasi' => 'AMD Ryzen 5, RAM 8GB, SSD 256GB',
                'lokasi' => 'Lab Komputer 1',
                'status' => 'dipinjam',
            ],
            [
                'kode_pc' => 'PC-LAB2-01',
                'nama_perangkat' => 'PC Jaringan & AI 01',
                'spesifikasi' => 'Intel Core i7, RAM 32GB, SSD 1TB',
                'lokasi' => 'Lab Komputer 2',
                'status' => 'maintenance',
            ],
            [
                'kode_pc' => 'PC-LAB2-02',
                'nama_perangkat' => 'PC Jaringan & AI 02',
                'spesifikasi' => 'Intel Core i5, RAM 16GB, SSD 512GB',
                'lokasi' => 'Lab Komputer 2',
                'status' => 'tersedia',
            ],
        ];

        foreach ($pcs as $pc) {
            Pc::updateOrCreate(['kode_pc' => $pc['kode_pc']], $pc);
        }
    
        $mahasiswa = User::where('email', 'dimas@smartlab.ac.id')->first();
        $pcDipinjam = Pc::where('kode_pc', 'PC-LAB1-03')->first();
        $pcRusak = Pc::where('kode_pc', 'PC-LAB2-01')->first();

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
                ]
            );
        }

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
    }
}