<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SmartLab Mahasiswa — @yield('title', 'Beranda')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Prefetch navigasi internal (prefetch saja, tanpa prerender, agar polling/kamera tetap aman) --}}
    <script type="speculationrules">
        {
            "prefetch": [
                {
                    "source": "document",
                    "where": {
                        "and": [
                            { "href_matches": "/*" },
                            { "not": { "href_matches": "/logout" } },
                            { "not": { "href_matches": "/logout/*" } },
                            { "not": { "href_matches": "/scan" } },
                            { "not": { "href_matches": "/scan/*" } },
                            { "not": { "href_matches": "/admin/laporans/*/proses" } },
                            { "not": { "href_matches": "/admin/laporans/*/selesai" } },
                            { "not": { "href_matches": "/admin/peminjamans/*/setujui" } },
                            { "not": { "href_matches": "/admin/peminjamans/*/tolak" } },
                            { "not": { "href_matches": "/admin/peminjamans/*/selesai" } },
                            { "not": { "href_matches": "/peminjamans/*/batalkan" } },
                            { "not": { "href_matches": "/peminjamans/*/selesai" } },
                            { "not": { "href_matches": "/admin/pcs/*/status" } },
                            { "not": { "href_matches": "/profil/password" } }
                        ]
                    },
                    "eagerness": "moderate"
                }
            ]
        }
    </script>

    @stack('styles')

    <style>
        [x-cloak] { display: none !important; }

        .font-mono-label {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            letter-spacing: 0.55px;
        }

        .scrollbar-slim::-webkit-scrollbar { width: 6px; height: 6px; }
        .scrollbar-slim::-webkit-scrollbar-track { background: transparent; }
        .scrollbar-slim::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.5); border-radius: 999px; }

        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }

        .safe-bottom { padding-bottom: calc(env(safe-area-inset-bottom, 0px) + 8px); }
    </style>
</head>
<body class="bg-[#f8fafc] text-[#0f172a] antialiased" style="font-family: 'Plus Jakarta Sans', sans-serif;">

{{-- Progress bar tipis navigasi halaman --}}
<div id="smartlab-route-progress"
     aria-hidden="true"
     class="pointer-events-none fixed top-0 left-0 z-[100] h-0.5 w-0 bg-gradient-to-r from-[#1e40af] to-[#3b82f6] opacity-0 transition-[width,opacity] duration-300 ease-out"
     style="width: 0; opacity: 0;"></div>

@php
    $user = Auth::user();

    $inisial = \Illuminate\Support\Str::upper(
        \Illuminate\Support\Str::substr(trim((string) ($user->name ?? 'M')), 0, 1)
    );

    $menu = [
        ['route' => 'home', 'label' => 'Beranda', 'pattern' => 'home', 'icon' => 'home'],
        ['route' => 'mahasiswa.katalog.index', 'label' => 'Katalog', 'pattern' => 'mahasiswa.katalog.*', 'icon' => 'grid'],
        ['route' => 'mahasiswa.peminjaman.index', 'label' => 'Peminjaman', 'pattern' => 'mahasiswa.peminjaman.*', 'icon' => 'clipboard'],
        ['route' => 'mahasiswa.laporan.index', 'label' => 'Pemeliharaan', 'pattern' => 'mahasiswa.laporan.*', 'icon' => 'wrench'],
        ['route' => 'mahasiswa.profile', 'label' => 'Profil', 'pattern' => 'mahasiswa.profile', 'icon' => 'user'],
    ];
@endphp

