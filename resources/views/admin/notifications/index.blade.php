@extends('layouts.admin')

@section('title', 'Notifikasi')
@section('header', 'Notifikasi')
@section('subheader', 'Pemberitahuan aktivitas laboratorium terbaru')

@section('content')
@php
    $tipeStyle = [
        'peminjaman'   => ['bg' => 'bg-[#eff6ff]', 'text' => 'text-[#1e40af]', 'icon' => 'clock.svg'],
        'persetujuan'  => ['bg' => 'bg-[#ecfdf5]', 'text' => 'text-[#047857]', 'icon' => 'check.svg'],
        'penolakan'    => ['bg' => 'bg-[#fef2f2]', 'text' => 'text-[#b91c1c]', 'icon' => 'alert.svg'],
        'pemeliharaan' => ['bg' => 'bg-[#fffbeb]', 'text' => 'text-[#b45309]', 'icon' => 'wrench.svg'],
    ];
@endphp

<div class="mx-auto w-full min-w-0 max-w-3xl overflow-x-hidden">
    <!-- Ringkasan & Aksi Massal -->
    <section class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
        <div class="flex w-full min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="no-scrollbar flex w-full min-w-0 gap-2 overflow-x-auto pb-0.5 sm:w-auto">
                <a href="{{ route('admin.notifications.index', ['filter' => 'semua']) }}"
                   class="shrink-0 touch-manipulation whitespace-nowrap rounded-full px-3 py-1.5 text-[12px] font-semibold transition
                   {{ $filter !== 'belum_dibaca' ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                    Semua ({{ $counts['semua'] }})
                </a>
                <a href="{{ route('admin.notifications.index', ['filter' => 'belum_dibaca']) }}"
                   class="shrink-0 touch-manipulation whitespace-nowrap rounded-full px-3 py-1.5 text-[12px] font-semibold transition
                   {{ $filter === 'belum_dibaca' ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                    Belum Dibaca ({{ $counts['belum_dibaca'] }})
                </a>
            </div>

            @if ($counts['belum_dibaca'] > 0)
                <form action="{{ route('admin.notifications.readAll') }}" method="POST" class="w-full shrink-0 sm:w-auto">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#f1f5f9] px-3.5 py-2 text-[12px] font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5"></path>
                        </svg>
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>
    </section>

    <!-- Daftar Notifikasi -->
    <section class="mt-3 w-full min-w-0 space-y-2.5">
        @forelse ($notifications as $notification)
            @php
                $style = $tipeStyle[$notification->tipe] ?? ['bg' => 'bg-[#f1f5f9]', 'text' => 'text-[#475569]', 'icon' => 'bell.svg'];
                $belumDibaca = is_null($notification->read_at);
            @endphp

            <article class="relative flex w-full min-w-0 items-start gap-3 overflow-hidden rounded-[16px] border p-4 shadow-[0px_2px_8px_0px_#0f17290f] transition
                {{ $belumDibaca ? 'border-[#bfdbfe] bg-[#f8fbff]' : 'border-[#e2e8f0] bg-white' }}">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] {{ $style['bg'] }}">
                    <img src="{{ asset('images/icons/'.$style['icon']) }}" alt="" width="18" height="18" loading="lazy" decoding="async">
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex w-full min-w-0 items-start justify-between gap-2">
                        <p class="min-w-0 break-words text-[13px] font-semibold text-[#0f172a]">{{ $notification->judul }}</p>
                        @if ($belumDibaca)
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#2563eb]"></span>
                        @endif
                    </div>
                    <p class="mt-1 break-words text-[12px] leading-relaxed text-[#475569]">{{ $notification->pesan }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <p class="text-[10px] font-medium text-[#94a3b8]">{{ $notification->created_at->diffForHumans() }}</p>
                        <span class="rounded-full bg-[#f1f5f9] px-2 py-0.5 text-[10px] font-semibold text-[#64748b]">
                            {{ ucfirst($notification->tipe) }}
                        </span>
                    </div>
                </div>

                @if ($belumDibaca)
                    <form action="{{ route('admin.notifications.read', $notification) }}" method="POST" class="shrink-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                title="Tandai sudah dibaca"
                                class="flex h-8 w-8 touch-manipulation items-center justify-center rounded-full bg-white text-[#1e40af] shadow-sm ring-1 ring-[#e2e8f0] transition hover:bg-[#eff6ff]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5"></path>
                            </svg>
                        </button>
                    </form>
                @endif
            </article>
        @empty
            <div class="w-full min-w-0 rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#f1f5f9]">
                    <img src="{{ asset('images/icons/bell.svg') }}" alt="" width="24" height="24" loading="lazy" decoding="async">
                </div>
                <p class="mt-3 text-sm font-semibold text-[#475569]">Belum ada notifikasi</p>
                <p class="mt-1 text-xs text-[#94a3b8]">Pemberitahuan mengenai peminjaman dan pemeliharaan akan muncul di sini.</p>
            </div>
        @endforelse
    </section>
</div>
@endsection
