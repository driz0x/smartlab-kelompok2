@extends('layouts.mahasiswa')

@section('title', 'Beranda')

@section('content')
@php
    $user = \Illuminate\Support\Facades\Auth::user();

    $kartu = [
        [
            'label' => 'Peminjaman Aktif',
            'value' => $ringkasan['aktif'],
            'ket' => 'Sedang berjalan',
            'bg' => 'bg-[#ecfdf5]',
            'text' => 'text-[#047857]',
            'icon' => 'monitor',
            'route' => route('mahasiswa.peminjaman.index', ['filter' => 'aktif']),
        ],
        [
            'label' => 'Menunggu Persetujuan',
            'value' => $ringkasan['menunggu'],
            'ket' => 'Pengajuan diproses laboran',
            'bg' => 'bg-[#fffbeb]',
            'text' => 'text-[#b45309]',
            'icon' => 'clock',
            'route' => route('mahasiswa.peminjaman.index', ['filter' => 'menunggu']),
        ],
        [
            'label' => 'Aset Tersedia',
            'value' => $aset['tersedia'],
            'ket' => 'Dari '.$aset['total'].' unit aset',
            'bg' => 'bg-[#eff6ff]',
            'text' => 'text-[#1e40af]',
            'icon' => 'package',
            'route' => route('mahasiswa.katalog.index', ['status' => 'tersedia']),
        ],
        [
            'label' => 'Perawatan',
            'value' => $aset['maintenance'],
            'ket' => 'Sedang diperbaiki',
            'bg' => 'bg-[#fef2f2]',
            'text' => 'text-[#b91c1c]',
            'icon' => 'alert',
            'route' => route('mahasiswa.katalog.index', ['status' => 'maintenance']),
        ],
    ];

    $pintasan = [
        ['label' => 'Ajukan Peminjaman', 'desc' => 'Reservasi aset lab', 'route' => route('mahasiswa.peminjaman.create'), 'icon' => 'plus', 'style' => 'bg-[#1e40af] text-white', 'modal' => true],
        ['label' => 'Scan QR Aset', 'desc' => 'Identifikasi aset', 'route' => route('mahasiswa.scan.index'), 'icon' => 'scan', 'style' => 'bg-white text-[#0f2e6b] border border-[#e2e8f0]'],
        ['label' => 'Lapor Kerusakan', 'desc' => 'Kirim tiket', 'route' => route('mahasiswa.laporan.index'), 'icon' => 'wrench', 'style' => 'bg-white text-[#0f2e6b] border border-[#e2e8f0]'],
    ];
@endphp

