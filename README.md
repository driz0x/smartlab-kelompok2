<div align="center">

# SmartLab & Maintenance

**Sistem Informasi Inventaris, Reservasi, dan Pemeliharaan Laboratorium Komputer Berbasis Web**

Proyek Kolaboratif Kelompok 2 — Fakultas Teknologi Informasi, Universitas Sebelas April

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Supabase-4169E1?style=flat-square&logo=postgresql&logoColor=white)](https://supabase.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-Vite_8-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-Interactive_UI-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=black)](https://alpinejs.dev)
[![Vercel](https://img.shields.io/badge/Deployed_on-Vercel-000000?style=flat-square&logo=vercel&logoColor=white)](https://vercel.com)

[Live Demo](https://smartlab-kelompok2.vercel.app) · [Laporkan Masalah](https://github.com/driz0x/smartlab-kelompok2/issues)

</div>

---

## Tentang Proyek

**SmartLab & Maintenance** adalah aplikasi web untuk mendigitalisasi pengelolaan perangkat di laboratorium komputer, mulai dari pendataan aset dengan label QR Code, penjadwalan peminjaman berbasis persetujuan SOP, hingga penanganan laporan kerusakan berfoto.

Aplikasi ini dirancang untuk mengatasi tiga kendala utama di laboratorium:
- **Pencatatan manual dan bentrok jadwal** → digantikan reservasi terjadwal dengan validasi anti-bentrok serta sinkronisasi status otomatis waktu WIB (`Asia/Jakarta`).
- **Status ketersediaan perangkat tidak real-time** → mahasiswa dapat mengecek kondisi unit di katalog sebelum datang ke laboratorium.
- **Pelaporan kerusakan tanpa bukti visual** → dilengkapi tiket kerusakan berfoto, pratinjau lightbox bagi laboran, dan pemantauan progres perbaikan.

---

## Tangkapan Layar

### Tampilan Desktop (Autentikasi & Modul Laboran)

| Halaman Masuk | Dashboard Laboran |
| :---: | :---: |
| ![Halaman Login SmartLab](screenshots/01-login.png) | ![Dashboard Laboran SmartLab](screenshots/02-dashboard-laboran.png) |

| Kelola Aset & Generator QR Code | Persetujuan Peminjaman |
| :---: | :---: |
| ![Kelola Aset dan Generator QR Code](screenshots/03-kelola-aset-qr.png) | ![Persetujuan Peminjaman Laboran](screenshots/04-persetujuan-peminjaman.png) |

<p align="center">
  <img src="screenshots/05-pemeliharaan-laporan.png" alt="Tiket Pemeliharaan dan Foto Bukti Kerusakan" width="85%" />
  <br />
  <sub><b>Tiket Pemeliharaan:</b> Peninjauan laporan kerusakan lengkap dengan thumbnail foto bukti dan modal perbesar (lightbox).</sub>
</p>

### Tampilan Mobile (Modul Mahasiswa — Responsif 360px+)

<table>
  <tr>
    <td align="center" width="33%">
      <img src="screenshots/06-beranda-mahasiswa-mobile.png" alt="Beranda Mahasiswa Mobile" width="230" />
      <br />
      <sub><b>Beranda Mahasiswa</b><br />Pintasan cepat &amp; ringkasan aset TI</sub>
    </td>
    <td align="center" width="33%">
      <img src="screenshots/07-katalog-detail-mobile.png" alt="Katalog Aset Mahasiswa Mobile" width="230" />
      <br />
      <sub><b>Katalog Aset</b><br />Pencarian, filter kategori &amp; status unit</sub>
    </td>
    <td align="center" width="33%">
      <img src="screenshots/08-scan-qr-mobile.png" alt="Pemindai QR Code Mobile" width="230" />
      <br />
      <sub><b>Scan QR Kamera</b><br />Pemindaian langsung &amp; kode manual</sub>
    </td>
  </tr>
</table>

---

## Fitur Utama

### Autentikasi & Hak Akses
- Login terpadu menggunakan **NIM**, **NIP**, atau **email institusi**.
- Pemisahan hak akses otomatis antara peran **Mahasiswa (Peminjam)** dan **Laboran (Admin)**.

### Modul Mahasiswa
- **Katalog Aset Lintas Kategori** lengkap dengan pencarian, filter status/kategori, spesifikasi perangkat, foto/ilustrasi aset, dan SOP wajib.
- **Reservasi Anti-Bentrok & SOP** dengan validasi tanggal/jam pakai dan persetujuan SOP sebelum pengajuan diproses.
- **Siklus Status & Live Countdown (WIB)**: aktivasi otomatis saat jam mulai tiba, hitung mundur per detik, pengingat waktu hampir habis satu kali, peringatan saat melewati jadwal, serta notifikasi real-time melalui polling ringan.
- **Pemindai QR Code di Browser** menggunakan kamera ponsel (`html5-qrcode`) dilengkapi input kode manual cadangan.
- **Laporan Kerusakan Berfoto dengan Anti-Duplikasi**: perangkat berstatus `maintenance` atau yang masih memiliki tiket laporan aktif (`menunggu`/`diproses`) otomatis dikunci (`disabled`) di dropdown, divalidasi ulang di server, dan tombol pintas laporan pada hasil Scan QR ikut dinonaktifkan hingga tiket sebelumnya selesai.

### Modul Laboran (Admin)
- **Manajemen Inventaris & Cetak QR Code**: tambah/ubah data unit aset lintas kategori, unggah foto fisik, dan cetak label QR langsung dari browser (`qrcode.js`).
- **Verifikasi & Kontrol Sesi**: setujui atau tolak reservasi disertai catatan alasan, serta aksi **Tandai Selesai** sebagai cadangan jika mahasiswa lupa menutup sesi.
- **Penanganan Tiket Pemeliharaan & Lightbox Foto Bukti**: tinjau laporan kerusakan beserta pratinjau foto bukti (dengan modal perbesar dan fallback aman bila gambar gagal dimuat) langsung pada kartu maupun modal aksi **Proses/Selesaikan**.
- **Monitoring & Audit Log**: pantau ringkasan ketersediaan aset, sesi aktif, notifikasi, dan log aktivitas pengguna.

---

## Teknologi & Optimasi

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | Laravel 13, PHP 8.5.11, Eloquent ORM |
| **Database** | PostgreSQL via Supabase (Session pooler port `5432`) |
| **Frontend** | Tailwind CSS, Alpine.js, Vite 8 |
| **QR Code** | `html5-qrcode` (2.3.8), `qrcode.js` (1.5.1) |
| **Desain & Kolaborasi** | Figma, GitHub |
| **Pengujian & Code Style** | PHPUnit, Laravel Pint |
| **Deployment** | Vercel (`vercel-php@0.9.0`) |

Optimasi performa yang diterapkan untuk arsitektur serverless:
- Agregasi statistik dashboard dan listing menggunakan `GROUP BY` serta *eager loading* kolom terbatas untuk memangkas jumlah query per request.
- **13 indeks database performa** pada tabel `peminjamans`, `notifications`, `laporans`, `activity_logs`, `pcs`, dan `users`.
- Sinkronisasi waktu idempoten dengan *early return* ketika tidak ada kandidat perubahan status.
- Pengecekan status laporan aktif berbasis subquery `EXISTS` (`withExists`) tanpa N+1 query.
- Polling status mahasiswa hemat request (interval 60 detik, jeda saat tab tidak aktif, dan hanya berjalan berkala bila terdapat sesi aktif/disetujui).
- Pemuatan `defer` per halaman untuk library QR, `loading="lazy"` / `decoding="async"` pada gambar non-hero, serta header `Cache-Control` untuk aset statis di Vercel.

---

## Pengujian & Evaluasi Usability

- **Pengujian Otomatis (PHPUnit):** Pada evaluasi awal tercatat **20/20 skenario Feature Test lulus** (142 asersi) mencakup validasi bisnis, hak akses, dan struktur data. Setelah penambahan fitur dan pengujian regresi, test suite mencakup **59 test (56 lulus, 313 asersi)** dengan 3 test bawaan auth/root Laravel yang masih dalam penyesuaian terhadap alur redirect SmartLab.
- **Responsivitas Antarmuka:** Terverifikasi pada rentang layar ponsel `320px–360px` hingga desktop `1440px`, termasuk perbaikan *horizontal overflow* kartu peminjaman aktif, pembungkusan badge waktu, dan penempatan tombol *floating* Scan QR.
- **System Usability Scale (SUS):** Memperoleh rata-rata skor **80,00** dari **6 responden mahasiswa**, berada **12 poin di atas** benchmark standar SUS (`68,00`).

---

## Pengujian Keamanan

Pengujian keamanan otomatis tersedia pada `tests/Feature/SecurityTest.php` dan mencakup **11 skenario** yang seluruhnya lulus. Jalankan ulang dengan:

```bash
php artisan test --filter="SecurityTest"
```

Hasil terbaru:

```json
{"tool":"phpunit","result":"passed","tests":11,"passed":11,"assertions":269,"duration_ms":3878}
```

**11 dari 11 test lulus · 269 assertions · durasi 3878 ms (≈ 3,88 detik).**

| No | Kategori | Endpoint / Komponen yang Diuji | Ringkasan Payload / Skenario | Hasil & Status |
| :-: | :--- | :--- | :--- | :--- |
| 1 | SQL Injection (Login) | `POST /login` (`login`) | Payload `' OR '1'='1' --` dan `'; DROP TABLE pcs;--` | HTTP 302 + error validasi `login`; tetap guest; tabel `users`/`pcs` dan data awal tetap utuh — **Lulus** |
| 2 | SQL Injection (Pencarian & Scan QR) | `GET /katalog?search=`, `GET /scan?kode=`, `GET /scan/cari?kode=`, `GET /admin/pcs?search=`, `GET /admin/peminjamans?search=`, `GET /admin/laporans?search=` | Kedua payload SQLi yang sama pada parameter pencarian/kode | Halaman HTTP 200; lookup JSON `ditemukan=false`; tidak ada error 500 maupun perubahan tabel/data — **Lulus** |
| 3 | Brute Force / Rate Limit | `POST /login` | 5 percobaan password salah lalu percobaan ke-6 dengan password benar untuk akun yang sama | Percobaan 1–5 ditolak dengan error `login`; percobaan ke-6 diblokir throttle (error `email`) dan tetap guest — **Lulus** |
| 4 | Session Fixation & Logout | `GET /login`, `POST /login`, `POST /logout`, `GET /home` | Membandingkan ID sesi sebelum/sesudah login, lalu logout dan akses ulang halaman terproteksi | ID sesi berubah setelah login; autentikasi berhasil; logout redirect `/`, menjadi guest, `/home` kembali redirect `/login` — **Lulus** |
| 5 | Access Control (Tamu) | 15 halaman terproteksi (mahasiswa, admin, profil) serta aksi mutasi `POST`/`PATCH` | Akses tanpa autentikasi | Semua diarahkan ke `/login` (HTTP 302) — **Lulus** |
| 6 | Access Control (Role) | Seluruh route admin `GET` dan mutasi: kelola aset (`POST`/`PUT`/`PATCH`/`DELETE`), persetujuan peminjaman (setujui/tolak/selesai), pemeliharaan laporan (proses/selesai), notifikasi, profil, dan pengguna | Login sebagai mahasiswa lalu mencoba mengakses/menjalankan aksi admin | Semua mengembalikan **403 Forbidden**; status aset/peminjaman/laporan, role, dan data pengguna tidak berubah — **Lulus** |
| 7 | IDOR / Kepemilikan Antarmahasiswa | `GET /peminjaman`, `GET /laporan`, `POST /peminjaman/{id}/batalkan`, `POST /peminjaman/{id}/selesai`, `PATCH /notifikasi/{id}/read` | Mahasiswa A mengakses atau mengubah transaksi/notifikasi milik mahasiswa B | Daftar tidak menampilkan data milik B; aksi terhadap data B mengembalikan **403**; status peminjaman dan `read_at` notifikasi tidak berubah — **Lulus** |
| 8 | XSS Stored & Reflected | `/profil`, `/laporan`, `/katalog?search=`, `/admin/laporans`, `/admin/pcs?search=`, `/admin/users` | Payload `<script>alert(1)</script>` dan `<img src=x onerror=alert(1)>` disimpan pada nama pengguna, nama aset, deskripsi/catatan laporan, serta parameter pencarian | Semua halaman HTTP 200; payload mentah tidak muncul; output ter-escape menjadi `&lt;script&gt;...` dan `&lt;img ...&gt;` — **Lulus** |
| 9 | File Upload Berbahaya | `POST /admin/pcs` (`gambar`) dan `POST /laporan` (`foto_bukti`) | `shell.php` berisi `<?php echo 1; ?>` (MIME PHP) dan `shell.jpg` berisi kode PHP dengan MIME dipalsukan `image/jpeg` | HTTP 302 dengan error validasi `gambar`/`foto_bukti`; tidak ada record dibuat; status PC tetap `tersedia`; snapshot `public/uploads` identik sebelum/sesudah — **Lulus** |
| 10 | Mass Assignment | `POST /peminjaman`, `POST /laporan`, `PATCH /profile`, `PUT /admin/profile` | Menyisipkan field sensitif `status=disetujui`/`selesai`, `user_id`, `reviewed_by`, `reviewed_at`, `kode_booking=BKG-PALSU`, `handled_by`, `catatan_laboran`, `role=admin`, `nim_nip`, dan `password` | Peminjaman tetap `menunggu` dan milik mahasiswa; laporan tetap `menunggu`; field sensitif null/tidak berubah; role, `nim_nip`, dan password tidak berubah — **Lulus** |
| 11 | CSRF Middleware | Seluruh rute mutasi aplikasi (`POST`/`PUT`/`PATCH`/`DELETE`) dan grup middleware `web` | Verifikasi programatis `Route::getRoutes()`, `gatherMiddleware()`, dan `getMiddlewareGroups()['web']` | Seluruh 32 rute mutasi berada pada grup `web` yang memuat `PreventRequestForgery` — **Lulus** (verifikasi programatis; uji respons `419` tetap disarankan manual di browser) |

![Hasil SecurityTest](screenshots/security-test-result.png)

---

## Struktur Direktori Utama

```text
smartlab-kelompok2/
├── api/index.php                         # Entry point serverless PHP di Vercel
├── app/
│   ├── Http/Controllers/Admin/           # Controller modul Laboran
│   ├── Http/Controllers/Mahasiswa/       # Controller modul Mahasiswa
│   ├── Models/                           # Model Eloquent, accessor URL foto & waktu WIB
│   └── Providers/                        # Force HTTPS & view composer
├── database/migrations/                  # Skema tabel & indeks performa
├── public/
│   ├── build/                            # Hasil build aset Vite
│   └── images/                           # Ikon & ilustrasi SVG bawaan
├── resources/views/
│   ├── admin/                            # Tampilan modul Laboran
│   ├── layouts/                          # Layout utama (admin, mahasiswa, guest)
│   └── mahasiswa/                        # Tampilan modul Mahasiswa
├── screenshots/                          # Aset gambar dokumentasi README
└── vercel.json                           # Konfigurasi routing, runtime & cache header
```

---

## Instalasi Lokal

### Prasyarat
- PHP `8.5` (atau versi kompatibel Laravel 13) & Composer
- Node.js & npm
- PostgreSQL (lokal atau Supabase)

### Langkah Menjalankan

```bash
# 1. Clone repositori
git clone [https://github.com/driz0x/smartlab-kelompok2.git](https://github.com/driz0x/smartlab-kelompok2.git)
cd smartlab-kelompok2

# 2. Instal dependensi PHP dan Node.js
composer install
npm install

# 3. Siapkan file environment
cp .env.example .env
php artisan key:generate
```

Atur konfigurasi database PostgreSQL dan zona waktu (`APP_TIMEZONE=Asia/Jakarta`) di file `.env`, lalu jalankan:

```bash
# 4. Jalankan migrasi dan seeder
php artisan migrate --seed

# 5. Build aset frontend
npm run build

# 6. Jalankan server lokal
php artisan serve
```

Untuk mode pengembangan frontend dengan hot-reload, jalankan `npm run dev` di terminal terpisah. Pastikan file `public/hot` dihapus sebelum melakukan commit dan deploy ke Vercel.

> **Catatan upload lokal:** Jika mengalami galat unggah foto bukti di atas 2 MB pada server lokal, pastikan nilai `upload_max_filesize` (misalnya `8M`) dan `post_max_size` (misalnya `12M`) pada file `php.ini` sudah mencukupi lalu restart server PHP.

### Menjalankan Pengujian

```bash
php artisan test --compact
vendor/bin/pint --test
```

---

## Deployment (Vercel + Supabase)

Proyek ini sudah dikonfigurasi untuk deployment otomatis ke Vercel melalui branch `main`:

1. Impor repositori ke Vercel dengan **Application Preset** diatur ke `Other`.
2. Konfigurasikan **Environment Variables** utama:
   - `APP_NAME=SmartLab`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Jakarta`
   - `APP_KEY` (salin dari `.env` lokal) dan `APP_URL` (URL domain `https://...vercel.app` tanpa garis miring di akhir)
   - `LOG_CHANNEL=stderr`, `SESSION_DRIVER=database`, `CACHE_STORE=array`
   - Kredensial **Session pooler** Supabase: `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`
3. Jalankan `php artisan migrate --force` dari lokal ke koneksi Supabase setiap kali ada migrasi baru (migrasi tidak berjalan otomatis di Vercel).

> **Catatan produksi:** Unggahan foto baru ke direktori `public/uploads/` pada filesystem serverless Vercel bersifat sementara dan dapat hilang antar-deploy. Untuk penyimpanan jangka panjang, disarankan bermigrasi ke object storage seperti Supabase Storage.

---

## Tim Pengembang (Kelompok 2)

| No | Nama Lengkap | NIM | Peran |
| :-: | :--- | :---: | :--- |
| 1 | Farid Hidayatullah | `240160121032` | Project Lead & Backend Developer |
| 2 | Purnama Senjaya Putra | `240160121097` | Frontend Developer |
| 3 | Chintiya Sri Multiani | `240160121015` | Database Developer |
| 4 | Zahra Zamani | `240160121118` | Feature Developer |
| 5 | Dimas Rizki | `240160121023` | Integration Testing & DevOps |

---

## Rencana Pengembangan Selanjutnya

- Integrasi notifikasi eksternal (WhatsApp Gateway / email kampus) agar pengingat tetap terbaca saat browser ditutup.
- Ekspor laporan peminjaman dan pemeliharaan bulanan ke format PDF dan Excel.
- Kompresi media otomatis di server dan pemindahan unggahan foto ke object storage.