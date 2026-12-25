@extends('layouts.mahasiswa')

@section('title', 'Profil Saya')

@section('content')
@php
    $inisial = \Illuminate\Support\Str::upper(
        \Illuminate\Support\Str::substr(trim((string) $user->name), 0, 1)
    );

    $pintasan = [
        ['label' => 'Notifikasi', 'route' => route('mahasiswa.notifications.index'), 'icon' => 'bell', 'ket' => ($navNotifikasi ?? 0).' belum dibaca'],
        ['label' => 'Peminjaman Saya', 'route' => route('mahasiswa.peminjaman.index'), 'icon' => 'clipboard', 'ket' => $statistik['peminjaman'].' total pengajuan'],
        ['label' => 'Katalog Perangkat', 'route' => route('mahasiswa.katalog.index'), 'icon' => 'grid', 'ket' => 'Cari unit tersedia'],
        ['label' => 'Laporan Kerusakan', 'route' => route('mahasiswa.laporan.index'), 'icon' => 'wrench', 'ket' => $statistik['laporan'].' laporan terkirim'],
    ];

    $aksiLabel = [
        'ajukan_peminjaman' => 'Mengajukan peminjaman',
        'batalkan_peminjaman' => 'Membatalkan pengajuan',
        'selesaikan_peminjaman' => 'Menyelesaikan sesi',
        'kirim_laporan' => 'Mengirim laporan kerusakan',
    ];
@endphp