<script>
    function smartlabSesiTimer(config) {
        const data = config || {};
        const serverTs = Number(data.server_ts) || Math.floor(Date.now() / 1000);

        return {
            status: data.status || 'menunggu',
            mulaiTs: Number(data.mulai_ts) || 0,
            selesaiTs: Number(data.selesai_ts) || 0,
            durasiMenit: Number(data.durasi_menit) || 1,
            ambangMenit: Number(data.ambang_menit) || 1,
            jamMulai: data.jam_mulai || '',
            jamSelesai: data.jam_selesai || '',
            offsetDetik: serverTs - Math.floor(Date.now() / 1000),
            nowTs: Math.floor(Date.now() / 1000),
            timer: null,
            notifiedHampir: false,
            notifiedHabis: false,

            init() {
                this.tick();
                this.timer = setInterval(() => this.tick(), 1000);
            },

            destroy() {
                if (this.timer) {
                    clearInterval(this.timer);
                }
            },

            tick() {
                this.nowTs = Math.floor(Date.now() / 1000) + this.offsetDetik;

                if (this.status !== 'aktif') {
                    return;
                }

                const sisa = this.sisaDetik;

                if (sisa <= 0) {
                    if (!this.notifiedHabis) {
                        this.notifiedHabis = true;
                        this.picuPemeriksaan();
                    }
                    return;
                }

                if (sisa <= this.ambangMenit * 60 && !this.notifiedHampir) {
                    this.notifiedHampir = true;
                    this.picuPemeriksaan();
                }
            },

            picuPemeriksaan() {
                window.dispatchEvent(new CustomEvent('smartlab:check-status', { detail: { force: true } }));
            },

            get sisaDetik() {
                return this.selesaiTs - this.nowTs;
            },

            get sisaMulaiDetik() {
                return this.mulaiTs - this.nowTs;
            },

            get kondisi() {
                if (this.status === 'aktif') {
                    if (this.sisaDetik <= 0) return 'terlambat';
                    if (this.sisaDetik <= this.ambangMenit * 60) return 'hampir_habis';
                    return 'normal';
                }

                if (this.status === 'disetujui') {
                    return this.sisaMulaiDetik <= 0 ? 'siap' : 'menunggu_mulai';
                }

                return this.status;
            },

            formatDurasi(totalDetik) {
                const detik = Math.max(0, Math.floor(Math.abs(Number(totalDetik) || 0)));
                const jam = Math.floor(detik / 3600);
                const menit = Math.floor((detik % 3600) / 60);
                const sisa = detik % 60;
                const dua = (n) => String(n).padStart(2, '0');

                if (jam > 0) {
                    return dua(jam) + ':' + dua(menit) + ':' + dua(sisa);
                }

                return dua(menit) + ':' + dua(sisa);
            },

            get sisaLabel() {
                return this.formatDurasi(this.sisaDetik);
            },

            get sisaMulaiLabel() {
                return this.formatDurasi(this.sisaMulaiDetik);
            },

            get badgeAktif() {
                if (this.kondisi === 'terlambat') return 'Waktu Habis • Segera Selesaikan';
                if (this.kondisi === 'hampir_habis') return 'Hampir Habis • Sisa ' + this.sisaLabel;
                return 'Sedang Berlangsung';
            },

            get statusMulaiLabel() {
                if (this.sisaMulaiDetik > 0) {
                    return 'Akan aktif pada ' + this.jamMulai + ' WIB • Mulai dalam ' + this.sisaMulaiLabel;
                }
                return 'Akan aktif pada ' + this.jamMulai + ' WIB • Siap dimulai';
            },
        };
    }
</script>

