@extends('layouts.admin')

@section('title', 'Profil Laboran')
@section('header', 'Profil')
@section('subheader', 'Kelola informasi akun dan keamanan laboran')

@section('content')
@php
    $inisial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1));
@endphp

<div class="grid w-full min-w-0 max-w-full gap-3 overflow-x-hidden lg:grid-cols-3 lg:gap-4">

    <!-- Kolom Kiri: Identitas & Form -->
    <div class="w-full min-w-0 space-y-3 lg:col-span-2 lg:space-y-4">

        <!-- Kartu Identitas -->
        <section class="relative w-full min-w-0 overflow-hidden rounded-[20px] bg-gradient-to-r from-[#0f2e6b] to-[#1e40af] p-5 text-white shadow-[0px_10px_28px_rgba(15,46,107,0.22)] sm:p-6">
            <div class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full bg-white/10 blur-2xl"></div>

            <div class="relative flex w-full min-w-0 flex-col gap-4 sm:flex-row sm:items-center">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#1e40af] text-2xl font-extrabold text-white ring-2 ring-white/70 shadow-[0_6px_18px_rgba(15,23,42,0.25)]"
                      aria-hidden="true">
                    {{ $inisial }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-[10px] font-bold uppercase tracking-[0.8px] text-[#bfdbfe]">Akun Laboran</p>
                    <h2 class="mt-0.5 break-words text-xl font-extrabold">{{ $user->name }}</h2>
                    <p class="mt-1 break-all text-xs text-[#dbeafe]">{{ $user->email }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span class="max-w-full break-all rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-semibold text-white">
                            NIP: {{ $user->nim_nip }}
                        </span>
                        <span class="rounded-full bg-[#34d399]/20 px-2.5 py-1 text-[10px] font-semibold text-[#a7f3d0]">
                            {{ ucfirst($user->role) }} / Staf
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Statistik Kontribusi -->
        <section class="grid w-full min-w-0 grid-cols-3 gap-2 sm:gap-3">
            <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3 text-center shadow-[0px_2px_8px_0px_#0f17290f] sm:p-3.5">
                <p class="text-2xl font-extrabold text-[#1e40af]">{{ $stats['disetujui'] }}</p>
                <p class="mt-1 break-words text-[10px] font-medium leading-tight text-[#64748b]">Peminjaman<br>disetujui</p>
            </div>
            <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3 text-center shadow-[0px_2px_8px_0px_#0f17290f] sm:p-3.5">
                <p class="text-2xl font-extrabold text-[#047857]">{{ $stats['ditangani'] }}</p>
                <p class="mt-1 break-words text-[10px] font-medium leading-tight text-[#64748b]">Laporan<br>ditangani</p>
            </div>
            <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3 text-center shadow-[0px_2px_8px_0px_#0f17290f] sm:p-3.5">
                <p class="text-2xl font-extrabold text-[#b45309]">{{ $stats['notifikasi'] }}</p>
                <p class="mt-1 break-words text-[10px] font-medium leading-tight text-[#64748b]">Notifikasi<br>belum dibaca</p>
            </div>
        </section>

        <!-- Informasi Akun -->
        <section class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-5 shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="mb-4 min-w-0">
                <h2 class="text-sm font-bold text-[#0f172a]">Informasi Akun</h2>
                <p class="mt-0.5 break-words text-[11px] text-[#64748b]">Perbarui nama, NIP, email institusi, dan nomor WhatsApp yang digunakan untuk notifikasi.</p>
            </div>

            <form action="{{ route('admin.profile.update') }}" method="POST" class="w-full min-w-0 space-y-4">
                @csrf
                @method('PUT')

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-[#475569]">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                </div>

                <div class="grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-semibold text-[#475569]">NIP / ID Staf</label>
                        <input type="text" name="nim_nip" value="{{ old('nim_nip', $user->nim_nip) }}" required
                               class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                    </div>

                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-semibold text-[#475569]">Email Institusi</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                    </div>
                </div>

                <div class="min-w-0">
                    <label for="no_whatsapp" class="mb-1 block text-xs font-semibold text-[#475569]">Nomor WhatsApp <span class="font-normal text-[#94a3b8]">(Opsional)</span></label>
                    <input type="tel" id="no_whatsapp" name="no_whatsapp" value="{{ old('no_whatsapp', $user->no_whatsapp) }}"
                           maxlength="25" autocomplete="tel" placeholder="Contoh: 081234567890"
                           class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                    <p class="mt-1 text-[10.5px] text-[#94a3b8]">Dipakai untuk menerima notifikasi pengajuan peminjaman dan laporan kerusakan.</p>
                    @error('no_whatsapp')
                        <p class="mt-1 text-[10.5px] font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full justify-end">
                    <button type="submit"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#1e40af] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d4ed8] sm:w-auto">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Simpan Informasi
                    </button>
                </div>
            </form>
        </section>

        <!-- Ubah Kata Sandi -->
        <section class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-5 shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="mb-4 min-w-0">
                <h2 class="text-sm font-bold text-[#0f172a]">Ubah Kata Sandi</h2>
                <p class="mt-0.5 break-words text-[11px] text-[#64748b]">Gunakan minimal 8 karakter dan kombinasikan huruf serta angka.</p>
            </div>

            <form action="{{ route('admin.profile.password') }}" method="POST" class="w-full min-w-0 space-y-4">
                @csrf
                @method('PUT')

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-[#475569]">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" required placeholder="••••••••"
                           class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                </div>

                <div class="grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-semibold text-[#475569]">Kata Sandi Baru</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                               class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                    </div>

                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-semibold text-[#475569]">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru"
                               class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
                    </div>
                </div>

                <div class="flex w-full justify-end">
                    <button type="submit"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#0f2e6b] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14357a] sm:w-auto">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="4" y="10" width="16" height="11" rx="2"></rect>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10V7a4 4 0 118 0v3"></path>
                        </svg>
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Kolom Kanan: Riwayat & Logout -->
    <div class="w-full min-w-0 space-y-3 lg:space-y-4">

        <!-- Riwayat Aktivitas -->
        <section class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-5 shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="mb-3 min-w-0">
                <h2 class="text-sm font-bold text-[#0f172a]">Riwayat Aktivitas</h2>
                <p class="mt-0.5 break-words text-[11px] text-[#64748b]">Jejak tindakan akun Anda di SmartLab.</p>
            </div>

            <ol class="relative w-full min-w-0 space-y-4 border-l border-[#e2e8f0] pl-4">
                @forelse ($activityLogs as $log)
                    <li class="relative min-w-0">
                        <span class="absolute -left-[22px] top-1 flex h-2.5 w-2.5 rounded-full border-2 border-white bg-[#1e40af]"></span>
                        <p class="break-words text-[12px] font-semibold text-[#0f172a]">{{ \Illuminate\Support\Str::headline($log->aksi) }}</p>
                        <p class="mt-0.5 break-words text-[11px] leading-relaxed text-[#64748b]">{{ $log->keterangan }}</p>
                        <p class="mt-1 break-words text-[10px] text-[#94a3b8]">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</p>
                    </li>
                @empty
                    <li class="text-xs text-[#94a3b8]">Belum ada aktivitas tercatat.</li>
                @endforelse
            </ol>
        </section>

        <!-- Keamanan / Logout -->
        <section class="w-full min-w-0 rounded-[16px] border border-[#fecaca] bg-white p-5 shadow-[0px_2px_8px_0px_#0f17290f]">
            <h2 class="text-sm font-bold text-[#0f172a]">Sesi Perangkat</h2>
            <p class="mt-1 break-words text-[11px] leading-relaxed text-[#64748b]">
                Keluar dari sistem akan mengakhiri sesi Anda di perangkat ini. Pastikan seluruh pekerjaan telah tersimpan.
            </p>

            <form method="POST" action="{{ route('logout') }}" id="logout-form-profile" class="mt-4 w-full min-w-0"
                  @submit.prevent="$dispatch('open-confirm', {
                      title: 'Keluar dari Sistem?',
                      message: 'Sesi Anda saat ini akan diakhiri. Pastikan seluruh perubahan data telah disimpan.',
                      confirmLabel: 'Ya, Keluar',
                      tone: 'danger',
                      icon: 'logout',
                      formId: 'logout-form-profile'
                  })">
                @csrf
                <button type="submit"
                        class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#fef2f2] px-4 py-2.5 text-sm font-semibold text-[#b91c1c] transition hover:bg-red-100">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    Keluar dari Sistem
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
