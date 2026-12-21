@extends('layouts.mahasiswa')

@section('title', 'Scan QR Aset')

@section('content')
<div x-data="scannerApp()" class="grid gap-4 lg:grid-cols-5">
    <div class="lg:col-span-3">
        <div class="mb-3 flex items-center gap-2">
            <a href="{{ route('home') }}"
               class="flex h-9 w-9 items-center justify-center rounded-full border border-[#e2e8f0] bg-white text-[#475569] transition hover:bg-[#f8fafc]"
               aria-label="Kembali">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                </svg>
            </a>
            <div>
                <h1 class="text-[15px] font-extrabold text-[#0f172a]">Scan QR Aset</h1>
                <p class="text-[10px] text-[#94a3b8]">Identifikasi aset laboratorium secara otomatis</p>
            </div>
        </div>

        <!-- Area Kamera -->
        <section class="relative overflow-hidden rounded-[20px] bg-[#0f172a] p-3 shadow-[0px_12px_32px_rgba(15,23,42,0.28)]">
            <div class="relative aspect-square w-full overflow-hidden rounded-[16px] bg-[#111c33]">
                <div id="qr-reader" class="h-full w-full [&_video]:h-full [&_video]:w-full [&_video]:object-cover"></div>

                <!-- Placeholder saat kamera belum aktif -->
                <div x-show="! memindai && ! memuatKamera" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-3 px-6 text-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 text-[#93c5fd]">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
                        </svg>
                    </span>
                    <p class="text-[12px] font-semibold text-white">Kamera belum aktif</p>
                    <p class="max-w-[240px] text-[10px] leading-relaxed text-[#94a3b8]">
                        Aktifkan kamera lalu arahkan ke QR Code yang tertempel pada perangkat atau meja laboratorium.
                    </p>
                </div>

                <!-- Loader -->
                <div x-show="memuatKamera" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-[#111c33]/95">
                    <svg class="h-7 w-7 animate-spin text-[#60a5fa]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <p class="text-[11px] font-medium text-[#cbd5e1]">Menyiapkan kamera…</p>
                </div>

                <!-- Bingkai pemindai -->
                <div x-show="memindai" x-cloak class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div class="relative h-[62%] w-[62%]">
                        <span class="absolute -left-1 -top-1 h-8 w-8 rounded-tl-xl border-l-4 border-t-4 border-white"></span>
                        <span class="absolute -right-1 -top-1 h-8 w-8 rounded-tr-xl border-r-4 border-t-4 border-white"></span>
                        <span class="absolute -bottom-1 -left-1 h-8 w-8 rounded-bl-xl border-b-4 border-l-4 border-white"></span>
                        <span class="absolute -bottom-1 -right-1 h-8 w-8 rounded-br-xl border-b-4 border-r-4 border-white"></span>
                        <span class="absolute left-2 right-2 top-1/2 h-0.5 animate-pulse rounded-full bg-[#60a5fa] shadow-[0_0_12px_rgba(96,165,250,0.9)]"></span>
                    </div>
                </div>

                <!-- Tombol switch kamera -->
                <button type="button" x-show="memindai && daftarKamera.length > 1" x-cloak @click="gantiKamera()"
                        class="absolute right-3 top-3 flex h-10 w-10 items-center justify-center rounded-full bg-[#0f172a]/80 text-white ring-1 ring-white/20 transition hover:bg-[#0f172a]"
                        title="Ganti kamera" aria-label="Ganti kamera">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 9V6.5A1.5 1.5 0 015.5 5H8m8 0h2.5A1.5 1.5 0 0120 6.5V9m0 6v2.5a1.5 1.5 0 01-1.5 1.5H16m-8 0H5.5A1.5 1.5 0 014 17.5V15" />
                        <circle cx="12" cy="12" r="3.2" />
                    </svg>
                </button>
            </div>

            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <button type="button" x-show="! memindai" @click="mulaiKamera()"
                        class="flex flex-1 items-center justify-center gap-2 rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-[12px] font-bold text-white transition hover:bg-[#1d4ed8]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <rect x="3" y="6" width="12" height="12" rx="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5l5-2.5v8l-5-2.5" />
                    </svg>
                    Aktifkan Kamera
                </button>

                <button type="button" x-show="memindai" x-cloak @click="hentikanKamera()"
                        class="flex flex-1 items-center justify-center gap-2 rounded-[12px] bg-white/10 px-4 py-2.5 text-[12px] font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="6" y="6" width="12" height="12" rx="2" />
                    </svg>
                    Hentikan Kamera
                </button>

                <button type="button" @click="bukaManual = ! bukaManual"
                        class="flex items-center justify-center gap-2 rounded-[12px] bg-white/10 px-4 py-2.5 text-[12px] font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                    Kode Manual
                </button>
            </div>

            <p class="mt-2 text-center text-[9px] text-[#64748b]">
                Arahkan kamera ke QR Code aset. Kamera memerlukan koneksi aman (HTTPS) atau localhost.
            </p>
        </section>

        <div x-show="pesanError" x-cloak class="mt-3 flex items-start gap-2 rounded-[12px] border border-[#fecaca] bg-[#fef2f2] p-3 text-[11px] leading-relaxed text-[#b91c1c]">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <span x-text="pesanError"></span>
        </div>
    </div>

    <!-- Panel Kanan -->
    <div class="space-y-3 lg:col-span-2">
        <!-- Input Kode Manual -->
        <section x-show="bukaManual" x-cloak class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
            <p class="text-[12px] font-bold text-[#0f172a]">Masukkan Kode Manual</p>
            <p class="mt-0.5 text-[10px] text-[#94a3b8]">Gunakan jika QR Code rusak atau tidak terbaca kamera.</p>

            <div class="mt-2.5 flex gap-2">
                <input type="text" x-model="kodeManual" @keydown.enter.prevent="cariKode(kodeManual)"
                       placeholder="Contoh: LAB-PC-004 / LAB-LAP-01" maxlength="100"
                       class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] uppercase text-[#0f172a] placeholder:normal-case placeholder:text-[#94a3b8] focus:border-[#1e40af] focus:ring-[#1e40af]">
                <button type="button" @click="cariKode(kodeManual)" :disabled="memuatHasil"
                        class="shrink-0 rounded-[10px] bg-[#1e40af] px-3.5 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8] disabled:opacity-70">
                    Cari
                </button>
            </div>
        </section>

        <!-- Hasil Scan -->
        <section x-show="hasil" x-cloak class="overflow-hidden rounded-[16px] border border-[#e2e8f0] bg-white shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="border-b border-[#f1f5f9] bg-[#f8fafc] px-4 py-2.5">
                <p class="font-mono-label text-[9px] font-bold uppercase tracking-wide text-[#1e40af]">Hasil Pemindaian</p>
            </div>

            <div class="p-4">
                <div class="flex items-start gap-3">
                    <div class="h-14 w-[84px] shrink-0 overflow-hidden rounded-[12px] bg-[#eff6ff]">
                        <img x-bind:src="hasil?.pc?.gambar_url || ''" x-bind:alt="hasil?.pc?.nama_perangkat || 'Foto aset'"
                             class="h-full w-full object-cover" loading="lazy" decoding="async">
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">
                            <span x-text="hasil?.pc?.kode_pc || ''"></span>
                        </p>
                        <p class="text-[13px] font-extrabold leading-tight text-[#0f172a]" x-text="hasil?.pc?.nama_perangkat || ''"></p>
                        <p class="mt-0.5 text-[10px] text-[#64748b]" x-text="hasil?.pc?.kategori || ''"></p>
                    </div>

                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold"
                          :class="hasil?.pc?.status === 'tersedia' ? 'bg-[#ecfdf5] text-[#047857]' : (hasil?.pc?.status === 'maintenance' ? 'bg-[#fef2f2] text-[#b91c1c]' : 'bg-[#eff6ff] text-[#1e40af]')"
                          x-text="hasil?.pc?.status === 'tersedia' ? 'Tersedia' : (hasil?.pc?.status === 'maintenance' ? 'Pemeliharaan' : 'Digunakan')"></span>
                </div>

                <div class="mt-3 space-y-1.5 rounded-[10px] bg-[#f8fafc] px-3 py-2.5">
                        <span class="text-[10.5px] text-[#475569]">
                            <span class="font-semibold">Lokasi:</span>
                            <span x-text="hasil?.pc?.lokasi_label || ((hasil?.pc?.lokasi || '-') + (hasil?.pc?.nomor_meja ? ' • Meja ' + hasil.pc.nomor_meja : ''))"></span>
                        </span>
                    <p class="text-[10.5px] leading-relaxed text-[#475569]">
                        <span class="font-semibold">Spesifikasi:</span>
                        <span x-text="hasil?.pc?.spesifikasi || 'Belum dilengkapi laboran'"></span>
                    </p>
                </div>

                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <template x-if="hasil?.aksi?.pinjam">
                        <button type="button" x-on:click="smartlabBukaPeminjaman(hasil?.pc?.id)"
                                class="flex items-center justify-center gap-1.5 rounded-[10px] bg-[#1e40af] px-3 py-2.5 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 13H7L6 7zM9 7V4h6v3" />
                            </svg>
                            Pinjam Aset Ini
                        </button>
                    </template>

                    <template x-if="! hasil?.aksi?.pinjam">
                        <span class="flex items-center justify-center gap-1.5 rounded-[10px] bg-[#f1f5f9] px-3 py-2.5 text-[11px] font-bold text-[#94a3b8]">
                            Unit Tidak Tersedia
                        </span>
                    </template>

                    <template x-if="hasil?.aksi?.boleh_lapor">
                        <a :href="hasil.aksi.lapor"
                           class="flex min-w-0 items-center justify-center gap-1.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2.5 text-[11px] font-bold text-[#b91c1c] transition hover:bg-red-100">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                            <span class="min-w-0 break-words">Laporkan Kerusakan</span>
                        </a>
                    </template>

                    <template x-if="hasil && ! hasil?.aksi?.boleh_lapor">
                        <div aria-disabled="true"
                             class="flex min-w-0 flex-col items-center justify-center gap-1 rounded-[10px] border border-[#e2e8f0] bg-[#f1f5f9] px-3 py-2.5 text-center text-[11px] font-bold text-[#94a3b8]">
                            <span class="inline-flex min-w-0 items-center justify-center gap-1.5">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                </svg>
                                <span class="min-w-0 break-words">Laporkan Kerusakan</span>
                            </span>
                            <span class="min-w-0 break-words text-[9px] font-semibold leading-snug text-[#b45309]"
                                  x-text="hasil.aksi.alasan_lapor"></span>
                        </div>
                    </template>
                </div>

                <button type="button" @click="reset()"
                        class="mt-2 w-full rounded-[10px] bg-[#f1f5f9] px-3 py-2 text-[11px] font-semibold text-[#475569] transition hover:bg-slate-200">
                    Pindai Aset Lain
                </button>
            </div>
        </section>

        <!-- Pesan hasil tidak ditemukan -->
        <section x-show="pesanHasil" x-cloak class="rounded-[16px] border border-[#fde68a] bg-[#fffbeb] p-4">
            <div class="flex items-start gap-2">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#b45309]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <p class="text-[11px] leading-relaxed text-[#92400e]" x-text="pesanHasil"></p>
            </div>
        </section>

        <!-- Panduan -->
        <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
            <p class="text-[12px] font-bold text-[#0f172a]">Cara Menggunakan</p>
            <ol class="mt-2 space-y-2">
                @foreach ([
                    'Izinkan akses kamera ketika browser meminta konfirmasi.',
                    'Arahkan kamera ke QR Code pada aset atau meja laboratorium.',
                    'Periksa kartu informasi aset, lalu pilih Pinjam Aset Ini atau Laporkan Kerusakan.',
                    'Jika QR tidak terbaca, gunakan input kode manual sesuai label aset.',
                ] as $index => $teks)
                    <li class="flex gap-2">
                        <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#eff6ff] text-[9px] font-extrabold text-[#1e40af]">{{ $index + 1 }}</span>
                        <span class="text-[10.5px] leading-relaxed text-[#64748b]">{{ $teks }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    @include('mahasiswa.partials.modal-peminjaman')
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
<script>
    window.SMARTLAB_SCAN = {
        lookupUrl: @js(route('mahasiswa.scan.lookup')),
        hasilAwal: @js($hasil),
        kodeAwal: @js($kode),
    };

    function scannerApp() {
        return {
            memindai: false,
            memuatKamera: false,
            memuatHasil: false,
            bukaManual: false,
            kodeManual: window.SMARTLAB_SCAN.kodeAwal || '',
            pesanError: '',
            pesanHasil: '',
            hasil: window.SMARTLAB_SCAN.hasilAwal || null,
            daftarKamera: [],
            indeksKamera: 0,
            pemindai: null,

            init() {
                this.bukaManual = Boolean(this.kodeManual);
            },

            async mulaiKamera() {
                this.pesanError = '';

                if (typeof Html5Qrcode === 'undefined') {
                    this.pesanError = 'Library pemindai QR gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';

                    return;
                }

                if (! navigator.mediaDevices || ! navigator.mediaDevices.getUserMedia) {
                    this.pesanError = 'Browser ini tidak mendukung akses kamera. Gunakan input kode manual sebagai alternatif.';
                    this.bukaManual = true;

                    return;
                }

                this.memuatKamera = true;

                try {
                    if (! this.pemindai) {
                        this.pemindai = new Html5Qrcode('qr-reader', { verbose: false });
                    }

                    if (this.daftarKamera.length === 0) {
                        const kamera = await Html5Qrcode.getCameras();

                        if (! kamera || kamera.length === 0) {
                            this.pesanError = 'Tidak ada kamera yang terdeteksi pada perangkat ini. Gunakan input kode manual.';
                            this.bukaManual = true;
                            this.memuatKamera = false;

                            return;
                        }

                        this.daftarKamera = kamera;
                        this.indeksKamera = this.cariKameraBelakang();
                    }

                    const kameraTerpilih = this.daftarKamera[this.indeksKamera] || this.daftarKamera[0];

                    await this.pemindai.start(
                        kameraTerpilih.id,
                        {
                            fps: 10,
                            qrbox: { width: 230, height: 230 },
                            aspectRatio: 1.0,
                            disableFlip: false,
                        },
                        (teks) => this.saatBerhasil(teks),
                        () => {}
                    );

                    this.memindai = true;
                } catch (error) {
                    this.memindai = false;
                    this.pesanError = this.pesanKamera(error);
                    this.bukaManual = true;
                } finally {
                    this.memuatKamera = false;
                }
            },

            async hentikanKamera() {
                if (! this.pemindai) {
                    this.memindai = false;

                    return;
                }

                try {
                    await this.pemindai.stop();
                    await this.pemindai.clear();
                } catch (error) {
                    // Diabaikan: pemindai bisa saja sudah berhenti.
                }

                this.pemindai = null;
                this.memindai = false;
            },

            async gantiKamera() {
                if (this.daftarKamera.length < 2) {
                    return;
                }

                this.indeksKamera = (this.indeksKamera + 1) % this.daftarKamera.length;

                await this.hentikanKamera();
                await this.mulaiKamera();
            },

            cariKameraBelakang() {
                const indeks = this.daftarKamera.findIndex((kamera) => /back|rear|environment|belakang/i.test(kamera.label || ''));

                return indeks >= 0 ? indeks : 0;
            },

            async saatBerhasil(teks) {
                await this.hentikanKamera();
                this.kodeManual = teks;
                await this.cariKode(teks);
            },

            async cariKode(kode) {
                const kodeBersih = String(kode || '').trim();

                this.pesanHasil = '';
                this.pesanError = '';

                if (kodeBersih === '') {
                    this.pesanHasil = 'Kode aset tidak boleh kosong.';

                    return;
                }

                this.memuatHasil = true;

                try {
                    const url = new URL(window.SMARTLAB_SCAN.lookupUrl, window.location.origin);
                    url.searchParams.set('kode', kodeBersih);

                    const response = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                    });

                    const data = await response.json();

                    if (data && data.ditemukan) {
                        this.hasil = data;
                        this.pesanHasil = '';
                    } else {
                        this.hasil = null;
                        this.pesanHasil = (data && data.pesan) || 'Aset tidak ditemukan. Periksa kembali kode yang dimasukkan.';
                    }
                } catch (error) {
                    this.hasil = null;
                    this.pesanHasil = 'Gagal menghubungi server. Periksa koneksi internet lalu coba lagi.';
                } finally {
                    this.memuatHasil = false;
                }
            },

            reset() {
                this.hasil = null;
                this.pesanHasil = '';
                this.pesanError = '';
                this.kodeManual = '';
            },

            pesanKamera(error) {
                const pesan = String((error && (error.message || error.name)) || '');

                if (/NotAllowed|Permission|denied/i.test(pesan)) {
                    return 'Izin kamera ditolak. Buka pengaturan situs pada browser, izinkan akses kamera, lalu muat ulang halaman. Anda tetap dapat memakai input kode manual.';
                }

                if (/NotFound|Requested device not found/i.test(pesan)) {
                    return 'Kamera tidak ditemukan pada perangkat ini. Gunakan input kode manual sebagai alternatif.';
                }

                if (/NotReadable|TrackStartError/i.test(pesan)) {
                    return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba kembali.';
                }

                if (/secure|https/i.test(pesan)) {
                    return 'Akses kamera memerlukan koneksi aman (HTTPS) atau localhost. Gunakan input kode manual bila halaman dibuka lewat HTTP.';
                }

                return 'Kamera gagal diaktifkan. Pastikan izin kamera diberikan, lalu gunakan input kode manual bila masalah berlanjut.';
            },
        };
    }
</script>
@endpush
