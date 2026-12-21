@extends('layouts.mahasiswa')

@section('title', 'Katalog Aset Laboratorium')

@section('content')
@php
    $statusChip = [
        'tersedia'    => ['label' => 'Tersedia', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
        'dipinjam'    => ['label' => 'Digunakan', 'class' => 'bg-[#eff6ff] text-[#1e40af]'],
        'maintenance' => ['label' => 'Pemeliharaan', 'class' => 'bg-[#fef2f2] text-[#b91c1c]'],
    ];

    $kategoriAktif = (string) request('kategori', '');
    $kategoriChips = ['' => 'Semua'] + array_combine(\App\Models\Pc::KATEGORI, \App\Models\Pc::KATEGORI);
@endphp

<div class="space-y-4">
    <section class="flex flex-col gap-1">
        <h1 class="text-lg font-extrabold text-[#0f172a] md:text-xl">Katalog Aset Laboratorium</h1>
        <p class="text-[12px] text-[#64748b]">Telusuri aset lab yang tersedia, lihat detailnya, atau ajukan peminjaman langsung dari kartu aset.</p>
    </section>

    <!-- Pencarian & Filter -->
    <section class="rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
        <form method="GET" action="{{ route('mahasiswa.katalog.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="flex flex-1 items-center gap-2 rounded-[12px] border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5">
                <svg class="h-[18px] w-[18px] shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5" />
                </svg>
                <input type="search" name="search" value="{{ request('search') }}"
                       placeholder="Cari aset, kategori, spesifikasi, atau lokasi…"
                       class="w-full border-0 bg-transparent p-0 text-[12px] text-[#0f172a] placeholder:text-[#94a3b8] focus:ring-0">
            </div>

            @if (request('kategori'))
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
            @endif

            <select name="status" onchange="this.form.submit()"
                    class="rounded-[12px] border-[#e2e8f0] py-2.5 text-[12px] font-semibold text-[#475569] focus:border-[#1e40af] focus:ring-[#1e40af]">
                <option value="">Semua Status</option>
                @foreach (['tersedia' => 'Tersedia', 'dipinjam' => 'Digunakan', 'maintenance' => 'Pemeliharaan'] as $value => $label)
                    <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit"
                        class="flex-1 rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-[12px] font-semibold text-white transition hover:bg-[#1d4ed8] sm:flex-none">
                    Cari
                </button>
                @if (request()->filled('search') || request()->filled('kategori') || request()->filled('status'))
                    <a href="{{ route('mahasiswa.katalog.index') }}"
                       class="rounded-[12px] bg-[#f1f5f9] px-4 py-2.5 text-[12px] font-semibold text-[#475569] transition hover:bg-slate-200">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="scrollbar-slim mt-3 flex gap-2 overflow-x-auto pb-1">
            @foreach ($kategoriChips as $value => $label)
                <a href="{{ route('mahasiswa.katalog.index', array_filter(['search' => request('search'), 'status' => request('status'), 'kategori' => $value])) }}"
                   class="shrink-0 rounded-full px-3 py-1.5 text-[11px] font-semibold transition
                   {{ $kategoriAktif === $value ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </section>

    <!-- Ringkasan Ketersediaan -->
    <section class="grid grid-cols-4 gap-2">
        @foreach ([
            ['label' => 'Total', 'value' => $counts['total'], 'color' => 'text-[#0f172a]'],
            ['label' => 'Tersedia', 'value' => $counts['tersedia'], 'color' => 'text-[#047857]'],
            ['label' => 'Digunakan', 'value' => $counts['dipinjam'], 'color' => 'text-[#1e40af]'],
            ['label' => 'Perawatan', 'value' => $counts['maintenance'], 'color' => 'text-[#b91c1c]'],
        ] as $stat)
            <div class="rounded-[12px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-center shadow-[0px_2px_8px_0px_#0f17290f]">
                <p class="text-lg font-extrabold leading-none {{ $stat['color'] }}">{{ $stat['value'] }}</p>
                <p class="mt-1 text-[9px] font-semibold uppercase tracking-wide text-[#94a3b8]">{{ $stat['label'] }}</p>
            </div>
        @endforeach
    </section>

    <!-- Daftar Perangkat -->
    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($pcs as $pc)
            @php
                $chip = $statusChip[$pc->status] ?? ['label' => ucfirst($pc->status), 'class' => 'bg-slate-100 text-slate-600'];
            @endphp

            <article class="group flex flex-col overflow-hidden rounded-[16px] border border-[#e2e8f0] bg-white shadow-[0px_2px_8px_0px_#0f17290f] transition hover:-translate-y-0.5 hover:border-[#bfdbfe] hover:shadow-[0px_8px_20px_0px_#0f172914]">
                <div class="relative aspect-video w-full overflow-hidden bg-[#f1f5f9]">
                    <img src="{{ $pc->gambar_url }}" alt="Foto {{ $pc->nama_perangkat }}"
                         class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]" loading="lazy" decoding="async">
                    <span class="absolute left-3 top-3 rounded-full px-2 py-0.5 text-[9px] font-bold shadow-sm {{ $chip['class'] }}">{{ $chip['label'] }}</span>
                </div>

                <div class="px-4 pt-3">
                    <p class="truncate text-[13px] font-bold leading-tight text-[#0f172a]">{{ $pc->nama_perangkat }}</p>
                    <p class="mt-0.5 truncate text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">
                        {{ $pc->kategori }} &bull; {{ $pc->kode_pc }}
                    </p>
                </div>

                <div class="mx-4 mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-[10px] bg-[#f8fafc] px-3 py-2">
                    <span class="inline-flex items-center gap-1 text-[10px] font-medium text-[#64748b]">
                        <svg class="h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.6 7-11a7 7 0 10-14 0c0 5.4 7 11 7 11z" />
                            <circle cx="12" cy="10" r="2.4" />
                        </svg>
                        {{ $pc->lokasi_label }}
                    </span>
                </div>

                @if ($pc->spesifikasi)
                    <p class="mx-4 mt-2 line-clamp-2 text-[10px] leading-relaxed text-[#94a3b8]">{{ $pc->spesifikasi }}</p>
                @endif

                <div class="mt-auto flex gap-2 p-4 pt-3">
                    <a href="{{ route('mahasiswa.katalog.show', $pc) }}"
                       class="flex flex-1 items-center justify-center gap-1.5 rounded-[10px] border border-[#e2e8f0] bg-white px-3 py-2 text-[11px] font-bold text-[#475569] transition hover:bg-[#f8fafc]">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                            <circle cx="12" cy="12" r="2.6" />
                        </svg>
                        Lihat Detail
                    </a>

                    @if ($pc->status === 'tersedia')
                        <button type="button" onclick="smartlabBukaPeminjaman({{ $pc->id }})"
                                class="flex flex-1 items-center justify-center gap-1.5 rounded-[10px] bg-[#1e40af] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 13H7L6 7zM9 7V4h6v3" />
                            </svg>
                            Peminjaman
                        </button>
                    @else
                        <span class="flex flex-1 items-center justify-center rounded-[10px] bg-[#f1f5f9] px-3 py-2 text-[11px] font-bold text-[#94a3b8]">
                            Tidak Tersedia
                        </span>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#f1f5f9]">
                    <svg class="h-6 w-6 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5" />
                    </svg>
                </div>
                <p class="mt-3 text-sm font-semibold text-[#475569]">Tidak ada aset yang cocok</p>
                <p class="mt-1 text-[11px] text-[#94a3b8]">Ubah kata kunci, kategori, atau filter status pencarian Anda.</p>
                <a href="{{ route('mahasiswa.katalog.index') }}"
                   class="mt-3 inline-flex rounded-xl bg-[#1e40af] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8]">
                    Tampilkan Semua
                </a>
            </div>
        @endforelse
    </section>

    <!-- Info SOP -->
    <section class="flex items-start gap-3 rounded-[16px] border border-[#dbeafe] bg-[#eff6ff] p-3.5">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-[#1e40af]">
            <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5.5c0 4.4-3 7.6-7 9.5-4-1.9-7-5.1-7-9.5V6l7-3z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
            </svg>
        </span>
        <div>
            <p class="text-[12px] font-bold text-[#0f2e6b]">Tata Tertib Peminjaman</p>
            <p class="mt-0.5 text-[11px] leading-relaxed text-[#475569]">
                Peminjaman diajukan dengan persetujuan SOP, kemudian diverifikasi laboran sebelum dapat digunakan.
                Konfirmasi ke asisten sebelum penggunaan aset laboratorium.
            </p>
        </div>
    </section>

    @include('mahasiswa.partials.modal-peminjaman')
</div>
@endsection
