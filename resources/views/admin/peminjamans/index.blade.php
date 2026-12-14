@extends('layouts.admin')

@section('title', 'Persetujuan Peminjaman')
@section('header', 'Persetujuan')
@section('subheader', 'Tinjau dan proses pengajuan peminjaman mahasiswa')

@section('content')
@php
    $statusChip = [
        'menunggu'   => ['label' => 'Menunggu', 'class' => 'bg-[#fffbeb] text-[#b45309]'],
        'disetujui'  => ['label' => 'Disetujui', 'class' => 'bg-[#eff6ff] text-[#1e40af]'],
        'ditolak'    => ['label' => 'Ditolak', 'class' => 'bg-[#fef2f2] text-[#b91c1c]'],
        'aktif'      => ['label' => 'Aktif', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
        'selesai'    => ['label' => 'Selesai', 'class' => 'bg-slate-100 text-slate-600'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-slate-100 text-slate-600'],
    ];

    $filterChips = [
        'menunggu'  => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak'   => 'Ditolak',
        'aktif'     => 'Aktif',
        'selesai'   => 'Selesai',
        'semua'     => 'Semua',
    ];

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
@endphp

<div x-data="{
    rejectModal: false,
    submitting: false,
    rejectName: '',
    rejectCode: '',
    rejectUrl: '',
    openReject(item) {
        this.rejectName = item.nama;
        this.rejectCode = item.kode;
        this.rejectUrl = '{{ url('/admin/peminjamans') }}/' + item.id + '/tolak';
        this.rejectModal = true;
    }
}" @keydown.escape.window="rejectModal = false">

    <!-- Filter Status -->
    <section class="scrollbar-slim flex gap-2 overflow-x-auto pb-1">
        @foreach ($filterChips as $key => $label)
            @php
                $jumlah = $counts[$key] ?? 0;
                $aktif = $status === $key;
            @endphp
            <a href="{{ route('admin.peminjamans.index', array_filter(['status' => $key, 'search' => request('search')])) }}"
               class="shrink-0 rounded-full px-3 py-1.5 text-[12px] font-semibold transition
               {{ $aktif ? 'bg-[#1e40af] text-white shadow-[0_4px_12px_rgba(30,64,175,0.28)]' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                {{ $label }} ({{ $jumlah }})
            </a>
        @endforeach
    </section>

    <!-- Pencarian -->
    <section class="mt-3 rounded-[16px] border border-[#e2e8f0] bg-white p-3 shadow-[0px_2px_8px_0px_#0f17290f] lg:mt-4">
        <form method="GET" action="{{ route('admin.peminjamans.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="flex flex-1 items-center gap-2 rounded-[12px] border border-[#e2e8f0] bg-white px-3 py-2.5">
                <svg class="h-[18px] w-[18px] shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"></path>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama peminjam, NIM, kode booking, atau aset"
                       class="w-full border-0 bg-transparent p-0 text-[12px] text-[#0f172a] placeholder:text-[#94a3b8] focus:ring-0">
            </div>

            <button type="submit" class="rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1d4ed8]">
                Cari
            </button>
        </form>
    </section>

    <!-- Daftar Pengajuan -->
    <section class="mt-3 grid gap-3 lg:mt-4 xl:grid-cols-2">
        @forelse ($peminjamans as $peminjaman)
            @php
                $chip = $statusChip[$peminjaman->status] ?? ['label' => ucfirst($peminjaman->status), 'class' => 'bg-slate-100 text-slate-600'];
                $pc = $peminjaman->pc;
                $meja = $pc?->nomor_meja ? ' • Meja '.$pc->nomor_meja : '';
                $rejectPayload = [
                    'id' => $peminjaman->id,
                    'nama' => $peminjaman->user->name ?? 'Pengguna',
                    'kode' => $peminjaman->kode_booking,
                ];
            @endphp

            <article class="flex flex-col gap-[10px] rounded-[16px] border border-[#e2e8f0] bg-white p-[14px] shadow-[0px_2px_8px_0px_#0f17290f]">
                <!-- Peminjam -->
                <div class="flex items-center gap-[10px]">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#eff6ff] text-[13px] font-bold text-[#1e40af]">
                        {{ $inisial($peminjaman->user->name ?? '?') }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14px] font-semibold text-[#0f172a]">
                            {{ $peminjaman->user->name ?? 'Pengguna dihapus' }}
                        </p>
                        <p class="truncate text-[11px] text-[#64748b]">
                            NIM {{ $peminjaman->user->nim_nip ?? '-' }} &bull; {{ $peminjaman->kode_booking }}
                        </p>
                    </div>

                    <span class="shrink-0 rounded-full px-[10px] py-1 text-[10px] font-semibold {{ $chip['class'] }}">
                        {{ $chip['label'] }}
                    </span>
                </div>

                <!-- Detail Alat -->
                <div class="rounded-[12px] bg-[#f1f5f9] p-[10px]">
                    <p class="text-[13px] font-semibold text-[#0f172a]">
                        {{ $pc->nama_perangkat ?? 'Aset tidak tersedia' }}
                    </p>
                    <p class="mt-0.5 text-[11px] leading-relaxed text-[#64748b]">
                        {{ $pc->lokasi ?? '-' }}{{ $meja }}
                        &bull;
                        {{ $peminjaman->tanggal_pinjam?->translatedFormat('D, d M') ?? '-' }}
                        &bull;
                        {{ \Illuminate\Support\Carbon::parse($peminjaman->jam_mulai)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($peminjaman->jam_selesai)->format('H:i') }}
                    </p>
                    <p class="mt-1.5 text-[11px] leading-relaxed text-[#475569]">
                        <span class="font-semibold">Keperluan:</span> {{ $peminjaman->keperluan }}
                    </p>
                    @if ($peminjaman->dosen_pembimbing)
                        <p class="mt-0.5 text-[11px] text-[#64748b]">
                            <span class="font-semibold">Dosen pembimbing:</span> {{ $peminjaman->dosen_pembimbing }}
                        </p>
                    @endif
                </div>

                @if ($peminjaman->status === 'ditolak' && $peminjaman->alasan_penolakan)
                    <div class="rounded-[12px] border border-red-200 bg-[#fef2f2] px-[10px] py-2">
                        <p class="text-[11px] font-semibold text-[#b91c1c]">Alasan penolakan</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-[#7f1d1d]">{{ $peminjaman->alasan_penolakan }}</p>
                    </div>
                @endif

                @if ($peminjaman->reviewed_at)
                    <p class="text-[10px] text-[#94a3b8]">
                        Ditinjau {{ $peminjaman->reviewed_at->diffForHumans() }}
                        @if ($peminjaman->reviewer)
                            oleh {{ $peminjaman->reviewer->name }}
                        @endif
                    </p>
                @endif

                <!-- Tindakan -->
                @if ($peminjaman->status === 'menunggu')
                    <div class="mt-auto flex gap-2">
                        <button type="button"
                                @click='openReject(@json($rejectPayload))'
                                class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-[12px] border border-red-100 bg-[#fef2f2] px-3 py-[11px] text-[13px] font-semibold text-[#b91c1c] transition hover:bg-red-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            Tolak
                        </button>

                        <form action="{{ route('admin.peminjamans.approve', $peminjaman) }}" method="POST" class="flex-1"
                              id="setujui-peminjaman-{{ $peminjaman->id }}"
                              @submit.prevent="$dispatch('open-confirm', {
                                  title: 'Setujui Peminjaman?',
                                  message: @js('Pengajuan '.$peminjaman->kode_booking.' akan disetujui. Jadwal akan divalidasi ulang terhadap bentrok sebelum disimpan.'),
                                  confirmLabel: 'Ya, Setujui',
                                  tone: 'primary',
                                  icon: 'check',
                                  formId: 'setujui-peminjaman-{{ $peminjaman->id }}'
                              })">
                            @csrf
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-[12px] bg-[#1e40af] px-3 py-[11px] text-[13px] font-semibold text-white transition hover:bg-[#1d4ed8]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5"></path>
                                </svg>
                                Setujui
                            </button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="xl:col-span-2 rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center">
                <p class="text-sm font-semibold text-[#475569]">Tidak ada pengajuan pada filter ini</p>
                <p class="mt-1 text-xs text-[#94a3b8]">Pengajuan baru dari mahasiswa akan muncul otomatis di sini.</p>
            </div>
        @endforelse
    </section>

    <!-- Modal Tolak -->
    <div x-show="rejectModal" x-cloak style="display: none;"
         class="fixed inset-0 z-[60] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="rejectModal = false"
             class="w-full rounded-t-3xl bg-white p-5 shadow-2xl sm:max-w-md sm:rounded-3xl sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-extrabold text-[#0f172a]">Tolak Pengajuan</h3>
                    <p class="mt-0.5 text-xs text-[#64748b]">
                        <span x-text="rejectName"></span> &bull; <span x-text="rejectCode"></span>
                    </p>
                </div>
                <button type="button" @click="rejectModal = false"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <form :action="rejectUrl" method="POST" @submit="submitting = true" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-[#475569]">Alasan Penolakan <span class="text-red-500">*</span></label>
                    <textarea name="alasan_penolakan" rows="3" required maxlength="500"
                              placeholder="Contoh: Jadwal bentrok dengan praktikum lain atau perangkat sedang dalam perawatan."
                              class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]"></textarea>
                    <p class="mt-1 text-[10px] text-[#94a3b8]">Alasan akan dikirimkan kepada mahasiswa melalui notifikasi aplikasi.</p>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" @click="rejectModal = false"
                            class="rounded-xl bg-[#f1f5f9] px-4 py-2.5 text-sm font-semibold text-[#475569] transition hover:bg-slate-200">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#b91c1c] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-75">
                        <svg x-show="submitting" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memproses...' : 'Tolak Pengajuan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