<div class="grid gap-4 pb-28 lg:grid-cols-5 lg:pb-8">
    <div class="space-y-4 lg:col-span-3">
        <!-- Kartu Identitas -->
        <section class="relative overflow-hidden rounded-[20px] bg-gradient-to-r from-[#0f2e6b] to-[#1e40af] p-5 text-white shadow-[0px_10px_28px_rgba(15,46,107,0.22)]">
            <div class="pointer-events-none absolute -right-8 -top-12 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>

            <div class="relative flex items-center gap-4">
                {{-- Avatar inisial pengguna (bukan logo aplikasi) --}}
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#1e40af] text-2xl font-extrabold text-white ring-2 ring-white/70 shadow-[0_6px_18px_rgba(0,0,0,0.2)]"
                      aria-hidden="true">
                    {{ $inisial }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-mono-label text-[9px] font-bold uppercase tracking-[0.8px] text-[#93c5fd]">Mahasiswa</p>
                    <h1 class="break-words text-xl font-extrabold leading-tight">{{ $user->name }}</h1>
                    <p class="break-words text-[11px] text-[#dbeafe]">NIM {{ $user->nim_nip }}</p>
                </div>
            </div>

            <div class="relative mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div class="rounded-[12px] bg-white/10 px-3 py-2 ring-1 ring-white/15">
                    <p class="text-[9px] font-bold uppercase tracking-wide text-[#93c5fd]">Email</p>
                    <p class="break-all text-[11px] font-semibold">{{ $user->email }}</p>
                </div>
                <div class="rounded-[12px] bg-white/10 px-3 py-2 ring-1 ring-white/15">
                    <p class="text-[9px] font-bold uppercase tracking-wide text-[#93c5fd]">Status Akun</p>
                    <p class="text-[11px] font-semibold">Aktif &amp; Terverifikasi</p>
                </div>
            </div>
        </section>

        <!-- Nomor WhatsApp -->
        <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="min-w-0">
                <h2 class="text-[12px] font-bold text-[#0f172a]">Nomor WhatsApp</h2>
                <p class="mt-0.5 break-words text-[10px] text-[#94a3b8]">
                    Isi nomor WhatsApp aktif agar Anda menerima notifikasi persetujuan peminjaman dan laporan kerusakan.
                </p>
            </div>

            <form method="POST" action="{{ route('mahasiswa.profile.update') }}" class="mt-3 flex min-w-0 flex-col gap-2.5 sm:flex-row sm:items-start">
                @csrf
                @method('PATCH')

                <div class="min-w-0 flex-1">
                    <label for="no_whatsapp" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-[#64748b]">
                        Nomor WhatsApp <span class="font-medium normal-case tracking-normal text-[#94a3b8]">(Opsional)</span>
                    </label>
                    <input type="tel" id="no_whatsapp" name="no_whatsapp"
                           value="{{ old('no_whatsapp', $user->no_whatsapp) }}"
                           maxlength="25" autocomplete="tel" placeholder="Contoh: 081234567890"
                           class="w-full min-w-0 rounded-[12px] border-[#e2e8f0] text-[12px] focus:border-[#1e40af] focus:ring-[#1e40af]">
                    @error('no_whatsapp')
                        <p class="mt-1 text-[10.5px] font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="inline-flex w-full shrink-0 touch-manipulation items-center justify-center rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-[11.5px] font-bold text-white transition hover:bg-[#1d4ed8] sm:mt-[22px] sm:w-auto">
                    Simpan Nomor
                </button>
            </form>
        </section>

        <!-- Statistik -->
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['label' => 'Total Peminjaman', 'value' => $statistik['peminjaman'], 'class' => 'text-[#1e40af]'],
                ['label' => 'Sedang Berjalan', 'value' => $statistik['aktif'], 'class' => 'text-[#047857]'],
                ['label' => 'Laporan Terkirim', 'value' => $statistik['laporan'], 'class' => 'text-[#b45309]'],
                ['label' => 'Laporan Selesai', 'value' => $statistik['selesai'], 'class' => 'text-[#0f2e6b]'],
            ] as $stat)
                <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
                    <p class="text-2xl font-extrabold leading-none {{ $stat['class'] }}">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-[10px] font-medium leading-tight text-[#64748b]">{{ $stat['label'] }}</p>
                </div>
            @endforeach
        </section>

        <!-- Pintasan -->
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($pintasan as $item)
                <a href="{{ $item['route'] }}"
                   class="flex min-w-0 items-center gap-2.5 rounded-[14px] border border-[#e2e8f0] bg-white p-3 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:-translate-y-0.5 hover:border-[#bfdbfe]">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#eff6ff] text-[#1e40af]">
                        @if ($item['icon'] === 'bell')
                            <svg class="h-[17px] w-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-2.1a2 2 0 01-.35-1.13V10a6.25 6.25 0 10-12.5 0v3.77c0 .4-.12.79-.35 1.13L4 17h11zM9.5 20a2.6 2.6 0 005 0" /></svg>
                        @elseif ($item['icon'] === 'clipboard')
                            <svg class="h-[17px] w-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 6H6a2 2 0 00-2 2v11a2 2 0 002 2h12a2 2 0 002-2V8a2 2 0 00-2-2h-1.5M9 12h6M9 16h4" /></svg>
                        @elseif ($item['icon'] === 'grid')
                            <svg class="h-[17px] w-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="4" y="4" width="7" height="7" rx="2" /><rect x="13" y="4" width="7" height="7" rx="2" /><rect x="4" y="13" width="7" height="7" rx="2" /><rect x="13" y="13" width="7" height="7" rx="2" /></svg>
                        @else
                            <svg class="h-[17px] w-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" /></svg>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1 break-words">
                        <p class="break-words text-[11.5px] font-bold text-[#0f172a]">{{ $item['label'] }}</p>
                        <p class="break-words text-[9.5px] text-[#94a3b8]">{{ $item['ket'] }}</p>
                    </div>
                </a>
            @endforeach
        </section>

        <!-- Keluar -->
        <section class="rounded-[16px] border border-[#fecaca] bg-[#fef2f2] p-3.5">
            <form method="POST" action="{{ route('logout') }}" id="logout-profil"
                  @submit.prevent="$dispatch('open-confirm', {
                      title: 'Keluar dari Sistem?',
                      message: 'Sesi Anda saat ini akan diakhiri. Pastikan seluruh pengajuan telah tersimpan.',
                      confirmLabel: 'Ya, Keluar',
                      tone: 'danger',
                      icon: 'logout',
                      formId: 'logout-profil'
                  })">
                @csrf
                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-[12px] bg-[#dc2626] px-4 py-3 text-[12px] font-bold text-white transition hover:bg-red-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Keluar dari Sistem
                </button>
            </form>
        </section>
    </div>

    <!-- Log Aktivitas -->
    <aside class="lg:col-span-2">
        <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
            <h2 class="text-[12px] font-bold text-[#0f172a]">Riwayat Aktivitas</h2>
            <p class="text-[10px] text-[#94a3b8]">Jejak pengajuan dan laporan yang Anda buat.</p>

            <div class="mt-3">
                @forelse ($aktivitas as $log)
                    <div class="relative flex min-w-0 gap-3 pb-3.5 last:pb-0">
                        <div class="flex flex-col items-center">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#1e40af]"></span>
                            @if (! $loop->last)
                                <span class="mt-0.5 w-px flex-1 bg-[#e2e8f0]"></span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1 break-words">
                            <p class="break-words text-[11px] font-semibold text-[#0f172a]">{{ $aksiLabel[$log->aksi] ?? \Illuminate\Support\Str::headline($log->aksi) }}</p>
                            <p class="mt-0.5 break-words text-[10px] leading-relaxed text-[#64748b]">{{ $log->keterangan }}</p>
                            <p class="mt-0.5 break-words text-[9px] font-medium text-[#94a3b8]">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-[10.5px] text-[#94a3b8]">Belum ada aktivitas tercatat.</p>
                @endforelse
            </div>
        </div>
    </aside>
</div>
@endsection
