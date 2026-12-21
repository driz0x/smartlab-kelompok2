@extends('layouts.mahasiswa')

@section('title', 'Ajukan Peminjaman Aset')

@section('content')
@php
    $daftarAset = $pcs->map(fn ($aset) => [
        'id' => (string) $aset->id,
        'kode_pc' => $aset->kode_pc,
        'nama_perangkat' => $aset->nama_perangkat,
        'kategori' => $aset->kategori,
        'lokasi' => $aset->lokasi,
        'nomor_meja' => $aset->nomor_meja,
        'gambar_url' => $aset->gambar_url,
    ])->values()->all();
@endphp

<div x-data="peminjamanForm(@js([
        'modal' => false,
        'open' => true,
        'tampilError' => $errors->any(),
        'asetId' => (string) old('pc_id', $pcTerpilih->id ?? ''),
        'setuju' => (bool) old('sop_setuju'),
        'daftarAset' => $daftarAset,
    ]))"
     class="grid gap-4 lg:grid-cols-5">

    <div class="lg:col-span-3">
        <div class="mb-3 flex items-center justify-between">
            <a href="{{ route('mahasiswa.peminjaman.index') }}"
               class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#64748b] transition hover:text-[#1e40af]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                </svg>
                Riwayat Peminjaman
            </a>
        </div>

        <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] sm:p-5">
            <div class="mb-3">
                <h1 class="text-sm font-bold text-[#0f172a]">Formulir Peminjaman Aset Laboratorium</h1>
                <p class="mt-0.5 text-[11px] text-[#64748b]">Pilih aset dari kategori mana pun, lengkapi jadwal, lalu setujui SOP penggunaan.</p>
            </div>

            @include('mahasiswa.partials.form-peminjaman', [
                'mode' => 'page',
                'pcs' => $pcs,
                'aksi' => route('mahasiswa.peminjaman.store'),
                'defaultTanggal' => $defaultTanggal,
            ])
        </div>
    </div>

    <aside class="space-y-3 lg:col-span-2">
        @if ($pcTerpilih)
            <div class="overflow-hidden rounded-[16px] border border-[#dbeafe] bg-[#eff6ff] p-4">
                <p class="font-mono-label text-[9px] font-bold uppercase tracking-wide text-[#1e40af]">Aset Terpilih</p>

                <div class="mt-2 overflow-hidden rounded-[10px] border border-white bg-white">
                    <img src="{{ $pcTerpilih->gambar_url }}" alt="Foto {{ $pcTerpilih->nama_perangkat }}"
                         class="aspect-video w-full object-cover" loading="lazy" decoding="async">
                </div>

                <p class="mt-2 text-[14px] font-extrabold text-[#0f2e6b]">{{ $pcTerpilih->nama_perangkat }}</p>
                <p class="text-[11px] text-[#475569]">{{ $pcTerpilih->kode_pc }} &bull; {{ $pcTerpilih->kategori }}</p>
                <p class="mt-2 text-[11px] text-[#475569]">{{ $pcTerpilih->lokasi_label }}</p>

                @if ($pcTerpilih->spesifikasi)
                    <p class="mt-2 rounded-[10px] bg-white px-3 py-2 text-[10px] leading-relaxed text-[#64748b]">{{ $pcTerpilih->spesifikasi }}</p>
                @endif
            </div>
        @endif

        <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#fffbeb] text-[#b45309]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="8.5" />
                        <path stroke-linecap="round" d="M12 8v4.5M12 16h.01" />
                    </svg>
                </span>
                <p class="text-[12px] font-bold text-[#0f172a]">Alur Pengajuan</p>
            </div>

            <ol class="mt-3 space-y-2.5">
                @foreach ([
                    ['t' => 'Ajukan peminjaman', 'd' => 'Pilih aset, isi jadwal & keperluan, lalu setujui SOP penggunaan.'],
                    ['t' => 'Verifikasi laboran', 'd' => 'Pengajuan berstatus menunggu hingga disetujui laboran.'],
                    ['t' => 'Gunakan aset', 'd' => 'Datang sesuai jadwal, lalu selesaikan sesi setelah selesai.'],
                ] as $index => $langkah)
                    <li class="flex gap-2.5">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#eff6ff] text-[10px] font-extrabold text-[#1e40af]">{{ $index + 1 }}</span>
                        <div>
                            <p class="text-[11px] font-semibold text-[#0f172a]">{{ $langkah['t'] }}</p>
                            <p class="text-[10px] leading-relaxed text-[#94a3b8]">{{ $langkah['d'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f]">
            <p class="text-[11px] font-bold text-[#0f172a]">Butuh identifikasi cepat?</p>
            <p class="mt-1 text-[10px] leading-relaxed text-[#64748b]">Pindai QR pada aset laboratorium untuk memilih unit secara otomatis.</p>
            <a href="{{ route('mahasiswa.scan.index') }}"
               class="mt-2.5 inline-flex w-full items-center justify-center gap-2 rounded-[10px] bg-[#f1f5f9] px-3 py-2 text-[11px] font-bold text-[#0f2e6b] transition hover:bg-slate-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
                </svg>
                Scan QR Aset
            </a>
        </div>
    </aside>

    @include('mahasiswa.partials.peminjaman-script')
</div>
@endsection
