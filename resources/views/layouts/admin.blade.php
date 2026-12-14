<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SmartLab Laboran — @yield('title', 'Dashboard')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Scripts & Tailwind -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    <style>
        [x-cloak] { display: none !important; }

        /* Ikon Figma dipakai sebagai mask agar warnanya mengikuti `currentColor` */
        .nav-icon {
            background-color: currentColor;
            -webkit-mask-position: center;
            mask-position: center;
            -webkit-mask-repeat: no-repeat;
            mask-repeat: no-repeat;
            -webkit-mask-size: contain;
            mask-size: contain;
        }

        .scrollbar-slim::-webkit-scrollbar { width: 6px; height: 6px; }
        .scrollbar-slim::-webkit-scrollbar-track { background: transparent; }
        .scrollbar-slim::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.5); border-radius: 999px; }

        .safe-bottom { padding-bottom: calc(env(safe-area-inset-bottom, 0px) + 6px); }
    </style>
</head>
<body class="bg-[#f8fafc] text-[#0f172a] antialiased" style="font-family: 'Plus Jakarta Sans', sans-serif;">
@php
    $menu = [
        [
            'route' => 'admin.dashboard',
            'label' => 'Beranda',
            'pattern' => 'admin.dashboard',
            'icon' => 'images/icons/layout.svg',
            'badge' => null,
        ],
        [
            'route' => 'admin.pcs.index',
            'label' => 'Aset',
            'pattern' => 'admin.pcs.*',
            'icon' => 'images/icons/package.svg',
            'badge' => null,
        ],
        [
            'route' => 'admin.peminjamans.index',
            'label' => 'Persetujuan',
            'pattern' => 'admin.peminjamans.*',
            'icon' => 'images/icons/check.svg',
            'badge' => $navMenunggu ?? 0,
        ],
        [
            'route' => 'admin.laporans.index',
            'label' => 'Pemeliharaan',
            'pattern' => 'admin.laporans.*',
            'icon' => 'images/icons/wrench.svg',
            'badge' => $navLaporan ?? 0,
        ],
        [
            'route' => 'admin.users.index',
            'label' => 'Pengguna',
            'pattern' => 'admin.users.*',
            'icon' => 'images/icons/users.svg',
            'badge' => null,
        ],
        [
            'route' => 'admin.notifications.index',
            'label' => 'Notifikasi',
            'pattern' => 'admin.notifications.*',
            'icon' => 'images/icons/bell.svg',
            'badge' => $navNotifikasi ?? 0,
        ],
        [
            'route' => 'admin.profile',
            'label' => 'Profil',
            'pattern' => 'admin.profile*',
            'icon' => 'images/icons/user.svg',
            'badge' => null,
        ],
    ];

    $bottomMenu = [
        ['route' => 'admin.dashboard', 'label' => 'Beranda', 'pattern' => 'admin.dashboard', 'icon' => 'layout'],
        ['route' => 'admin.pcs.index', 'label' => 'Aset', 'pattern' => 'admin.pcs.*', 'icon' => 'package'],
        ['route' => 'admin.peminjamans.index', 'label' => 'Persetujuan', 'pattern' => 'admin.peminjamans.*', 'icon' => 'check'],
        ['route' => 'admin.laporans.index', 'label' => 'Pemeliharaan', 'pattern' => 'admin.laporans.*', 'icon' => 'wrench'],
        ['route' => 'admin.profile', 'label' => 'Profil', 'pattern' => 'admin.profile*', 'icon' => 'user'],
    ];

    $inisial = \Illuminate\Support\Str::upper(
        \Illuminate\Support\Str::substr(Auth::user()->name ?? 'L', 0, 1)
    );
@endphp