<div class="w-full max-w-full space-y-4 overflow-x-hidden">

    <!-- Sapaan (Desktop) -->
    <section class="relative hidden w-full max-w-full overflow-hidden rounded-[20px] bg-gradient-to-r from-[#0f2e6b] to-[#1e40af] p-6 text-white shadow-[0px_10px_28px_rgba(15,46,107,0.22)] lg:block">
        <div class="pointer-events-none absolute -right-10 -top-16 h-48 w-48 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-20 right-24 h-40 w-40 rounded-full bg-[#60a5fa]/20 blur-2xl"></div>

        <div class="relative flex min-w-0 flex-wrap items-end justify-between gap-6">
            <div class="min-w-0 flex-1">
                <p class="break-words font-mono-label text-[10px] font-bold uppercase text-[#bfdbfe]">Panel Mahasiswa</p>
                <h1 class="mt-1.5 break-words text-2xl font-extrabold leading-tight">Halo, {{ $user->name }} 👋</h1>
                <p class="mt-1.5 max-w-xl break-words text-[13px] leading-relaxed text-[#dbeafe]">
                    @if ($ringkasan['aktif'] > 0 || $ringkasan['menunggu'] > 0)
                        Anda memiliki <span class="font-bold text-white">{{ $ringkasan['aktif'] }}</span> peminjaman aktif dan
                        <span class="font-bold text-white">{{ $ringkasan['menunggu'] }}</span> pengajuan menunggu persetujuan laboran.
                    @else
                        Belum ada peminjaman aktif. Silakan pilih aset pada katalog atau pindai QR aset untuk memulai.
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 gap-2">
                <a href="{{ route('mahasiswa.peminjaman.create') }}"
                   onclick="event.preventDefault(); smartlabBukaPeminjaman();"
                   class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-[12px] font-bold text-[#1e40af] shadow-[0_6px_16px_rgba(15,23,42,0.18)] transition hover:bg-[#eff6ff]">
                    Ajukan Peminjaman
                </a>
                <a href="{{ route('mahasiswa.scan.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-[12px] font-bold text-white ring-1 ring-white/30 transition hover:bg-white/25">
                    Scan QR Aset
                </a>
            </div>
        </div>
    </section>

    <!-- Pintasan Cepat -->
    <section class="grid w-full max-w-full grid-cols-3 gap-2 sm:gap-2.5">
        @foreach ($pintasan as $aksi)
            <a href="{{ $aksi['route'] }}"
               @if (! empty($aksi['modal'])) onclick="event.preventDefault(); smartlabBukaPeminjaman();" @endif
               class="flex min-w-0 flex-col items-start gap-2 rounded-[16px] p-2.5 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:-translate-y-0.5 hover:shadow-[0px_8px_20px_0px_#0f172914] sm:p-3 {{ $aksi['style'] }}">
                <span class="flex h-8 w-8 items-center justify-center rounded-[10px] {{ $aksi['icon'] === 'plus' ? 'bg-white/15' : 'bg-[#eff6ff]' }}">
                    @if ($aksi['icon'] === 'plus')
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" /></svg>
                    @elseif ($aksi['icon'] === 'scan')
                        <svg class="h-4 w-4 text-[#1e40af]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
                        </svg>
                    @else
                        <svg class="h-4 w-4 text-[#1e40af]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" />
                        </svg>
                    @endif
                </span>
                <span class="min-w-0 leading-tight">
                    <span class="block break-words text-[11.5px] font-bold sm:text-[12px]">{{ $aksi['label'] }}</span>
                    <span class="block break-words text-[10px] {{ $aksi['icon'] === 'plus' ? 'text-[#bfdbfe]' : 'text-[#94a3b8]' }}">{{ $aksi['desc'] }}</span>
                </span>
            </a>
        @endforeach
    </section>

    <!-- Ringkasan -->
    <section class="w-full max-w-full min-w-0">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-1">
            <p class="min-w-0 break-words font-mono-label text-[10px] font-bold uppercase text-[#64748b]">Ringkasan Aset TI</p>
            <p class="shrink-0 text-[11px] font-medium text-[#94a3b8]">Data hari ini</p>
        </div>

        <div class="grid min-w-0 grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($kartu as $item)
                <a href="{{ $item['route'] }}"
                   class="flex min-w-0 max-w-full flex-col gap-2 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:-translate-y-0.5 hover:shadow-[0px_8px_20px_0px_#0f172914]">
                    <div class="flex min-w-0 items-start justify-between gap-2">
                        <p class="min-w-0 flex-1 break-words text-[11px] font-semibold leading-snug text-[#475569]">{{ $item['label'] }}</p>
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[8px] {{ $item['bg'] }} {{ $item['text'] }}">
                            @if ($item['icon'] === 'monitor')
                                <svg class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2" /><path stroke-linecap="round" d="M9 20h6M12 16v4" /></svg>
                            @elseif ($item['icon'] === 'clock')
                                <svg class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5" /><path stroke-linecap="round" d="M12 7.5V12l3 2" /></svg>
                            @elseif ($item['icon'] === 'package')
                                <svg class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v10l-7 4-7-4V7l7-4z" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 7l7 4 7-4M12 11v10" /></svg>
                            @else
                                <svg class="h-[15px] w-[15px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                            @endif
                        </span>
                    </div>

                    <p class="break-words text-[26px] font-extrabold leading-none tracking-tight text-[#0f172a]">{{ $item['value'] }}</p>
                    <p class="break-words text-[10px] leading-tight text-[#94a3b8]">{{ $item['ket'] }}</p>
                </a>
            @endforeach
        </div>
    </section>

    <!-- Peminjaman Aktif & Laporan -->
    <section class="grid w-full max-w-full min-w-0 gap-4 lg:grid-cols-5">
        <div class="min-w-0 lg:col-span-3">
            <div class="mb-2 flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <h2 class="break-words text-sm font-bold text-[#0f172a]">Peminjaman Aktif</h2>
                    <p class="break-words text-[10px] text-[#94a3b8]">Aset laboratorium yang sedang Anda gunakan</p>
                </div>
                <a href="{{ route('mahasiswa.peminjaman.index') }}" class="shrink-0 text-[11px] font-bold text-[#1e40af] hover:underline">Lihat Riwayat</a>
            </div>

            <div class="min-w-0 space-y-2.5">
                @forelse ($peminjamanAktif as $item)
                    @php
                        $timerConfig = [
                            'status' => $item->status,
                            'mulai_ts' => $item->waktuMulaiCarbon()->getTimestamp(),
                            'selesai_ts' => $item->waktuSelesaiCarbon()->getTimestamp(),
                            'durasi_menit' => $item->durasiMenit(),
                            'ambang_menit' => $item->ambangPengingatMenit(),
                            'server_ts' => now(\App\Models\Peminjaman::ZONA_WAKTU)->getTimestamp(),
                            'jam_mulai' => substr($item->jam_mulai, 0, 5),
                            'jam_selesai' => substr($item->jam_selesai, 0, 5),
                        ];
                    @endphp

                    <article x-data="smartlabSesiTimer(@js($timerConfig))"
                             class="w-full max-w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="h-11 w-16 shrink-0 overflow-hidden rounded-[12px] bg-[#eff6ff]">
                                <img src="{{ $item->pc?->gambar_url ?? asset(\App\Models\Pc::gambarDefault(null)) }}"
                                     alt="Foto {{ $item->pc->nama_perangkat ?? 'aset laboratorium' }}"
                                     class="h-full w-full object-cover" loading="lazy" decoding="async">
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="break-words text-[10px] font-bold leading-snug text-[#1e40af]">{{ $item->pc->kode_pc ?? 'ASET' }}</p>
                                <p class="break-words text-[13px] font-bold leading-snug text-[#0f172a]">{{ $item->pc->nama_perangkat ?? 'Aset dihapus' }}</p>
                                <p class="break-words text-[10px] leading-snug text-[#94a3b8]">
                                    {{ $item->pc?->lokasi_label ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-2.5 flex min-w-0 flex-wrap items-start justify-between gap-x-2 gap-y-1.5 border-t border-[#f1f5f9] pt-2.5 sm:border-t-0 sm:pt-0">
                            <div class="flex min-w-0 max-w-full flex-1 flex-col items-start gap-1.5">
                                @if ($item->status === 'aktif')
                                    <span x-show="status === 'aktif'"
                                          x-cloak
                                          style="display: none;"
                                          class="inline-flex max-w-full min-w-0 shrink items-center gap-1.5 whitespace-normal break-words rounded-full px-2.5 py-1 text-left text-[10px] font-bold leading-snug"
                                          :class="kondisi === 'terlambat' ? 'bg-[#fef2f2] text-[#b91c1c]' : (kondisi === 'hampir_habis' ? 'bg-[#fffbeb] text-[#b45309] animate-pulse' : 'bg-[#ecfdf5] text-[#047857]')">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full"
                                              :class="kondisi === 'terlambat' ? 'bg-[#dc2626]' : (kondisi === 'hampir_habis' ? 'bg-[#f59e0b]' : 'bg-[#10b981]')"></span>
                                        <span class="min-w-0 break-words" x-text="badgeAktif"></span>
                                    </span>
                                    <p x-show="kondisi !== 'terlambat'"
                                       x-cloak
                                       style="display: none;"
                                       class="break-words text-[10px] font-semibold text-[#64748b]">
                                        Sisa <span class="font-mono font-bold text-[#0f172a]" x-text="sisaLabel"></span>
                                    </p>
                                @else
                                    @include('mahasiswa.partials.status-peminjaman', ['status' => $item->status])
                                    <p class="w-full max-w-full whitespace-normal break-words text-left text-[10px] font-semibold leading-snug text-[#1e40af]" x-text="statusMulaiLabel"></p>
                                @endif
                            </div>
                        </div>

                        @if ($item->status === 'aktif')
                            <div x-show="kondisi === 'hampir_habis'"
                                 x-cloak
                                 style="display: none;"
                                 class="mt-2.5 w-full max-w-full min-w-0 break-words whitespace-normal rounded-[10px] border border-amber-200 bg-amber-50 px-3 py-2">
                                <p class="break-words text-[10px] font-bold text-amber-700">Waktu Peminjaman Hampir Habis</p>
                                <p class="mt-0.5 w-full max-w-full min-w-0 break-words whitespace-normal text-[10.5px] leading-relaxed text-amber-800">
                                    Sisa <span class="font-bold" x-text="sisaLabel"></span> menuju pukul {{ substr($item->jam_selesai, 0, 5) }} WIB. Segera siapkan pengembalian aset.
                                </p>
                            </div>
                            <div x-show="kondisi === 'terlambat'"
                                 x-cloak
                                 style="display: none;"
                                 class="mt-2.5 w-full max-w-full min-w-0 break-words whitespace-normal rounded-[10px] border border-red-200 bg-red-50 px-3 py-2">
                                <p class="break-words text-[10px] font-bold text-red-700">Waktu Peminjaman Telah Berakhir</p>
                                <p class="mt-0.5 w-full max-w-full min-w-0 break-words whitespace-normal text-[10.5px] leading-relaxed text-red-800">
                                    Sesi melewati batas pukul {{ substr($item->jam_selesai, 0, 5) }} WIB. Segera kembalikan aset dan tekan tombol Selesaikan Sesi.
                                </p>
                            </div>
                        @endif

                        <div class="mt-3 flex min-w-0 flex-wrap items-center justify-between gap-2 border-t border-[#f1f5f9] pt-2.5">
                            <p class="flex min-w-0 flex-1 items-start gap-1.5 break-words text-[11px] font-medium text-[#64748b]">
                                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5" /><path stroke-linecap="round" d="M12 7.5V12l3 2" /></svg>
                                <span class="min-w-0 break-words">
                                    {{ $item->tanggal_pinjam->translatedFormat('d M Y') }} &bull;
                                    {{ substr($item->jam_mulai, 0, 5) }}–{{ substr($item->jam_selesai, 0, 5) }} WIB
                                </span>
                            </p>
                            <span class="max-w-full shrink-0 truncate rounded-full bg-[#ecfdf5] px-2 py-0.5 text-[10px] font-bold text-[#047857]">{{ $item->kode_booking }}</span>
                        </div>
                    </article>
                @empty
                    <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-8 text-center">
                        <p class="text-[13px] font-semibold text-[#475569]">Tidak ada peminjaman aktif</p>
                        <p class="mt-1 text-[11px] text-[#94a3b8]">Ajukan peminjaman baru dari katalog aset laboratorium.</p>
                        <a href="{{ route('mahasiswa.katalog.index') }}"
                           class="mt-3 inline-flex rounded-xl bg-[#1e40af] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                            Buka Katalog
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="min-w-0 lg:col-span-2">
            <div class="mb-2 flex items-start justify-between gap-2">
                <h2 class="min-w-0 break-words text-sm font-bold text-[#0f172a]">Laporan Kerusakan</h2>
                <a href="{{ route('mahasiswa.laporan.index') }}" class="shrink-0 text-[11px] font-bold text-[#1e40af] hover:underline">Kelola</a>
            </div>

            <div class="min-w-0 space-y-2.5">
                @forelse ($laporanTerbaru as $laporan)
                    <article class="w-full max-w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
                        <div class="flex min-w-0 flex-wrap items-start justify-between gap-2">
                            <p class="min-w-0 flex-1 break-words text-[12px] font-bold text-[#0f172a]">{{ $laporan->kategori_masalah }}</p>
                            @include('mahasiswa.partials.status-laporan', ['status' => $laporan->status])
                        </div>
                        <p class="mt-1 line-clamp-2 break-words text-[11px] leading-relaxed text-[#64748b]">{{ $laporan->deskripsi }}</p>
                        <p class="mt-2 break-words text-[10px] font-medium text-[#94a3b8]">
                            {{ $laporan->pc->kode_pc ?? 'Aset dihapus' }} &bull; {{ $laporan->created_at->translatedFormat('d M Y') }}
                        </p>
                    </article>
                @empty
                    <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-6 text-center">
                        <p class="text-[12px] font-semibold text-[#475569]">Belum ada laporan</p>
                        <p class="mt-1 text-[11px] text-[#94a3b8]">Laporkan kerusakan agar laboran dapat menindaklanjuti.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- Aktivitas Peminjaman Terbaru -->
    <section class="w-full max-w-full min-w-0 overflow-hidden rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
        <div class="mb-3 flex items-start justify-between gap-2">
            <h2 class="min-w-0 break-words text-sm font-bold text-[#0f172a]">Aktivitas Peminjaman Terbaru</h2>
            <a href="{{ route('mahasiswa.peminjaman.index') }}" class="shrink-0 text-[11px] font-bold text-[#1e40af] hover:underline">Semua</a>
        </div>

        <div class="min-w-0 divide-y divide-[#f1f5f9]">
            @forelse ($peminjamanTerbaru as $item)
                <div class="flex min-w-0 items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#f1f5f9] text-[10px] font-extrabold text-[#475569]">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($item->pc->kode_pc ?? 'AS', 0, 2)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[12px] font-semibold text-[#0f172a]">
                            {{ $item->pc->nama_perangkat ?? 'Perangkat dihapus' }}
                        </p>
                        <p class="truncate text-[10px] text-[#94a3b8]">
                            {{ $item->kode_booking }} &bull; {{ $item->tanggal_pinjam->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    @include('mahasiswa.partials.status-peminjaman', ['status' => $item->status])
                </div>
            @empty
                <p class="py-3 text-center text-[11px] text-[#94a3b8]">Belum ada riwayat peminjaman.</p>
            @endforelse
        </div>
    </section>

    @include('mahasiswa.partials.modal-peminjaman')
</div>
@endsection
