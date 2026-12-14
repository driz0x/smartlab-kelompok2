@extends('layouts.mahasiswa')

@section('title', 'Notifikasi')

@section('content')
@php
    $tipeStyle = [
        'peminjaman'   => ['bg' => 'bg-[#eff6ff]', 'text' => 'text-[#1e40af]', 'icon' => 'clock'],
        'persetujuan'  => ['bg' => 'bg-[#ecfdf5]', 'text' => 'text-[#047857]', 'icon' => 'check'],
        'penolakan'    => ['bg' => 'bg-[#fef2f2]', 'text' => 'text-[#b91c1c]', 'icon' => 'alert'],
        'pemeliharaan' => ['bg' => 'bg-[#fffbeb]', 'text' => 'text-[#b45309]', 'icon' => 'wrench'],
    ];

    $aksiLabel = [
        'ajukan_peminjaman' => 'Mengajukan peminjaman',
        'batalkan_peminjaman' => 'Membatalkan pengajuan',
        'selesaikan_peminjaman' => 'Menyelesaikan sesi',
        'kirim_laporan' => 'Mengirim laporan kerusakan',
    ];
@endphp

<div class="grid gap-4 lg:grid-cols-5">
    <div class="lg:col-span-3">
        <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex gap-2">
                    <a href="{{ route('mahasiswa.notifications.index', ['filter' => 'semua']) }}"
                       class="rounded-full px-3 py-1.5 text-[11px] font-semibold transition
                       {{ $filter !== 'belum_dibaca' ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                        Semua ({{ $counts['semua'] }})
                    </a>
                    <a href="{{ route('mahasiswa.notifications.index', ['filter' => 'belum_dibaca']) }}"
                       class="rounded-full px-3 py-1.5 text-[11px] font-semibold transition
                       {{ $filter === 'belum_dibaca' ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                        Belum Dibaca ({{ $counts['belum_dibaca'] }})
                    </a>
                </div>

                @if ($counts['belum_dibaca'] > 0)
                    <form action="{{ route('mahasiswa.notifications.readAll') }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#f1f5f9] px-3 py-2 text-[11px] font-semibold text-[#475569] transition hover:bg-slate-200">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                            </svg>
                            Tandai semua dibaca
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <section class="mt-2.5 space-y-2.5">
            @forelse ($notifications as $notification)
                @php
                    $style = $tipeStyle[$notification->tipe] ?? ['bg' => 'bg-[#f1f5f9]', 'text' => 'text-[#475569]', 'icon' => 'bell'];
                    $belumDibaca = is_null($notification->read_at);
                @endphp

                <article class="relative flex items-start gap-3 rounded-[16px] border p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]
                    {{ $belumDibaca ? 'border-[#bfdbfe] bg-[#f8fbff]' : 'border-[#e2e8f0] bg-white' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] {{ $style['bg'] }} {{ $style['text'] }}">
                        @if ($style['icon'] === 'clock')
                            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5" /><path stroke-linecap="round" d="M12 7.5V12l3 2" /></svg>
                        @elseif ($style['icon'] === 'check')
                            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                        @elseif ($style['icon'] === 'alert')
                            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                        @elseif ($style['icon'] === 'wrench')
                            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" /></svg>
                        @else
                            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-2.1a2 2 0 01-.35-1.13V10a6.25 6.25 0 10-12.5 0v3.77c0 .4-.12.79-.35 1.13L4 17h11zM9.5 20a2.6 2.6 0 005 0" /></svg>
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[12.5px] font-bold leading-snug text-[#0f172a]">{{ $notification->judul }}</p>
                            @if ($belumDibaca)
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#2563eb]"></span>
                            @endif
                        </div>
                        <p class="mt-1 text-[11px] leading-relaxed text-[#475569]">{{ $notification->pesan }}</p>

                        <div class="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <p class="text-[9.5px] font-medium text-[#94a3b8]">{{ $notification->created_at->diffForHumans() }}</p>
                            <span class="rounded-full bg-[#f1f5f9] px-2 py-0.5 text-[9px] font-semibold text-[#64748b]">
                                {{ ucfirst($notification->tipe) }}
                            </span>
                        </div>
                    </div>

                    @if ($belumDibaca)
                        <form action="{{ route('mahasiswa.notifications.read', $notification) }}" method="POST" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" title="Tandai sudah dibaca" aria-label="Tandai sudah dibaca"
                                    class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-[#1e40af] shadow-sm ring-1 ring-[#e2e8f0] transition hover:bg-[#eff6ff]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                                </svg>
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#f1f5f9]">
                        <svg class="h-6 w-6 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-2.1a2 2 0 01-.35-1.13V10a6.25 6.25 0 10-12.5 0v3.77c0 .4-.12.79-.35 1.13L4 17h11zM9.5 20a2.6 2.6 0 005 0" />
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-[#475569]">Belum ada notifikasi</p>
                    <p class="mt-1 text-[11px] text-[#94a3b8]">Pembaruan status peminjaman dan pemeliharaan akan muncul di sini.</p>
                </div>
            @endforelse
        </section>
    </div>

    <!-- Log Aktivitas -->
    <aside class="lg:col-span-2">
        <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] lg:sticky lg:top-24">
            <div class="flex items-center justify-between">
                <h2 class="text-[12px] font-bold text-[#0f172a]">Log Aktivitas Saya</h2>
                <span class="text-[9px] font-semibold uppercase tracking-wide text-[#94a3b8]">Terbaru</span>
            </div>

            <div class="mt-3 space-y-0">
                @forelse ($aktivitas as $log)
                    <div class="relative flex gap-3 pb-3 last:pb-0">
                        <div class="flex flex-col items-center">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#1e40af]"></span>
                            @if (! $loop->last)
                                <span class="mt-0.5 w-px flex-1 bg-[#e2e8f0]"></span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold text-[#0f172a]">{{ $aksiLabel[$log->aksi] ?? \Illuminate\Support\Str::headline($log->aksi) }}</p>
                            <p class="mt-0.5 text-[10px] leading-relaxed text-[#64748b]">{{ $log->keterangan }}</p>
                            <p class="mt-0.5 text-[9px] font-medium text-[#94a3b8]">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-3 text-center text-[10.5px] text-[#94a3b8]">Belum ada aktivitas tercatat.</p>
                @endforelse
            </div>
        </div>
    </aside>
</div>
@endsection