<div x-data="{
        sidebarOpen: false,

        /* ------------------------------------------------------------------
         * Modal konfirmasi global (pengganti window.confirm bawaan browser).
         * Dipicu dari halaman mana pun lewat @submit.prevent + $dispatch
         * event 'open-confirm', atau lewat helper window.smartlabConfirm().
         * ------------------------------------------------------------------ */
        confirmOpen: false,
        confirmTone: 'danger',
        confirmIcon: 'alert',
        confirmTitle: '',
        confirmMessage: '',
        confirmLabel: 'Ya, Lanjutkan',
        confirmFormId: '',

        openConfirm(detail) {
            const data = detail || {};

            this.confirmTone = data.tone === 'primary' ? 'primary' : 'danger';
            this.confirmIcon = data.icon || (this.confirmTone === 'primary' ? 'check' : 'alert');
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
            const form = this.confirmFormId
                ? document.getElementById(this.confirmFormId)
                : null;

            this.confirmOpen = false;

            if (form) {
                form.submit();
            }
        }
     }"
     @keydown.escape.window="sidebarOpen = false; closeConfirm()"
     @open-confirm.window="openConfirm($event.detail)"
     class="min-h-screen">

    <!-- Overlay Drawer (Mobile) -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         x-transition.opacity
         class="fixed inset-0 z-40 bg-[#0f172a]/60 backdrop-blur-sm md:hidden"
         aria-hidden="true"></div>

    <!-- Sidebar Kiri -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-[272px] flex-col justify-between overflow-hidden bg-gradient-to-b from-[#0f2e6b] via-[#14357a] to-[#1e40af] text-white shadow-[8px_0_32px_rgba(15,46,107,0.18)] transition-transform duration-300 ease-out md:translate-x-0">

        <div class="flex min-h-0 flex-1 flex-col">
            <!-- Logo SmartLab -->
            <div class="flex h-20 items-center justify-between gap-3 border-b border-white/10 px-6">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-[15px] font-extrabold tracking-tight text-[#1e40af] shadow-[0_4px_12px_rgba(0,0,0,0.18)]">
                        SL
                    </span>
                    <span class="text-lg font-extrabold tracking-tight">
                        Smart<span class="text-[#93c5fd]">Lab</span>
                    </span>
                </a>

                <button type="button" @click="sidebarOpen = false"
                        class="flex h-9 w-9 items-center justify-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white md:hidden"
                        aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Navigasi -->
            <nav class="scrollbar-slim flex-1 space-y-1.5 overflow-y-auto px-4 py-5">
                <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.8px] text-[#93b4e8]">Menu Laboran</p>

                @foreach ($menu as $item)
                    @php $aktif = request()->routeIs($item['pattern']); @endphp
                    <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
                       class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition
                       {{ $aktif ? 'bg-white/15 text-white shadow-[0_2px_10px_rgba(15,23,42,0.25)]' : 'text-[#bcd0ee] hover:bg-white/10 hover:text-white' }}">
                        <span class="nav-icon h-[18px] w-[18px] shrink-0"
                              style="-webkit-mask-image: url('{{ asset($item['icon']) }}'); mask-image: url('{{ asset($item['icon']) }}');"></span>
                        <span class="flex-1">{{ $item['label'] }}</span>

                        @if (($item['badge'] ?? 0) > 0)
                            <span class="rounded-full bg-[#fbbf24] px-2 py-0.5 text-[10px] font-extrabold text-[#78350f]">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach

                <div class="my-3 border-t border-white/10"></div>

                <div class="rounded-xl border border-white/10 bg-white/5 p-3">
                    <p class="text-[10px] font-bold uppercase tracking-[0.8px] text-[#93b4e8]">Status Lab</p>
                    <p class="mt-1.5 flex items-center gap-2 text-[11px] font-medium text-[#dbeafe]">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        Sistem berjalan normal
                    </p>
                </div>
            </nav>
        </div>

        <!-- Profil & Tombol Logout -->
        <div class="border-t border-white/10 p-4">
            <a href="{{ route('admin.profile') }}" class="mb-3 flex items-center gap-3 rounded-xl bg-white/10 p-3 transition hover:bg-white/15">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#1e40af]">
                    {{ $inisial }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ Auth::user()->name }}</p>
                    <p class="truncate text-[11px] text-[#bcd0ee]">NIP: {{ Auth::user()->nim_nip }}</p>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}" id="logout-form"
                  @submit.prevent="$dispatch('open-confirm', {
                      title: 'Keluar dari Sistem?',
                      message: 'Sesi Anda saat ini akan diakhiri. Pastikan seluruh perubahan data telah disimpan.',
                      confirmLabel: 'Ya, Keluar',
                      tone: 'danger',
                      icon: 'logout',
                      formId: 'logout-form'
                  })">
                @csrf
                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-red-500/15 px-3 py-2.5 text-sm font-semibold text-red-100 transition hover:bg-red-500/25 hover:text-white">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Keluar dari Sistem
                </button>
            </form>
        </div>
    </aside>

    <!-- Konten Utama -->
    <div class="flex min-h-screen min-w-0 flex-col md:pl-[272px]">
        <header class="sticky top-0 z-30 border-b border-[#e2e8f0] bg-white/95 backdrop-blur">
            <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:h-20 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <!-- Toggle Drawer (Mobile) -->
                    <button type="button" @click="sidebarOpen = true"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#e2e8f0] bg-white text-[#0f2e6b] transition hover:bg-slate-50 md:hidden"
                            aria-label="Buka menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <p class="hidden text-[10px] font-bold uppercase tracking-[0.8px] text-[#94a3b8] sm:block">
                            SmartLab Control Center
                        </p>
                        <h1 class="truncate text-base font-extrabold leading-tight text-[#0f2e6b] sm:text-lg lg:text-xl">
                            @yield('header', 'Dashboard Laboran')
                        </h1>
                        @hasSection('subheader')
                            <p class="hidden truncate text-[11px] text-[#64748b] sm:block">@yield('subheader')</p>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <span class="hidden rounded-full bg-[#eff6ff] px-3 py-1.5 text-[11px] font-bold text-[#1e40af] lg:inline-flex">
                        Role: Laboran / Staf
                    </span>

                    <a href="{{ route('admin.notifications.index') }}"
                       class="relative flex h-10 w-10 items-center justify-center rounded-full bg-[#f1f5f9] transition hover:bg-slate-200"
                       aria-label="Notifikasi">
                        <img src="{{ asset('images/icons/bell.svg') }}" alt="" width="20" height="20">
                        @if (($navNotifikasi ?? 0) > 0)
                            <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#dc2626] px-1 text-[9px] font-bold text-white">
                                {{ $navNotifikasi > 9 ? '9+' : $navNotifikasi }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('admin.profile') }}"
                       class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-[#0f2e6b] to-[#1e40af] text-sm font-extrabold text-white"
                       aria-label="Profil">
                        {{ $inisial }}
                    </a>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 pb-28 pt-5 sm:px-6 lg:px-8 lg:pb-10 lg:pt-8">
            @if (session('success'))
                <div class="mb-5 flex items-start justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700">
                    <span class="flex items-start gap-2">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ session('success') }}
                    </span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="mb-1 font-semibold">Terjadi kesalahan input:</p>
                    <ul class="list-inside list-disc space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Bottom Navigation (Mobile) -->
        <nav class="safe-bottom fixed bottom-0 left-0 right-0 z-30 border-t border-[#e2e8f0] bg-white/98 px-2 pt-2 backdrop-blur md:hidden">
            <div class="flex items-start justify-around">
                @foreach ($bottomMenu as $item)
                    @php $aktif = request()->routeIs($item['pattern']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="relative flex flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 transition
                       {{ $aktif ? 'text-[#1e40af]' : 'text-[#94a3b8] hover:text-[#1e40af]' }}">
                        <span class="flex h-[22px] w-[22px] items-center justify-center">
                            @switch($item['icon'])
                                @case('layout')
                                    <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 015.5 4h5A1.5 1.5 0 0112 5.5v4A1.5 1.5 0 0110.5 11h-5A1.5 1.5 0 014 9.5v-4zM4 14.5A1.5 1.5 0 015.5 13h5a1.5 1.5 0 011.5 1.5v4A1.5 1.5 0 0110.5 20h-5A1.5 1.5 0 014 18.5v-4zM14 5.5A1.5 1.5 0 0115.5 4h3A1.5 1.5 0 0120 5.5v13a1.5 1.5 0 01-1.5 1.5h-3a1.5 1.5 0 01-1.5-1.5v-13z" />
                                    </svg>
                                    @break
                                @case('package')
                                    <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v10l-7 4-7-4V7l7-4z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 7l7 4 7-4M12 11v10" />
                                    </svg>
                                    @break
                                @case('check')
                                    <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <rect x="4" y="4" width="16" height="16" rx="4" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.3 2.3 4.7-5.1" />
                                    </svg>
                                    @break
                                @case('wrench')
                                    <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" />
                                    </svg>
                                    @break
                                @default
                                    <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <circle cx="12" cy="8" r="3.4" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 20c0-3.3 3.1-6 7-6s7 2.7 7 6" />
                                    </svg>
                            @endswitch
                        </span>
                        <span class="text-[10px] font-semibold">{{ $item['label'] }}</span>

                        @if ($item['route'] === 'admin.peminjamans.index' && ($navMenunggu ?? 0) > 0)
                            <span class="absolute right-2 top-0 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#dc2626] px-1 text-[9px] font-bold text-white">
                                {{ $navMenunggu > 9 ? '9+' : $navMenunggu }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </nav>
    </div>

    {{-- ==================================================================
         Modal Konfirmasi Global (pengganti window.confirm / confirm bawaan)
         Dipakai oleh seluruh halaman Laboran. Referensi desain: frame
         Figma "Popup Keluar" (6157:4149) dan gaya modal admin/pcs/index.
         ================================================================== --}}
    <div x-show="confirmOpen"
         x-cloak
         style="display: none;"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-modal-title"
         aria-describedby="confirm-modal-message">

        <div @click.away="closeConfirm()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl">

            {{-- Lingkaran Ikon --}}
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full"
                 :class="confirmTone === 'primary' ? 'bg-blue-50 text-[#1e40af]' : 'bg-red-50 text-red-600'">

                {{-- Ikon Keluar --}}
                <svg x-show="confirmIcon === 'logout'" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>

                {{-- Ikon Hapus --}}
                <svg x-show="confirmIcon === 'trash'" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V4h6v3m-8 0l1 13h8l1-13" />
                </svg>

                {{-- Ikon Setujui --}}
                <svg x-show="confirmIcon === 'check'" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                </svg>

                {{-- Ikon Peringatan (default) --}}
                <svg x-show="confirmIcon === 'alert'" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
            </div>

            <h2 id="confirm-modal-title" class="mt-4 text-lg font-bold text-slate-900" x-text="confirmTitle"></h2>
            <p id="confirm-modal-message" class="mt-1.5 text-sm leading-relaxed text-slate-500" x-text="confirmMessage"></p>

            <div class="mt-6 grid grid-cols-2 gap-2">
                <button type="button"
                        x-ref="confirmCancel"
                        @click="closeConfirm()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    Batal
                </button>

                <button type="button"
                        @click="submitConfirm()"
                        :class="confirmTone === 'primary' ? 'bg-[#1e40af] hover:bg-[#1d4ed8] focus:ring-blue-300' : 'bg-[#dc2626] hover:bg-red-700 focus:ring-red-300'"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition focus:outline-none focus:ring-2">
                    <span x-text="confirmLabel"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    /**
     * Helper global agar halaman yang tidak berada dalam scope Alpine
     * tetap bisa memanggil modal konfirmasi:
     *   window.smartlabConfirm({ title, message, confirmLabel, tone, icon, formId })
     */
    window.smartlabConfirm = function (options) {
        window.dispatchEvent(new CustomEvent('open-confirm', { detail: options || {} }));
    };
</script>

@stack('scripts')
</body>
</html>
