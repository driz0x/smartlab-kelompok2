<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

---

## Konteks & Aturan Spesifik Proyek SmartLab

### Konsep Utama Aplikasi
- SmartLab adalah sistem peminjaman aset laboratorium komputer (PC, laptop, printer, proyektor, perangkat jaringan/periferal) dan pelaporan kerusakan spesifik berdasarkan lokasi lab & nomor meja.
- Mendukung fitur **Scan QR** menggunakan kamera perangkat mahasiswa untuk identifikasi cepat perangkat/meja saat akan meminjam atau melaporkan kerusakan.

### Arsitektur & Database (PostgreSQL / Supabase)
- Autentikasi menggunakan middleware `role:mahasiswa` dan `role:laboran`. Jangan mengubah `LoginRequest.php` atau `EnsureUserRole.php`.
- Tabel & Model:
  - `users`: `name`, `nim_nip`, `email`, `role` (`mahasiswa`, `laboran`)
  - `pcs` (Aset Lab): `kode_pc`, `nama_perangkat`, `kategori`, `spesifikasi`, `lokasi`, `nomor_meja`, `status` (`tersedia`, `dipinjam`, `maintenance`)
  - `peminjamans`: `kode_booking`, `user_id`, `pc_id`, `tanggal_pinjam`, `jam_mulai`, `jam_selesai`, `dosen_pembimbing`, `keperluan`, `status` (`aktif`, `selesai`, `dibatalkan`)
  - `laporans`: `user_id`, `pc_id`, `kategori_masalah`, `deskripsi`, `catatan_laboran`, `status` (`menunggu`, `diproses`, `selesai`)

### Standar UI/UX & Library
- **Responsif:** Tampilan Mahasiswa wajib mendukung Mobile (Bottom Navigation Bar 5 menu + tombol cepat Scan QR) dan Web Desktop (Top Navbar + layout `max-w-6xl mx-auto`). Tampilan Laboran menggunakan `resources/views/layouts/admin.blade.php`.
- **QR Code (Tanpa Ekstensi GD/Imagick):** Gunakan library JavaScript via CDN (`qrcodejs` untuk generate QR di sisi Admin dan `html5-qrcode` untuk kamera scanner di sisi Mahasiswa) agar bebas error ekstensi PHP di Windows.
- **Alpine.js:** Selalu sertakan `x-cloak` dan `style="display: none;"` pada elemen modal agar tidak berkedip saat halaman dimuat ulang.

## Referensi Desain & Spesifikasi Handoff SmartLab
- **Tautan Figma Utama:** https://www.figma.com/design/usVFUkpOj5oKXaEtsSJhzN/Smart-Lab-Kelompok-2--Copy---Copy-?node-id=0-1
- **Stack:** Laravel 13, Blade, Tailwind CSS, Alpine.js, PostgreSQL (Supabase). Jangan mengubah `LoginRequest.php` atau `EnsureUserRole.php`.
- **Aturan Bisnis Wajib:**
  1. Pengajuan peminjaman mahasiswa berstatus awal `menunggu` (bukan langsung `aktif`), dan memerlukan persetujuan SOP wajib sebelum dikirim.
  2. Laboran memproses pengajuan di modul **Persetujuan** (`disetujui` / `ditolak` dengan alasan) dan memproses tiket kerusakan di modul **Pemeliharaan** (`menunggu` -> `diproses` -> `selesai`).
  3. Gunakan `SoftDeletes` pada model `Pc` agar aset yang memiliki histori transaksi tidak gagal dihapus.
  4. Gunakan library JS via CDN (`qrcodejs` dan `html5-qrcode`) untuk fitur generate & scan QR/Barcode tanpa ekstensi PHP tambahan.

## Standar Pelaporan Tugas (Markdown Report)
- Setiap kali selesai menyelesaikan satu tahap/fitur utama, **wajib buat file laporan berformat `.md`** di dalam folder `docs/reports/` dengan penamaan berurutan (contoh: `docs/reports/01-database-dan-model.md`, `docs/reports/02-modul-mahasiswa.md`, dst.).
- Struktur isi file laporan `.md` wajib mencakup:
  1. **Ringkasan Pekerjaan:** Tujuan modul dan status penyelesaian.
  2. **Daftar File yang Dibuat / Dimodifikasi:** Path lengkap file beserta fungsi singkatnya.
  3. **Perubahan Database & Rute:** Daftar tabel/kolom yang dimigrasi serta daftar endpoint/route baru.
  4. **Hasil Verifikasi & Pengujian:** Output `php artisan migrate`, pengecekan sintaks/route, dan skenario uji yang sudah divalidasi.
  5. **Asumsi & Langkah Berikutnya:** Catatan teknis, hal yang perlu diverifikasi di Figma, dan rencana modul selanjutnya.
  
- **Keamanan:** Jangan pernah membaca file `.env`; gunakan `config/database.php` atau `.env.example`.