<script>
    window.smartlabMahasiswaLayout = function () {
        return {
            confirmOpen: false,
            confirmTone: 'primary',
            confirmIcon: 'alert',
            confirmTitle: '',
            confirmMessage: '',
            confirmLabel: 'Ya, Lanjutkan',
            confirmFormId: '',
            notifUnread: {{ (int) ($navNotifikasi ?? 0) }},
            notifToast: null,
            notifLastSeenId: 0,
            notifReadUrlTemplate: @js(route('mahasiswa.notifications.read', ['notification' => '__NOTIF_ID__'], false)),
            notifPollingTimer: null,
            punyaSesiAktif: {{ ($navPeminjamanAktif ?? 0) > 0 ? 'true' : 'false' }},
            onVisibilityChange: null,

            init() {
                try {
                    const tersimpan = parseInt(sessionStorage.getItem('smartlab_notif_last_id') || '0', 10);
                    this.notifLastSeenId = isNaN(tersimpan) ? 0 : tersimpan;
                } catch (e) {
                    this.notifLastSeenId = 0;
                }

                window.addEventListener('smartlab:check-status', (event) => {
                    this.pollNotifikasi(event && event.detail ? Boolean(event.detail.force) : false);
                });

                /* Polling awal saat halaman dimuat/baru login untuk menyinkronkan status terbaru. */
                if (!document.hidden) {
                    this.pollNotifikasi(true);
                }

                /* Setelah itu hanya polling berkala bila pengguna memiliki sesi aktif/disetujui. */
                this.notifPollingTimer = setInterval(() => {
                    if (this.punyaSesiAktif && !document.hidden) {
                        this.pollNotifikasi(false);
                    }
                }, 60000);

                this.onVisibilityChange = () => {
                    if (!document.hidden && this.punyaSesiAktif) {
                        this.pollNotifikasi(false);
                    }
                };
                document.addEventListener('visibilitychange', this.onVisibilityChange);
            },

            destroy() {
                if (this.notifPollingTimer) {
                    clearInterval(this.notifPollingTimer);
                }

                if (this.onVisibilityChange) {
                    document.removeEventListener('visibilitychange', this.onVisibilityChange);
                }
            },

            async pollNotifikasi(force) {
                if (!force && (!this.punyaSesiAktif || document.hidden)) {
                    return;
                }

                try {
                    const response = await fetch(@js(route('mahasiswa.peminjaman.checkStatus')), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });

                    if (!response.ok) {
                        return;
                    }

                    const data = await response.json();

                    if (typeof data.unread_count === 'number') {
                        this.notifUnread = data.unread_count;
                    }

                    if (Array.isArray(data.aktif) && data.aktif.length > 0) {
                        this.punyaSesiAktif = true;
                    }

                    const daftar = Array.isArray(data.pengingat) ? data.pengingat : [];

                    if (daftar.length === 0) {
                        this.notifToast = null;

                        return;
                    }

                    const terbaru = daftar[0];
                    const id = Number(terbaru.id) || 0;

                    if (id > 0 && !terbaru.dibaca && id !== this.notifLastSeenId) {
                        this.notifToast = {
                            id: id,
                            judul: terbaru.judul || 'Pengingat Peminjaman',
                            pesan: terbaru.pesan || '',
                            tautan: terbaru.tautan || @js(route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false)),
                            tone: (terbaru.judul || '').indexOf('Hampir') !== -1 ? 'warning' : 'danger'
                        };
                        this.notifLastSeenId = id;

                        try {
                            sessionStorage.setItem('smartlab_notif_last_id', String(id));
                        } catch (e) {}
                    }
                } catch (error) {
                    /* Abaikan kegagalan jaringan sesaat; polling berikutnya mencoba lagi. */
                }
            },

            closeNotifToast() {
                const toast = this.notifToast;

                this.notifToast = null;

                if (toast && toast.id) {
                    this.tandaiNotifSudahDibaca(toast.id);
                }
            },

            async tandaiNotifSudahDibaca(id) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const url = this.notifReadUrlTemplate.replace('__NOTIF_ID__', encodeURIComponent(String(id)));

                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        keepalive: true,
                        body: JSON.stringify({})
                    });

                    if (response.ok && this.notifUnread > 0) {
                        this.notifUnread -= 1;
                    }
                } catch (error) {
                    /* State lokal tetap ditutup; polling berikutnya menyaring notifikasi yang sudah dibaca. */
                }
            },

            openConfirm(detail) {
                const data = detail || {};

                this.confirmTone = data.tone === 'danger' ? 'danger' : 'primary';
                this.confirmIcon = data.icon || (this.confirmTone === 'danger' ? 'alert' : 'check');
                this.confirmTitle = data.title || 'Konfirmasi Tindakan';
                this.confirmMessage = data.message || '';
                this.confirmLabel = data.confirmLabel || 'Ya, Lanjutkan';
                this.confirmFormId = data.formId || '';
                this.confirmOpen = true;

                this.$nextTick(() => {
                    if (this.$refs.confirmCancel) {
                        this.$refs.confirmCancel.focus();
                    }
                });
            },

            closeConfirm() {
                this.confirmOpen = false;
            },

            submitConfirm() {
                const form = this.confirmFormId ? document.getElementById(this.confirmFormId) : null;

                this.confirmOpen = false;

                if (form) {
                    form.submit();
                }
            }
        };
    };
