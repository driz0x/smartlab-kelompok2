@extends('layouts.admin')

@section('title', 'Beranda Laboran')
@section('header', 'Beranda')
@section('subheader', 'Ringkasan operasional laboratorium komputer')

@section('content')
@php
    $totalAset = max($stats['total'], 1);
    $persen = fn ($jumlah) => (int) round(($jumlah / $totalAset) * 100);

    $inisial = function ($nama) {
        return \Illuminate\Support\Str::upper(
            \Illuminate\Support\Str::substr(
                collect(explode(' ', trim((string) $nama)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($kata) => \Illuminate\Support\Str::substr($kata, 0, 1))
                    ->implode(''),
                0,
                2
            )
        );
    };

    $statusChip = [
        'menunggu'   => ['label' => 'Menunggu', 'class' => 'bg-[#fffbeb] text-[#b45309]'],
        'disetujui'  => ['label' => 'Disetujui', 'class' => 'bg-[#eff6ff] text-[#1e40af]'],
        'ditolak'    => ['label' => 'Ditolak', 'class' => 'bg-[#fef2f2] text-[#b91c1c]'],
        'aktif'      => ['label' => 'Aktif', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
        'selesai'    => ['label' => 'Selesai', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-slate-100 text-slate-600'],
    ];
@endphp

<div class="w-full min-w-0 max-w-full space-y-3 overflow-x-hidden lg:space-y-4">

    <!-- Kartu Sapaan -->
    <section class="relative w-full min-w-0 overflow-hidden rounded-[20px] bg-gradient-to-r from-[#0f2e6b] to-[#1e40af] p-[18px] text-white shadow-[0px_10px_28px_rgba(15,46,107,0.22)] sm:p-6">
        <div class="pointer-events-none absolute -right-10 -top-14 h-44 w-44 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-16 right-16 h-36 w-36 rounded-full bg-[#60a5fa]/20 blur-2xl"></div>

        <div class="relative flex w-full min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-bold uppercase tracking-[0.8px] text-[#bfdbfe]">Panel Laboran</p>
                <h2 class="mt-1.5 break-words text-xl font-extrabold leading-tight sm:text-2xl">Halo, {{ Auth::user()->name }}</h2>
                <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-[#dbeafe] sm:text-sm">
                    @if ($stats['menunggu'] > 0 || $stats['laporan'] > 0)
                        Ada <span class="font-bold text-white">{{ $stats['menunggu'] }}</span> pengajuan peminjaman menunggu persetujuan dan
                        <span class="font-bold text-white">{{ $stats['laporan'] }}</span> laporan kerusakan yang perlu ditindaklanjuti.
                    @else
                        Tidak ada pengajuan atau laporan yang menunggu. Seluruh operasional laboratorium sudah tertangani.
                    @endif
                </p>
            </div>

            <div class="flex w-full shrink-0 gap-2 sm:w-auto">
                <a href="{{ route('admin.peminjamans.index') }}"
                   class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-white px-3.5 py-2.5 text-xs font-bold text-[#1e40af] shadow-[0_6px_16px_rgba(15,23,42,0.18)] transition hover:bg-[#eff6ff] sm:w-auto">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="4" y="4" width="16" height="16" rx="4"></rect>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.3 2.3 4.7-5.1"></path>
                    </svg>
                    Tinjau Persetujuan
                </a>
            </div>
        </div>
    </section>

    <!-- 4 Kartu Ringkasan Statistik -->
    <section class="grid w-full min-w-0 grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <!-- Total Aset -->
        <a href="{{ route('admin.pcs.index') }}"
           class="w-full min-w-0 touch-manipulation rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:shadow-[0px_8px_20px_0px_#0f172914]">
            <div class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#eff6ff]">
                <img src="{{ asset('images/icons/package.svg') }}" alt="" width="18" height="18" decoding="async">
            </div>
            <p class="mt-2 text-2xl font-extrabold leading-none text-[#0f172a]">{{ $stats['total'] }}</p>
            <p class="mt-1 break-words text-xs font-medium leading-snug text-[#64748b]">Total Aset</p>
        </a>

        <!-- Sedang Dipinjam -->
        <a href="{{ route('admin.pcs.index', ['status' => 'dipinjam']) }}"
           class="w-full min-w-0 touch-manipulation rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:shadow-[0px_8px_20px_0px_#0f172914]">
            <div class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#ecfdf5]">
                <img src="{{ asset('images/icons/monitor.svg') }}" alt="" width="18" height="18" decoding="async">
            </div>
            <p class="mt-2 text-2xl font-extrabold leading-none text-[#0f172a]">{{ $stats['dipinjam'] }}</p>
            <p class="mt-1 break-words text-xs font-medium leading-snug text-[#64748b]">Sedang Dipinjam</p>
        </a>

        <!-- Menunggu Persetujuan -->
        <a href="{{ route('admin.peminjamans.index') }}"
           class="w-full min-w-0 touch-manipulation rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:shadow-[0px_8px_20px_0px_#0f172914]">
            <div class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#fffbeb]">
                <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="18" height="18" decoding="async">
            </div>
            <p class="mt-2 text-2xl font-extrabold leading-none text-[#0f172a]">{{ $stats['menunggu'] }}</p>
            <p class="mt-1 break-words text-xs font-medium leading-snug text-[#64748b]">Menunggu Persetujuan</p>
        </a>

        <!-- Laporan Kerusakan -->
        <a href="{{ route('admin.laporans.index') }}"
           class="w-full min-w-0 touch-manipulation rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:shadow-[0px_8px_20px_0px_#0f172914]">
            <div class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#fef2f2]">
                <img src="{{ asset('images/icons/alert.svg') }}" alt="" width="18" height="18" decoding="async">
            </div>
            <p class="mt-2 text-2xl font-extrabold leading-none text-[#0f172a]">{{ $stats['laporan'] }}</p>
            <p class="mt-1 break-words text-xs font-medium leading-snug text-[#64748b]">Laporan Kerusakan</p>
        </a>
    </section>

    <!-- Ketersediaan Aset & Pengajuan Terbaru -->
    <section class="grid w-full min-w-0 gap-3 lg:grid-cols-5 lg:gap-4">

        <!-- Ketersediaan Aset -->
        <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] sm:p-5 lg:col-span-2">
            <div class="flex w-full min-w-0 items-center justify-between gap-2">
                <h2 class="min-w-0 text-sm font-bold text-[#0f172a]">Ketersediaan Aset</h2>
                <span class="shrink-0 whitespace-nowrap rounded-full bg-[#eff6ff] px-2.5 py-1 text-[10px] font-bold text-[#1e40af]">
                    {{ $stats['total'] }} Unit
                </span>
            </div>

            <div class="mt-4 flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full bg-[#059669] transition-all duration-500" style="width: {{ $persen($stats['tersedia']) }}%"></div>
                <div class="h-full bg-[#d97706] transition-all duration-500" style="width: {{ $persen($stats['dipinjam']) }}%"></div>
                <div class="h-full bg-[#dc2626] transition-all duration-500" style="width: {{ $persen($stats['maintenance']) }}%"></div>
            </div>

            <dl class="mt-4 space-y-2.5">
                @foreach ([
                    ['label' => 'Tersedia', 'jumlah' => $stats['tersedia'], 'dot' => 'bg-[#059669]'],
                    ['label' => 'Dipinjam', 'jumlah' => $stats['dipinjam'], 'dot' => 'bg-[#d97706]'],
                    ['label' => 'Maintenance', 'jumlah' => $stats['maintenance'], 'dot' => 'bg-[#dc2626]'],
                ] as $item)
                    <div class="flex w-full min-w-0 items-center justify-between gap-2">
                        <dt class="flex min-w-0 items-center gap-2 text-xs font-medium text-[#475569]">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $item['dot'] }}"></span>
                            <span class="min-w-0 break-words">{{ $item['label'] }}</span>
                        </dt>
                        <dd class="shrink-0 whitespace-nowrap text-xs font-bold text-[#0f172a]">
                            {{ $item['jumlah'] }}
                            <span class="ml-1 font-medium text-[#94a3b8]">{{ $persen($item['jumlah']) }}%</span>
                        </dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-4 space-y-2 border-t border-[#e2e8f0] pt-4">
                <div class="flex w-full min-w-0 items-center justify-between gap-2 text-[11px]">
                    <span class="min-w-0 break-words font-medium text-[#64748b]">Peminjaman aktif hari ini</span>
                    <span class="shrink-0 font-bold text-[#0f172a]">{{ $peminjamanAktifHariIni }}</span>
                </div>
                <div class="flex w-full min-w-0 items-center justify-between gap-2 text-[11px]">
                    <span class="min-w-0 break-words font-medium text-[#64748b]">Pengguna terdaftar</span>
                    <span class="shrink-0 font-bold text-[#0f172a]">{{ $totalPengguna }}</span>
                </div>
            </div>
        </div>

        <!-- Pengajuan Terbaru -->
        <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] sm:p-5 lg:col-span-3">
            <div class="mb-3 flex w-full min-w-0 items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-bold text-[#0f172a]">Pengajuan Terbaru</h2>
                    <p class="mt-0.5 break-words text-[11px] text-[#64748b]">Aktivitas peminjaman terakhir dari mahasiswa.</p>
                </div>
                <a href="{{ route('admin.peminjamans.index') }}" class="shrink-0 touch-manipulation whitespace-nowrap text-xs font-semibold text-[#1e40af] hover:underline">Lihat semua</a>
            </div>

            <ul class="space-y-2.5">
                @forelse ($pengajuanTerbaru as $pengajuan)
                    @php
                        $chip = $statusChip[$pengajuan->status] ?? ['label' => ucfirst($pengajuan->status), 'class' => 'bg-slate-100 text-slate-600'];
                    @endphp
                    <li class="w-full min-w-0">
                        <a href="{{ route('admin.peminjamans.index', ['status' => $pengajuan->status, 'search' => $pengajuan->kode_booking]) }}"
                           class="flex w-full min-w-0 touch-manipulation items-center gap-3 rounded-[16px] border border-[#e2e8f0] bg-white p-3 transition hover:border-[#bfdbfe] hover:bg-[#f8fbff]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#eff6ff] text-[13px] font-bold text-[#1e40af]">
                                {{ $inisial($pengajuan->user->name ?? '?') }}
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="break-words text-[13px] font-semibold text-[#0f172a]">
                                    {{ $pengajuan->user->name ?? 'Pengguna dihapus' }}
                                </p>
                                <p class="break-words text-[11px] text-[#64748b]">
                                    {{ $pengajuan->pc->nama_perangkat ?? 'Aset tidak tersedia' }}
                                    &bull;
                                    {{ \Illuminate\Support\Carbon::parse($pengajuan->jam_mulai)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($pengajuan->jam_selesai)->format('H:i') }}
                                </p>
                            </div>

                            <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $chip['class'] }}">
                                {{ $chip['label'] }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="rounded-[16px] border border-dashed border-[#e2e8f0] p-6 text-center text-xs text-[#94a3b8]">
                        Belum ada pengajuan peminjaman.
                    </li>
                @endforelse
            </ul>
        </div>
    </section>

    <!-- Laporan Terbaru & Aktivitas -->
    <section class="grid w-full min-w-0 gap-3 lg:grid-cols-2 lg:gap-4">

        <!-- Laporan Kerusakan Terbaru -->
        <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] sm:p-5">
            <div class="mb-3 flex w-full min-w-0 items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-bold text-[#0f172a]">Laporan Kerusakan Terbaru</h2>
                    <p class="mt-0.5 break-words text-[11px] text-[#64748b]">Tiket pemeliharaan yang masuk dari mahasiswa.</p>
                </div>
                <a href="{{ route('admin.laporans.index') }}" class="shrink-0 touch-manipulation whitespace-nowrap text-xs font-semibold text-[#1e40af] hover:underline">Lihat semua</a>
            </div>

            <ul class="space-y-2.5">
                @forelse ($laporanTerbaru as $laporan)
                    @php
                        $laporanChip = [
                            'menunggu' => ['label' => 'Baru', 'class' => 'bg-[#fffbeb] text-[#b45309]'],
                            'diproses' => ['label' => 'Diproses', 'class' => 'bg-[#eff6ff] text-[#1e40af]'],
                            'selesai'  => ['label' => 'Selesai', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
                        ][$laporan->status] ?? ['label' => ucfirst($laporan->status), 'class' => 'bg-slate-100 text-slate-600'];
                    @endphp
                    <li class="w-full min-w-0">
                        <a href="{{ route('admin.laporans.index', ['status' => $laporan->status]) }}"
                           class="flex w-full min-w-0 touch-manipulation items-start gap-3 rounded-[14px] border border-[#e2e8f0] p-3 transition hover:border-[#fecaca] hover:bg-[#fffafa]">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#fef2f2]">
                                <img src="{{ asset('images/icons/wrench.svg') }}" alt="" width="16" height="16" decoding="async">
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="break-words text-[13px] font-semibold text-[#0f172a]">{{ $laporan->kategori_masalah }}</p>
                                <p class="break-words text-[11px] text-[#64748b]">
                                    {{ $laporan->pc->kode_pc ?? '-' }} &bull; {{ $laporan->user->name ?? 'Pelapor dihapus' }} &bull;
                                    {{ $laporan->created_at->translatedFormat('d M Y') }}
                                </p>
                            </div>
                            <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $laporanChip['class'] }}">
                                {{ $laporanChip['label'] }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="rounded-[16px] border border-dashed border-[#e2e8f0] p-6 text-center text-xs text-[#94a3b8]">
                        Belum ada laporan kerusakan.
                    </li>
                @endforelse
            </ul>
        </div>

        <!-- Aktivitas Terbaru -->
        <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] sm:p-5">
            <div class="mb-3 min-w-0">
                <h2 class="text-sm font-bold text-[#0f172a]">Aktivitas Terbaru</h2>
                <p class="mt-0.5 break-words text-[11px] text-[#64748b]">Jejak audit tindakan laboran dan pengguna.</p>
            </div>

            <ol class="relative space-y-3.5 border-l border-[#e2e8f0] pl-4">
                @forelse ($aktivitasTerbaru as $log)
                    <li class="relative min-w-0">
                        <span class="absolute -left-[22px] top-1 flex h-2.5 w-2.5 rounded-full border-2 border-white bg-[#1e40af]"></span>
                        <p class="break-words text-[12px] font-semibold text-[#0f172a]">
                            {{ \Illuminate\Support\Str::headline($log->aksi) }}
                        </p>
                        <p class="mt-0.5 break-words text-[11px] leading-relaxed text-[#64748b]">{{ $log->keterangan }}</p>
                        <p class="mt-1 break-words text-[10px] font-medium text-[#94a3b8]">
                            {{ $log->user->name ?? 'Sistem' }} &bull; {{ $log->created_at->diffForHumans() }}
                        </p>
                    </li>
                @empty
                    <li class="text-xs text-[#94a3b8]">Belum ada aktivitas tercatat.</li>
                @endforelse
            </ol>
        </div>
    </section>
</div>
@endsection
