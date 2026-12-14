@extends('layouts.mahasiswa')

@section('title', 'Peminjaman Saya')

@section('content')
@php
    $filterChips = array_merge(
        ['semua' => 'Semua'],
        [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'aktif' => 'Aktif',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ],
    );
@endphp

<div class="space-y-4">
    <section class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-lg font-extrabold text-[#0f172a] md:text-xl">Peminjaman Saya</h1>
            <p class="text-[12px] text-[#64748b]">Pantau status pengajuan dan kelola sesi peminjaman aktif Anda.</p>
        </div>
        <a href="{{ route('mahasiswa.peminjaman.create') }}"
           onclick="event.preventDefault(); smartlabBukaPeminjaman();"
           class="inline-flex items-center justify-center gap-2 rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-[12px] font-bold text-white shadow-[0_8px_20px_rgba(30,64,175,0.22)] transition hover:bg-[#1d4ed8]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
            Ajukan Peminjaman
        </a>
    </section>

    <!-- Filter Status -->
    <section class="scrollbar-slim flex gap-2 overflow-x-auto pb-1">
        @foreach ($filterChips as $value => $label)
            <a href="{{ route('mahasiswa.peminjaman.index', array_filter(['filter' => $value === 'semua' ? null : $value])) }}"
               class="shrink-0 rounded-full px-3.5 py-1.5 text-[11px] font-semibold transition
               {{ $filter === $value ? 'bg-[#1e40af] text-white' : 'bg-white text-[#64748b] ring-1 ring-[#e2e8f0] hover:bg-[#f8fafc]' }}">
                {{ $label }}
                <span class="ml-1 text-[10px] {{ $filter === $value ? 'text-[#bfdbfe]' : 'text-[#94a3b8]' }}">{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </section>

    <!-- Daftar Peminjaman -->
    <section class="grid gap-3 lg:grid-cols-2">
        @forelse ($peminjamans as $peminjaman)
            <article class="flex flex-col rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
                <div class="flex items-start gap-3">
                    <div class="h-12 w-[70px] shrink-0 overflow-hidden rounded-[12px] bg-[#eff6ff]">
                        <img src="{{ $peminjaman->pc?->gambar_url ?? asset(\App\Models\Pc::gambarDefault(null)) }}"
                             alt="Foto {{ $peminjaman->pc->nama_perangkat ?? 'aset laboratorium' }}"
                             class="h-full w-full object-cover" loading="lazy">
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-bold text-[#0f172a]">{{ $peminjaman->pc->nama_perangkat ?? 'Aset dihapus' }}</p>
                        <p class="truncate text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">
                            {{ $peminjaman->pc->kategori ?? 'Aset' }} &bull; {{ $peminjaman->kode_booking }}
                        </p>
                    </div>

                    @include('mahasiswa.partials.status-peminjaman', ['status' => $peminjaman->status])
                </div>

                <div class="mt-3 grid gap-2 rounded-[10px] bg-[#f8fafc] px-3 py-2.5 sm:grid-cols-2">
                    <div class="flex items-start gap-2">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="3.5" y="5" width="17" height="15" rx="2.5" />
                            <path stroke-linecap="round" d="M8 3v4M16 3v4M3.5 10h17" />
                        </svg>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">Tanggal</p>
                            <p class="text-[11px] font-semibold text-[#0f172a]">{{ $peminjaman->tanggal_pinjam->translatedFormat('d M Y') }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="8.5" />
                            <path stroke-linecap="round" d="M12 7.5V12l3 2" />
                        </svg>
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">Waktu</p>
                            <p class="text-[11px] font-semibold text-[#0f172a]">
                                {{ substr($peminjaman->jam_mulai, 0, 5) }}–{{ substr($peminjaman->jam_selesai, 0, 5) }} WIB
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-2 space-y-1.5">
                    <p class="flex items-start gap-1.5 text-[10.5px] text-[#64748b]">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.6 7-11a7 7 0 10-14 0c0 5.4 7 11 7 11z" />
                            <circle cx="12" cy="10" r="2.4" />
                        </svg>
                        {{ $peminjaman->pc?->lokasi_label ?? '-' }}
                    </p>
                    <p class="flex items-start gap-1.5 text-[10.5px] text-[#64748b]">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="3.2" />
                            <path stroke-linecap="round" d="M5.5 20c0-3.2 2.9-5.8 6.5-5.8s6.5 2.6 6.5 5.8" />
                        </svg>
                        Dosen pembimbing: <span class="font-semibold text-[#475569]">{{ $peminjaman->dosen_pembimbing }}</span>
                    </p>
                    <p class="text-[10.5px] leading-relaxed text-[#64748b]">
                        <span class="font-semibold text-[#475569]">Keperluan:</span> {{ $peminjaman->keperluan }}
                    </p>
                </div>

                @if ($peminjaman->status === 'ditolak' && $peminjaman->alasan_penolakan)
                    <div class="mt-2.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-[#b91c1c]">Alasan Penolakan</p>
                        <p class="mt-0.5 text-[10.5px] leading-relaxed text-[#7f1d1d]">{{ $peminjaman->alasan_penolakan }}</p>
                    </div>
                @endif

                <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-[#f1f5f9] pt-3">
                    <span class="inline-flex items-center gap-1 text-[9px] font-medium text-[#94a3b8]">
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6" />
                        </svg>
                        SOP disetujui {{ $peminjaman->sop_disetujui_at?->translatedFormat('d M Y') ?? '—' }}
                    </span>

                    <div class="ml-auto flex gap-2">
                        @if ($peminjaman->bisaDibatalkan())
                            <form action="{{ route('mahasiswa.peminjaman.cancel', $peminjaman) }}" method="POST"
                                  id="batalkan-{{ $peminjaman->id }}"
                                  @submit.prevent="$dispatch('open-confirm', {
                                      title: 'Batalkan Pengajuan?',
                                      message: @js('Pengajuan '.$peminjaman->kode_booking.' akan dibatalkan dan tidak dapat dikembalikan.'),
                                      confirmLabel: 'Ya, Batalkan',
                                      tone: 'danger',
                                      icon: 'alert',
                                      formId: 'batalkan-{{ $peminjaman->id }}'
                                  })">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] font-bold text-[#b91c1c] transition hover:bg-red-100">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
                                    </svg>
                                    Batalkan
                                </button>
                            </form>
                        @endif

                        @if ($peminjaman->bisaDiselesaikan())
                            <form action="{{ route('mahasiswa.peminjaman.complete', $peminjaman) }}" method="POST"
                                  id="selesai-{{ $peminjaman->id }}"
                                  @submit.prevent="$dispatch('open-confirm', {
                                      title: 'Selesaikan Sesi Peminjaman?',
                                      message: @js('Sesi '.$peminjaman->kode_booking.' akan ditandai selesai. Pastikan perangkat sudah dimatikan dan dikembalikan sesuai tempatnya.'),
                                      confirmLabel: 'Ya, Selesai',
                                      tone: 'primary',
                                      icon: 'check',
                                      formId: 'selesai-{{ $peminjaman->id }}'
                                  })">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-[10px] bg-[#1e40af] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6" />
                                    </svg>
                                    Selesaikan Sesi
                                </button>
                            </form>
                        @endif

                        @if ($peminjaman->pc && in_array($peminjaman->status, ['disetujui', 'aktif'], true))
                            <a href="{{ route('mahasiswa.laporan.index', ['pc' => $peminjaman->pc_id]) }}"
                               class="inline-flex items-center gap-1.5 rounded-[10px] bg-[#f1f5f9] px-3 py-2 text-[11px] font-bold text-[#475569] transition hover:bg-slate-200">
                                Lapor Kerusakan
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center lg:col-span-2">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#f1f5f9]">
                    <svg class="h-6 w-6 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5h6A1.5 1.5 0 0116.5 6v0A1.5 1.5 0 0115 7.5H9A1.5 1.5 0 017.5 6v0A1.5 1.5 0 019 4.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 6H6a2 2 0 00-2 2v11a2 2 0 002 2h12a2 2 0 002-2V8a2 2 0 00-2-2h-1.5M9 12h6M9 16h4" />
                    </svg>
                </div>
                <p class="mt-3 text-sm font-semibold text-[#475569]">Belum ada peminjaman pada filter ini</p>
                <p class="mt-1 text-[11px] text-[#94a3b8]">Ajukan peminjaman baru atau ganti filter status di atas.</p>
                <a href="{{ route('mahasiswa.katalog.index') }}"
                   class="mt-3 inline-flex rounded-xl bg-[#1e40af] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                    Buka Katalog
                </a>
            </div>
        @endforelse
    </section>

    @include('mahasiswa.partials.modal-peminjaman')
</div>
@endsection