</script>

<div x-data="smartlabMahasiswaLayout()"
     class="w-full max-w-full overflow-x-hidden"
     @keydown.escape.window="closeConfirm()"
     @open-confirm.window="openConfirm($event.detail)">

    {{-- ================= Desktop Top Navbar ================= --}}
    <header class="sticky top-0 z-30 hidden border-b border-[#e2e8f0] bg-white/95 backdrop-blur lg:block">
        <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-6">
            <div class="flex items-center gap-4 xl:gap-8">
                <a href="{{ route('home') }}"
                   class="flex shrink-0 items-center rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1e40af]/25"
                   aria-label="SmartLab — Beranda">
                    <x-smartlab-logo size="md" />
                </a>

                <nav class="flex items-center gap-0.5 xl:gap-1">
                    @foreach (array_slice($menu, 0, 4) as $item)
                        @php $aktif = request()->routeIs($item['pattern']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="shrink-0 rounded-xl px-2.5 py-2 text-[13px] font-semibold transition xl:px-3
                           {{ $aktif ? 'bg-[#eff6ff] text-[#1e40af]' : 'text-[#64748b] hover:bg-[#f1f5f9] hover:text-[#0f2e6b]' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="flex shrink-0 items-center gap-2 xl:gap-2.5">
                <a href="{{ route('mahasiswa.scan.index') }}"
                   title="Scan QR aset"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#eff6ff] px-3 py-2 text-[12px] font-bold text-[#1e40af] transition hover:bg-[#dbeafe] xl:px-3.5">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
                    </svg>
                    <span class="hidden xl:inline">Scan QR</span>
                </a>

                <a href="{{ route('mahasiswa.notifications.index') }}"
                   class="relative flex h-10 w-10 items-center justify-center rounded-full bg-[#f1f5f9] text-[#475569] transition hover:bg-slate-200"
                   aria-label="Notifikasi">
                    <svg class="h-[19px] w-[19px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-2.1a2 2 0 01-.35-1.13V10a6.25 6.25 0 10-12.5 0v3.77c0 .4-.12.79-.35 1.13L4 17h11zM9.5 20a2.6 2.6 0 005 0" />
                    </svg>
                    <span x-show="notifUnread > 0"
                          x-cloak
                          style="display: none;"
                          class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#dc2626] px-1 text-[9px] font-bold text-white"
                          x-text="notifUnread > 9 ? '9+' : notifUnread"></span>
                </a>

                @php $profilAktif = request()->routeIs('mahasiswa.profile'); @endphp
                <a href="{{ route('mahasiswa.profile') }}"
                   class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-1 transition duration-200 xl:pr-3 {{ $profilAktif ? 'bg-[#eff6ff] ring-1 ring-[#bfdbfe]' : 'bg-[#f8fafc] hover:bg-[#f1f5f9]' }}"
                   @if ($profilAktif) aria-current="page" @endif
                   aria-label="Profil {{ $user->name }}"
                   title="Profil {{ $user->name }}">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#1e40af] text-[13px] font-extrabold text-white shadow-[0_4px_10px_rgba(30,64,175,0.28)]">
                        {{ $inisial }}
                    </span>
                    <span class="hidden max-w-[130px] truncate text-[12px] font-bold text-[#0f2e6b] xl:inline">{{ $user->name }}</span>
                </a>
            </div>
        </div>
    </header>

    {{-- ================= Mobile Header ================= --}}
    <header class="sticky top-0 z-30 border-b border-[#e2e8f0]/80 bg-white/95 backdrop-blur lg:hidden">
        <div class="flex items-center gap-3 px-4 py-3">
            {{-- Avatar inisial pengguna (bukan logo aplikasi) --}}
            <a href="{{ route('mahasiswa.profile') }}"
               class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#1e40af] text-[15px] font-extrabold text-white shadow-[0_4px_10px_rgba(30,64,175,0.28)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1e40af]/30"
               aria-label="Profil {{ $user->name }}"
               title="{{ $user->name }}">
                {{ $inisial }}
            </a>

            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] font-extrabold leading-tight text-[#0f172a]">
                    Halo, {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }} 👋
                </p>
                <p class="truncate text-[11px] font-medium text-[#94a3b8]">
                    {{ now()->locale('id')->translatedFormat('l, d F Y') }}
                </p>
            </div>

            <a href="{{ route('mahasiswa.notifications.index') }}"
               class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#f1f5f9] text-[#475569] transition hover:bg-slate-200"
               aria-label="Notifikasi">
                <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-2.1a2 2 0 01-.35-1.13V10a6.25 6.25 0 10-12.5 0v3.77c0 .4-.12.79-.35 1.13L4 17h11zM9.5 20a2.6 2.6 0 005 0" />
                </svg>
                <span x-show="notifUnread > 0"
                      x-cloak
                      style="display: none;"
                      class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#dc2626] px-1 text-[9px] font-bold text-white"
                      x-text="notifUnread > 9 ? '9+' : notifUnread"></span>
            </a>
        </div>
    </header>

    {{-- ================= Konten ================= --}}
    <main class="mx-auto w-full max-w-full overflow-x-hidden px-4 pb-36 pt-4 md:px-6 md:pt-7 lg:max-w-6xl lg:pb-8">
        @if (session('success'))
            <div class="mb-4 flex items-start gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-[13px] font-medium text-emerald-700">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-[13px] font-medium text-red-700">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-red-700">
                <p class="mb-1 text-[12px] font-bold">Terjadi kesalahan input:</p>
                <ul class="list-inside list-disc space-y-0.5 text-[11px]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- ================= Banner Peringatan Waktu Real-Time ================= --}}
    <div x-show="notifToast"
         x-cloak
         style="display: none;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed left-3 right-3 top-20 z-[65] max-w-[calc(100vw-1.5rem)] sm:left-auto sm:right-5 sm:top-24 sm:w-[360px] sm:max-w-[360px]"
         role="alert"
         aria-live="polite">
        <div class="w-full min-w-0 overflow-hidden rounded-2xl border bg-white shadow-[0_16px_40px_rgba(15,23,42,0.18)]"
             :class="notifToast && notifToast.tone === 'danger' ? 'border-red-200' : 'border-amber-200'">
            <div class="flex w-full min-w-0 items-start gap-2.5 p-3 sm:gap-3 sm:p-3.5"
                 :class="notifToast && notifToast.tone === 'danger' ? 'bg-red-50' : 'bg-amber-50'">
                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                      :class="notifToast && notifToast.tone === 'danger' ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-600'">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <p class="break-words text-[12px] font-extrabold leading-snug text-[#0f172a]"
                       x-text="notifToast ? notifToast.judul : ''"></p>
                    <p class="mt-1 whitespace-normal break-words text-[11px] leading-relaxed text-[#475569]"
                       x-text="notifToast ? notifToast.pesan : ''"></p>
                    <a href="{{ route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false) }}"
                       @click="closeNotifToast()"
                       :href="notifToast && notifToast.tautan ? notifToast.tautan : @js(route('mahasiswa.peminjaman.index', ['status' => 'aktif'], false))"
                       class="mt-2 inline-flex max-w-full items-center gap-1 rounded-lg bg-[#1e40af] px-3 py-1.5 text-[10.5px] font-bold text-white transition hover:bg-[#1d4ed8]">
                        Lihat Sesi Aktif
                    </a>
                </div>

                <button type="button"
                        @click="closeNotifToast()"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/70 text-[#64748b] transition hover:bg-white"
                        aria-label="Tutup pengingat">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- ================= Floating Scan Button (Mobile) ================= --}}
    <a href="{{ route('mahasiswa.scan.index') }}"
       class="fixed bottom-[calc(env(safe-area-inset-bottom,0px)+5.25rem)] right-4 z-30 flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#1e40af] to-[#0f2e6b] text-white shadow-[0_10px_24px_rgba(30,64,175,0.42)] transition active:scale-95 lg:hidden"
       aria-label="Scan QR aset">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
        </svg>
    </a>

    {{-- ================= Bottom Navigation (Mobile) ================= --}}
    <nav class="safe-bottom fixed bottom-0 left-0 right-0 z-30 border-t border-[#e2e8f0] bg-white/95 px-1.5 pt-1.5 backdrop-blur lg:hidden">
        <div class="flex items-start justify-around">
            @foreach ($menu as $item)
                @php $aktif = request()->routeIs($item['pattern']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="relative flex flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 transition
                   {{ $aktif ? 'text-[#1e40af]' : 'text-[#94a3b8]' }}">

                    @if ($item['icon'] === 'home')
                        <svg class="h-[21px] w-[21px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 10.5L12 4l8 6.5V19a1.5 1.5 0 01-1.5 1.5h-4v-6h-5v6h-4A1.5 1.5 0 014 19v-8.5z" />
                        </svg>
                    @elseif ($item['icon'] === 'grid')
                        <svg class="h-[21px] w-[21px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <rect x="4" y="4" width="7" height="7" rx="2" />
                            <rect x="13" y="4" width="7" height="7" rx="2" />
                            <rect x="4" y="13" width="7" height="7" rx="2" />
                            <rect x="13" y="13" width="7" height="7" rx="2" />
                        </svg>
                    @elseif ($item['icon'] === 'clipboard')
                        <svg class="h-[21px] w-[21px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5h6a1.5 1.5 0 011.5 1.5v0A1.5 1.5 0 0115 7.5H9A1.5 1.5 0 017.5 6v0A1.5 1.5 0 019 4.5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 6H6a2 2 0 00-2 2v11a2 2 0 002 2h12a2 2 0 002-2V8a2 2 0 00-2-2h-1.5M9 12h6M9 16h4" />
                        </svg>
                    @elseif ($item['icon'] === 'wrench')
                        <svg class="h-[21px] w-[21px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" />
                        </svg>
                    @else
                        <svg class="h-[21px] w-[21px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="3.4" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 20c0-3.3 3.1-6 7-6s7 2.7 7 6" />
                        </svg>
                    @endif

                    <span class="text-[10px] font-semibold">{{ $item['label'] }}</span>

                    @if ($item['icon'] === 'clipboard' && ($navPeminjamanAktif ?? 0) > 0)
                        <span class="absolute right-1.5 top-0 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#dc2626] px-1 text-[9px] font-bold text-white">
                            {{ $navPeminjamanAktif > 9 ? '9+' : $navPeminjamanAktif }}
                        </span>
                    @endif
                </a>
            @endforeach
        </div>
    </nav>

    {{-- ================= Modal Konfirmasi Global (Alpine.js) ================= --}}
    <div x-show="confirmOpen"
         x-cloak
         style="display: none;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-[#0f172a]/60 p-4 backdrop-blur-sm"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mhs-confirm-title"
         aria-describedby="mhs-confirm-message">

        <div @click.away="closeConfirm()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">

            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full"
                 :class="confirmTone === 'danger' ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-[#1e40af]'">
                <svg x-show="confirmIcon === 'logout'" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <svg x-show="confirmIcon === 'check'" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                </svg>
                <svg x-show="confirmIcon === 'alert' || ! ['logout', 'check'].includes(confirmIcon)" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
            </div>

            <h2 id="mhs-confirm-title" class="mt-4 text-lg font-bold text-[#0f172a]" x-text="confirmTitle"></h2>
            <p id="mhs-confirm-message" class="mt-1.5 text-sm leading-relaxed text-[#64748b]" x-text="confirmMessage"></p>

            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button"
                        x-ref="confirmCancel"
                        @click="closeConfirm()"
                        class="rounded-xl border border-[#e2e8f0] bg-white px-4 py-2.5 text-sm font-semibold text-[#475569] transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    Batal
                </button>
                <button type="button"
                        @click="submitConfirm()"
                        :class="confirmTone === 'danger' ? 'bg-[#dc2626] hover:bg-red-700 focus:ring-red-300' : 'bg-[#1e40af] hover:bg-[#1d4ed8] focus:ring-blue-300'"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition focus:outline-none focus:ring-2">
                    <span x-text="confirmLabel"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.smartlabConfirm = function (options) {
        window.dispatchEvent(new CustomEvent('open-confirm', { detail: options || {} }));
    };
</script>

@stack('scripts')
</body>
</html>
