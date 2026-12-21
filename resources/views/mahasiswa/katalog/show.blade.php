@extends('layouts.mahasiswa')

@section('title', 'Detail Perangkat & Aset')

@section('content')
@php
    $statusChip = [
        'tersedia'    => ['label' => 'Tersedia', 'class' => 'bg-[#ecfdf5] text-[#047857]', 'dot' => 'bg-[#10b981]'],
        'dipinjam'    => ['label' => 'Sedang Digunakan', 'class' => 'bg-[#eff6ff] text-[#1e40af]', 'dot' => 'bg-[#2563eb]'],
        'maintenance' => ['label' => 'Pemeliharaan', 'class' => 'bg-[#fef2f2] text-[#b91c1c]', 'dot' => 'bg-[#dc2626]'],
    ];

    $chip = $statusChip[$pc->status] ?? ['label' => ucfirst($pc->status), 'class' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400'];

    $aturanSop = [
        'Menggunakan aset laboratorium hanya untuk keperluan akademik dan tidak dipindahkan tanpa izin laboran.',
        'Menjaga kebersihan aset serta tidak mengubah konfigurasi perangkat keras, sistem, maupun jaringan.',
        'Melaporkan kerusakan atau kendala aset kepada laboran sebelum meninggalkan ruang laboratorium.',
        'Menyelesaikan sesi peminjaman sesuai jadwal dan mengembalikan aset pada tempat penyimpanannya.',
    ];
@endphp

<div class="space-y-4">
    <a href="{{ route('mahasiswa.katalog.index') }}"
       class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#64748b] transition hover:text-[#1e40af]">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
        </svg>
        Kembali ke Katalog Aset
    </a>

    <div class="grid gap-4 lg:grid-cols-5">
        <!-- Kolom Detail -->
        <div class="space-y-4 lg:col-span-3">
            <!-- Foto besar aset -->
            <section class="overflow-hidden rounded-[18px] border border-[#e2e8f0] bg-white shadow-[0px_6px_20px_0px_#0f172912]">
                <div class="relative aspect-video w-full overflow-hidden bg-[#f1f5f9]">
                    <img src="{{ $pc->gambar_url }}" alt="Foto {{ $pc->nama_perangkat }}"
                         class="h-full w-full object-cover" decoding="async">
                    <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[9px] font-bold shadow-sm {{ $chip['class'] }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $chip['dot'] }}"></span>
                        {{ $chip['label'] }}
                    </span>
                    <span class="absolute right-3 top-3 rounded-full bg-[#0f172a]/75 px-2.5 py-1 text-[9px] font-bold text-white backdrop-blur">
                        {{ $pc->kategori }}
                    </span>
                </div>
            </section>

            <!-- Identitas aset -->
            <section class="relative overflow-hidden rounded-[18px] bg-gradient-to-br from-[#0f2e6b] to-[#1e40af] p-5 text-white shadow-[0px_10px_28px_rgba(15,46,107,0.22)]">
                <div class="pointer-events-none absolute -right-8 -top-12 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>

                <div class="relative">
                    <p class="text-[10px] font-bold uppercase tracking-[0.8px] text-[#93c5fd]">{{ $pc->kode_pc }}</p>
                    <h1 class="mt-1 text-xl font-extrabold leading-tight sm:text-2xl">{{ $pc->nama_perangkat }}</h1>

                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-[#dbeafe]">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.6 7-11a7 7 0 10-14 0c0 5.4 7 11 7 11z" />
                                <circle cx="12" cy="10" r="2.4" />
                            </svg>
                            Lokasi penyimpanan: {{ $pc->lokasi_label }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Kondisi -->
            <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-[#eff6ff] text-[#1e40af]">
                            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5.5c0 4.4-3 7.6-7 9.5-4-1.9-7-5.1-7-9.5V6l7-3z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-[12px] font-bold text-[#0f172a]">Kondisi Aset</p>
                            <p class="text-[10px] text-[#94a3b8]">
                                {{ $pc->status === 'maintenance' ? 'Sedang ditangani tim pemeliharaan laboran.' : 'Terawat dan siap digunakan untuk kegiatan akademik.' }}
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[9px] font-bold {{ $chip['class'] }}">{{ $chip['label'] }}</span>
                </div>
            </section>

            <!-- Spesifikasi -->
            <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-[12px] font-bold text-[#0f172a]">Spesifikasi &amp; Informasi Aset</h2>
                    <span class="font-mono-label text-[9px] font-bold uppercase text-[#94a3b8]">{{ $pc->kode_pc }}</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    @foreach ([
                        ['label' => 'Kategori', 'value' => $pc->kategori],
                        ['label' => 'Lokasi Lab', 'value' => $pc->lokasi],
                        ['label' => 'Nomor Meja', 'value' => $pc->nomor_meja ?: 'Tanpa meja (portabel)'],
                    ] as $info)
                        <div class="rounded-[10px] bg-[#f8fafc] px-3 py-2.5">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">{{ $info['label'] }}</p>
                            <p class="mt-0.5 truncate text-[11px] font-semibold text-[#0f172a]">{{ $info['value'] }}</p>
                        </div>
                    @endforeach
                </div>

                @if ($pc->spesifikasi)
                    <div class="mt-2.5 rounded-[10px] border border-[#f1f5f9] bg-white px-3 py-2.5">
                        <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">Spesifikasi Lengkap</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-[#475569]">{{ $pc->spesifikasi }}</p>
                    </div>
                @endif
            </section>

            <!-- Jadwal Pemakaian -->
            <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
                <div class="mb-2.5 flex items-center justify-between">
                    <h2 class="text-[12px] font-bold text-[#0f172a]">Jadwal Pemakaian Terdekat</h2>
                    <span class="text-[10px] text-[#94a3b8]">{{ $jadwalAktif->count() }} jadwal</span>
                </div>

                <div class="space-y-2">
                    @forelse ($jadwalAktif as $jadwal)
                        <div class="flex items-center justify-between gap-3 rounded-[10px] bg-[#f8fafc] px-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-semibold text-[#0f172a]">
                                    {{ $jadwal->tanggal_pinjam->translatedFormat('d M Y') }}
                                </p>
                                <p class="truncate text-[10px] text-[#94a3b8]">
                                    {{ substr($jadwal->jam_mulai, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }} WIB
                                </p>
                            </div>
                            @include('mahasiswa.partials.status-peminjaman', ['status' => $jadwal->status])
                        </div>
                    @empty
                        <p class="rounded-[10px] bg-[#f8fafc] px-3 py-3 text-center text-[10px] text-[#94a3b8]">
                            Belum ada jadwal pemakaian mendatang untuk aset ini.
                        </p>
                    @endforelse
                </div>
            </section>

            <!-- Aturan SOP -->
            <section class="rounded-[16px] border border-[#dbeafe] bg-[#eff6ff] p-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-white text-[#1e40af]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5.5c0 4.4-3 7.6-7 9.5-4-1.9-7-5.1-7-9.5V6l7-3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                        </svg>
                    </span>
                    <h2 class="text-[12px] font-bold text-[#0f2e6b]">Aturan SOP Penggunaan Aset Lab</h2>
                </div>

                <ul class="mt-2.5 space-y-1.5 text-[11px] leading-relaxed text-[#475569]">
                    @foreach ($aturanSop as $aturan)
                        <li class="flex gap-2">
                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#1e40af]"></span>
                            {{ $aturan }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <!-- Kolom Aksi -->
        <div class="lg:col-span-2">
            <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] lg:sticky lg:top-24">
                <div class="overflow-hidden rounded-[12px] border border-[#e2e8f0] bg-[#f8fafc]">
                    <img src="{{ $pc->gambar_url }}" alt="Pratinjau {{ $pc->nama_perangkat }}"
                         class="aspect-video w-full object-cover" loading="lazy" decoding="async">
                </div>

                <div class="mt-3">
                    <p class="font-mono-label text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">{{ $pc->kode_pc }}</p>
                    <p class="mt-0.5 text-[14px] font-extrabold leading-tight text-[#0f172a]">{{ $pc->nama_perangkat }}</p>
                    <p class="mt-0.5 text-[11px] text-[#64748b]">{{ $pc->kategori }}</p>
                </div>

                <div class="mt-3 space-y-1.5 rounded-[10px] bg-[#f8fafc] px-3 py-2.5">
                    <p class="flex items-start gap-1.5 text-[10.5px] text-[#475569]">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.6 7-11a7 7 0 10-14 0c0 5.4 7 11 7 11z" />
                            <circle cx="12" cy="10" r="2.4" />
                        </svg>
                        {{ $pc->lokasi_label }}
                    </p>
                    <p class="flex items-start gap-1.5 text-[10.5px] text-[#475569]">
                        <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full {{ $chip['dot'] }}"></span>
                        Status: <span class="font-semibold">{{ $chip['label'] }}</span>
                    </p>
                </div>

                @if ($pc->status === 'tersedia')
                    <button type="button" onclick="smartlabBukaPeminjaman({{ $pc->id }})"
                            class="mt-3 flex w-full items-center justify-center gap-2 rounded-[12px] bg-[#1e40af] px-4 py-3 text-[13px] font-bold text-white shadow-[0_8px_20px_rgba(30,64,175,0.22)] transition hover:bg-[#1d4ed8]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 13H7L6 7zM9 7V4h6v3" />
                        </svg>
                        Ajukan Peminjaman Perangkat Ini
                    </button>

                    <p class="mt-2 text-center text-[10px] leading-relaxed text-[#94a3b8]">
                        Formulir peminjaman terbuka sebagai pop-up. Pengajuan berstatus <span class="font-semibold">menunggu</span> hingga disetujui laboran.
                    </p>
                @else
                    <div class="mt-3 rounded-[12px] border border-[#fecaca] bg-[#fef2f2] p-3 text-center">
                        <p class="text-[12px] font-bold text-[#b91c1c]">Aset Tidak Dapat Diajukan</p>
                        <p class="mt-1 text-[10.5px] leading-relaxed text-[#7f1d1d]">
                            Aset ini sedang {{ $pc->status === 'maintenance' ? 'dalam pemeliharaan laboran' : 'digunakan mahasiswa lain' }}.
                            Silakan pilih unit lain yang tersedia.
                        </p>
                    </div>

                    <a href="{{ route('mahasiswa.katalog.index', ['status' => 'tersedia']) }}"
                       class="mt-2.5 flex w-full items-center justify-center rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                        Lihat Aset Tersedia
                    </a>
                @endif

                <a href="{{ route('mahasiswa.scan.index') }}"
                   class="mt-2 flex w-full items-center justify-center gap-2 rounded-[12px] bg-[#f1f5f9] px-4 py-2.5 text-[11px] font-bold text-[#0f2e6b] transition hover:bg-slate-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
                    </svg>
                    Scan QR Aset Lain
                </a>
            </div>
        </div>
    </div>

    @include('mahasiswa.partials.modal-peminjaman', ['pcModalTerpilih' => $pc])
</div>
@endsection
