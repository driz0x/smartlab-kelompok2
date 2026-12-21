@extends('layouts.admin')

@section('title', 'Pemeliharaan')
@section('header', 'Pemeliharaan')
@section('subheader', 'Tindak lanjuti laporan kerusakan perangkat laboratorium')

@section('content')
@php
    $prioritas = [
        'Hardware'  => ['label' => 'Prioritas Tinggi', 'class' => 'bg-[#fef2f2] text-[#b91c1c]'],
        'Jaringan'  => ['label' => 'Prioritas Sedang', 'class' => 'bg-[#fffbeb] text-[#b45309]'],
        'Software'  => ['label' => 'Prioritas Rendah', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
    ];

    $statusChip = [
        'menunggu' => ['label' => 'Baru', 'class' => 'bg-[#fffbeb] text-[#b45309]'],
        'diproses' => ['label' => 'Diproses', 'class' => 'bg-[#eff6ff] text-[#1e40af]'],
        'selesai'  => ['label' => 'Selesai', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
    ];

    $filterChips = [
        'menunggu' => 'Baru',
        'diproses' => 'Diproses',
        'selesai'  => 'Selesai',
        'semua'    => 'Semua',
    ];
@endphp

<div x-data="{
    actionModal: false,
    submitting: false,
    actionType: 'proses',
    actionUrl: '',
    actionTitle: '',
    actionCode: '',
    actionName: '',
    actionPhoto: '',
    actionCaption: '',
    photoModal: false,
    photoUrl: '',
    photoCaption: '',
    photoGagal: false,
    openAction(item) {
        this.actionType = item.type;
        this.actionUrl = '{{ url('/admin/laporans') }}/' + item.id + '/' + item.type;
        this.actionTitle = item.type === 'selesai' ? 'Selesaikan Laporan' : 'Proses Laporan';
        this.actionCode = item.kode;
        this.actionName = item.nama;
        this.actionPhoto = item.foto || '';
        this.actionCaption = item.caption || '';
        this.actionModal = true;
    },
    openPhoto(item) {
        this.photoUrl = item.url;
        this.photoCaption = item.caption || '';
        this.photoGagal = false;
        this.photoModal = true;
    }
}" @keydown.escape.window="if (photoModal) { photoModal = false } else { actionModal = false }"
     class="w-full min-w-0 max-w-full overflow-x-hidden">

    <!-- Filter Status -->
    <section class="no-scrollbar -mx-4 flex w-[calc(100%+2rem)] scroll-smooth gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:w-full sm:px-0">
        @foreach ($filterChips as $key => $label)
            @php
                $jumlah = $counts[$key] ?? 0;
                $aktif = $status === $key;
            @endphp
            <a href="{{ route('admin.laporans.index', array_filter(['status' => $key, 'search' => request('search')])) }}"
               class="shrink-0 touch-manipulation whitespace-nowrap rounded-full px-3 py-1.5 text-[12px] font-semibold transition
               {{ $aktif ? 'bg-[#1e40af] text-white shadow-[0_4px_12px_rgba(30,64,175,0.28)]' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                {{ $label }} ({{ $jumlah }})
            </a>
        @endforeach
    </section>

    <!-- Pencarian -->
    <section class="mt-3 w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3 shadow-[0px_2px_8px_0px_#0f17290f] lg:mt-4">
        <form method="GET" action="{{ route('admin.laporans.index') }}" class="flex w-full min-w-0 items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="flex w-full min-w-0 flex-1 items-center gap-2 rounded-[12px] border border-[#e2e8f0] bg-white px-3 py-2.5">
                <svg class="h-[18px] w-[18px] shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"></path>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}"
                       placeholder="Cari laporan, pelapor, atau kode aset"
                       class="w-full min-w-0 border-0 bg-transparent p-0 text-[12px] text-[#0f172a] placeholder:text-[#94a3b8] focus:ring-0">
            </div>

            <button type="submit" class="shrink-0 touch-manipulation rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1d4ed8]">
                Cari
            </button>
        </form>
    </section>

    <!-- Daftar Laporan -->
    <section class="mt-3 grid w-full min-w-0 gap-3 lg:mt-4 xl:grid-cols-2">
        @forelse ($laporans as $laporan)
            @php
                $chip = $statusChip[$laporan->status] ?? ['label' => ucfirst($laporan->status), 'class' => 'bg-slate-100 text-slate-600'];
                $prio = $prioritas[$laporan->kategori_masalah] ?? ['label' => $laporan->kategori_masalah, 'class' => 'bg-[#f1f5f9] text-[#475569]'];
                $pc = $laporan->pc;
                $meja = $pc?->nomor_meja ? ' • Meja '.$pc->nomor_meja : '';
                $fotoUrl = $laporan->foto_bukti_url;
                $fotoCaption = ($pc->kode_pc ?? 'ASET').' • '.$laporan->kategori_masalah;
                $actionProses = ['id' => $laporan->id, 'type' => 'proses', 'kode' => $pc->kode_pc ?? 'ASET', 'nama' => $laporan->kategori_masalah, 'foto' => $fotoUrl, 'caption' => $fotoCaption];
                $actionSelesai = ['id' => $laporan->id, 'type' => 'selesai', 'kode' => $pc->kode_pc ?? 'ASET', 'nama' => $laporan->kategori_masalah, 'foto' => $fotoUrl, 'caption' => $fotoCaption];
            @endphp

            <article class="flex w-full min-w-0 flex-col gap-[10px] overflow-hidden rounded-[16px] border border-[#e2e8f0] bg-white p-[14px] shadow-[0px_2px_8px_0px_#0f17290f]">
                <!-- Atas -->
                <div class="flex w-full min-w-0 items-center justify-between gap-2">
                    <span class="shrink-0 whitespace-nowrap rounded-full px-[10px] py-1 text-[10px] font-semibold {{ $prio['class'] }}">
                        {{ $prio['label'] }}
                    </span>
                    <span class="min-w-0 break-all text-right text-[12px] font-bold text-[#64748b]">{{ $pc->kode_pc ?? 'ASET' }}</span>
                </div>

                <!-- Info -->
                <div class="w-full min-w-0">
                    <div class="flex w-full min-w-0 items-start justify-between gap-2">
                        <h3 class="min-w-0 flex-1 break-words text-[14px] font-semibold leading-snug text-[#0f172a]">{{ $laporan->kategori_masalah }}</h3>
                        <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $chip['class'] }}">
                            {{ $chip['label'] }}
                        </span>
                    </div>
                    <p class="mt-1 break-words text-[11px] text-[#64748b]">
                        {{ $laporan->user->name ?? 'Pelapor dihapus' }}
                        &bull; {{ $laporan->created_at->translatedFormat('d M Y') }}
                        &bull; {{ $pc->lokasi ?? '-' }}{{ $meja }}
                    </p>
                    <p class="mt-2 break-words rounded-[10px] bg-[#f8fafc] px-3 py-2 text-[11px] leading-relaxed text-[#475569]">
                        {{ $laporan->deskripsi }}
                    </p>

                    @if ($laporan->foto_bukti)
                        <div class="mt-2 w-full min-w-0 max-w-full" data-foto-bukti>
                            <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">Foto Bukti</p>
                            <div x-data="{ gagal: false }" class="w-full min-w-0 max-w-full">
                                <button type="button" x-show="! gagal"
                                        @click="openPhoto(@js(['url' => $fotoUrl, 'caption' => $fotoCaption]))"
                                        class="group flex w-full min-w-0 max-w-full touch-manipulation items-center gap-2.5 overflow-hidden rounded-[12px] border border-[#e2e8f0] bg-[#f8fafc] p-2 text-left transition hover:border-[#bfdbfe] hover:bg-[#eff6ff]"
                                        aria-label="Perbesar foto bukti {{ $pc->kode_pc ?? 'aset' }}">
                                    <img src="{{ $fotoUrl }}"
                                         alt="Foto bukti kerusakan {{ $pc->kode_pc ?? 'aset' }}"
                                         loading="lazy" decoding="async"
                                         x-on:error="gagal = true"
                                         class="h-16 w-16 shrink-0 rounded-[9px] object-cover sm:h-20 sm:w-20">
                                    <span class="min-w-0 flex-1">
                                        <span class="block break-words text-[11px] font-semibold text-[#0f172a]">Foto Bukti Kerusakan</span>
                                        <span class="mt-0.5 block text-[10px] font-medium text-[#1e40af]">Klik untuk memperbesar</span>
                                    </span>
                                    <svg class="h-4 w-4 shrink-0 text-[#64748b] transition group-hover:text-[#1e40af]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"></circle>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5M11 8v6M8 11h6"></path>
                                    </svg>
                                </button>
                                <div x-show="gagal" x-cloak style="display: none;"
                                     class="flex w-full min-w-0 max-w-full items-center gap-2 rounded-[12px] border border-dashed border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-[11px] text-[#64748b]">
                                    <svg class="h-4 w-4 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4l16 16M4 8.5A1.5 1.5 0 015.5 7h1.6a1.5 1.5 0 001.2-.6l.9-1.2A1.5 1.5 0 0110.4 4h3.2a1.5 1.5 0 011.2.6l.9 1.2a1.5 1.5 0 001.2.6h1.6A1.5 1.5 0 0120 7.9v9.6a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 17.5V8.5z"></path>
                                    </svg>
                                    <span class="min-w-0 break-words">Foto tidak dapat dimuat</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                @if ($laporan->catatan_laboran)
                    <div class="w-full min-w-0 rounded-[12px] border border-[#bfdbfe] bg-[#eff6ff] px-[10px] py-2">
                        <p class="text-[11px] font-semibold text-[#1e40af]">Catatan laboran</p>
                        <p class="mt-0.5 break-words text-[11px] leading-relaxed text-[#1e3a8a]">{{ $laporan->catatan_laboran }}</p>
                        @if ($laporan->handler)
                            <p class="mt-1 break-words text-[10px] text-[#60a5fa]">Ditangani {{ $laporan->handler->name }}</p>
                        @endif
                    </div>
                @endif

                <!-- Tindakan -->
                @if ($laporan->status === 'menunggu')
                    <div class="mt-auto grid w-full grid-cols-2 gap-2.5 sm:flex sm:w-auto sm:justify-end">
                        <a href="{{ route('admin.pcs.index', ['search' => $pc->kode_pc ?? '']) }}"
                           class="inline-flex w-full touch-manipulation items-center justify-center rounded-[12px] bg-[#f1f5f9] px-3 py-[11px] text-[13px] font-semibold text-[#0f172a] transition hover:bg-slate-200 sm:w-auto sm:flex-none">
                            Lihat Aset
                        </a>
                        <button type="button"
                                @click="openAction(@js($actionProses))"
                                class="inline-flex w-full touch-manipulation items-center justify-center gap-1.5 rounded-[12px] bg-[#1e40af] px-3 py-[11px] text-[13px] font-semibold text-white transition hover:bg-[#1d4ed8] sm:w-auto sm:flex-none">
                            <img src="{{ asset('images/icons/wrench.svg') }}" alt="" width="16" height="16" class="shrink-0 brightness-0 invert" loading="lazy" decoding="async">
                            Proses
                        </button>
                    </div>
                @elseif ($laporan->status === 'diproses')
                    <div class="mt-auto grid w-full grid-cols-2 gap-2.5 sm:flex sm:w-auto sm:justify-end">
                        <a href="{{ route('admin.pcs.index', ['search' => $pc->kode_pc ?? '']) }}"
                           class="inline-flex w-full touch-manipulation items-center justify-center rounded-[12px] bg-[#f1f5f9] px-3 py-[11px] text-[13px] font-semibold text-[#0f172a] transition hover:bg-slate-200 sm:w-auto sm:flex-none">
                            Lihat Aset
                        </a>
                        <button type="button"
                                @click="openAction(@js($actionSelesai))"
                                class="inline-flex w-full touch-manipulation items-center justify-center gap-1.5 rounded-[12px] bg-[#047857] px-3 py-[11px] text-[13px] font-semibold text-white transition hover:bg-emerald-700 sm:w-auto sm:flex-none">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5"></path>
                            </svg>
                            Selesaikan
                        </button>
                    </div>
                @else
                    <p class="mt-auto break-words rounded-[10px] bg-[#ecfdf5] px-3 py-2 text-[11px] font-semibold text-[#047857]">
                        Laporan selesai — aset telah dikembalikan ke status tersedia.
                    </p>
                @endif
            </article>
        @empty
            <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center xl:col-span-2">
                <p class="text-sm font-semibold text-[#475569]">Tidak ada laporan pada filter ini</p>
                <p class="mt-1 text-xs text-[#94a3b8]">Laporan kerusakan dari mahasiswa akan tampil di sini secara real-time.</p>
            </div>
        @endforelse
    </section>

    <!-- Modal Proses / Selesaikan -->
    <div x-show="actionModal" x-cloak style="display: none;"
         class="fixed inset-0 z-[60] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="actionModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h3 class="break-words text-lg font-extrabold text-[#0f172a]" x-text="actionTitle"></h3>
                    <p class="mt-0.5 break-words text-xs text-[#64748b]">
                        <span x-text="actionCode"></span> &bull; <span x-text="actionName"></span>
                    </p>
                </div>
                <button type="button" @click="actionModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <template x-if="actionPhoto">
                <div class="mb-4 w-full min-w-0 max-w-full">
                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">Foto Bukti</p>
                    <div x-data="{ gagal: false }" class="w-full min-w-0 max-w-full">
                        <button type="button" x-show="! gagal"
                                @click="openPhoto({ url: actionPhoto, caption: actionCaption })"
                                class="group flex w-full min-w-0 max-w-full touch-manipulation items-center gap-2.5 overflow-hidden rounded-[12px] border border-[#e2e8f0] bg-[#f8fafc] p-2 text-left transition hover:border-[#bfdbfe] hover:bg-[#eff6ff]"
                                aria-label="Perbesar foto bukti laporan">
                            <img :src="actionPhoto" alt="Foto bukti kerusakan"
                                 loading="lazy" decoding="async"
                                 x-on:error="gagal = true"
                                 class="h-16 w-16 shrink-0 rounded-[9px] object-cover sm:h-20 sm:w-20">
                            <span class="min-w-0 flex-1">
                                <span class="block break-words text-[11px] font-semibold text-[#0f172a]">Foto Bukti Kerusakan</span>
                                <span class="mt-0.5 block text-[10px] font-medium text-[#1e40af]">Klik untuk memperbesar</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-[#64748b] transition group-hover:text-[#1e40af]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5M11 8v6M8 11h6"></path>
                            </svg>
                        </button>
                        <div x-show="gagal" x-cloak style="display: none;"
                             class="flex w-full min-w-0 max-w-full items-center gap-2 rounded-[12px] border border-dashed border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-[11px] text-[#64748b]">
                            <span class="min-w-0 break-words">Foto tidak dapat dimuat</span>
                        </div>
                    </div>
                </div>
            </template>

            <form :action="actionUrl" method="POST" @submit="submitting = true" class="w-full min-w-0 space-y-4">
                @csrf
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-[#475569]">
                        Catatan Laboran
                        <span class="text-red-500" x-show="actionType === 'selesai'">*</span>
                    </label>
                    <textarea name="catatan_laboran" rows="3" maxlength="1000"
                              :required="actionType === 'selesai'"
                              placeholder="Tuliskan tindakan yang dilakukan, komponen yang diganti, atau hasil pemeriksaan."
                              class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]"></textarea>
                    <p class="mt-1 break-words text-[10px] text-[#94a3b8]">
                        <span x-show="actionType === 'selesai'">Catatan wajib diisi saat menyelesaikan laporan dan akan dikirim ke pelapor.</span>
                        <span x-show="actionType !== 'selesai'">Catatan bersifat opsional saat laporan mulai diproses.</span>
                    </p>
                </div>

                <div class="grid w-full grid-cols-1 gap-2 sm:flex sm:justify-end">
                    <button type="button" @click="actionModal = false"
                            class="w-full touch-manipulation rounded-xl bg-[#f1f5f9] px-4 py-2.5 text-sm font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#1e40af] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d4ed8] disabled:opacity-75 sm:w-auto">
                        <svg x-show="submitting" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Catatan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lightbox Foto Bukti -->
    <div x-show="photoModal" x-cloak style="display: none;"
         @click.self="photoModal = false"
         class="fixed inset-0 z-[80] flex items-center justify-center bg-[#0f172a]/80 p-3 backdrop-blur-sm sm:p-4"
         role="dialog" aria-modal="true" aria-label="Pratinjau foto bukti kerusakan">
        <div class="flex max-h-[90vh] w-full max-w-2xl min-w-0 flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex w-full min-w-0 items-start justify-between gap-3 border-b border-[#e2e8f0] px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="break-words text-sm font-bold text-[#0f172a]">Foto Bukti Kerusakan</p>
                    <p class="mt-0.5 break-words text-[11px] text-[#64748b]" x-text="photoCaption"></p>
                </div>
                <button type="button" @click="photoModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup pratinjau foto">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="min-h-0 w-full min-w-0 flex-1 overflow-auto bg-[#0f172a] p-3">
                <img x-show="! photoGagal" :src="photoUrl" alt="Foto bukti kerusakan"
                     x-on:error="photoGagal = true"
                     class="mx-auto max-h-[70vh] w-auto max-w-full rounded-lg object-contain">
                <p x-show="photoGagal" x-cloak style="display: none;" class="py-10 text-center text-xs font-semibold text-slate-200">
                    Foto tidak dapat dimuat
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
