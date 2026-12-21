@extends('layouts.admin')

@section('title', 'Kelola Aset')
@section('header', 'Kelola Aset')
@section('subheader', 'Inventaris perangkat laboratorium dan generator QR Code')

@section('content')
@php
    $statusChip = [
        'tersedia'    => ['label' => 'Tersedia', 'class' => 'bg-[#ecfdf5] text-[#047857]'],
        'dipinjam'    => ['label' => 'Dipinjam', 'class' => 'bg-[#eff6ff] text-[#1e40af]'],
        'maintenance' => ['label' => 'Perbaikan', 'class' => 'bg-[#fffbeb] text-[#b45309]'],
    ];
@endphp

<div x-data="assetManager()" @keydown.escape.window="openAddModal = false; openEditModal = false; openDetailModal = false; qrModal = false"
     class="w-full min-w-0 max-w-full overflow-x-hidden">

    <!-- Ringkasan Aset -->
    <section class="grid w-full min-w-0 grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        @foreach ([
            ['label' => 'Total Aset', 'value' => $counts['total'], 'bg' => 'bg-[#eff6ff]', 'icon' => 'package.svg'],
            ['label' => 'Tersedia', 'value' => $counts['tersedia'], 'bg' => 'bg-[#ecfdf5]', 'icon' => 'monitor.svg'],
            ['label' => 'Dipinjam', 'value' => $counts['dipinjam'], 'bg' => 'bg-[#fffbeb]', 'icon' => 'clock.svg'],
            ['label' => 'Perbaikan', 'value' => $counts['maintenance'], 'bg' => 'bg-[#fef2f2]', 'icon' => 'alert.svg'],
        ] as $card)
            <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
                <div class="flex h-8 w-8 items-center justify-center rounded-[10px] {{ $card['bg'] }}">
                    <img src="{{ asset('images/icons/'.$card['icon']) }}" alt="" width="18" height="18" decoding="async">
                </div>
                <p class="mt-2 text-2xl font-extrabold leading-none text-[#0f172a]">{{ $card['value'] }}</p>
                <p class="mt-1 break-words text-xs font-medium leading-snug text-[#64748b]">{{ $card['label'] }}</p>
            </div>
        @endforeach
    </section>

    <!-- Pencarian & Filter -->
    <section class="mt-3 w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] lg:mt-4">
        <form method="GET" action="{{ route('admin.pcs.index') }}" class="flex w-full min-w-0 flex-col gap-3 lg:flex-row lg:items-center">
            <div class="flex w-full min-w-0 flex-1 items-center gap-2 rounded-[12px] border border-[#94a3b8] bg-white px-3 py-2.5">
                <svg class="h-[18px] w-[18px] shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5"></path>
                </svg>
                <input type="search" name="search" value="{{ request('search') }}"
                       placeholder="Cari aset, merek, atau no. inventaris"
                       class="w-full min-w-0 border-0 bg-transparent p-0 text-[12px] text-[#0f172a] placeholder:text-[#94a3b8] focus:ring-0">
            </div>

            @if (request('kategori'))
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
            @endif

            <select name="status" onchange="this.form.submit()"
                    class="w-full touch-manipulation rounded-[12px] border-[#e2e8f0] py-2.5 text-xs font-semibold text-[#475569] focus:border-[#1e40af] focus:ring-[#1e40af] lg:w-auto">
                <option value="">Semua Status</option>
                @foreach (['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'maintenance' => 'Perbaikan'] as $value => $label)
                    <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <div class="flex w-full min-w-0 gap-2 lg:w-auto">
                <button type="submit"
                        class="w-full touch-manipulation rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1d4ed8] sm:w-auto">
                    Terapkan
                </button>
                @if (request()->filled('search') || request()->filled('kategori') || request()->filled('status'))
                    <a href="{{ route('admin.pcs.index') }}"
                       class="inline-flex w-full touch-manipulation items-center justify-center rounded-[12px] bg-[#f1f5f9] px-4 py-2.5 text-xs font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Filter Kategori -->
        <div class="no-scrollbar -mx-4 mt-3 flex w-[calc(100%+2rem)] scroll-smooth gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:w-full sm:px-0">
            @php
                $kategoriAktif = request('kategori', '');
                $kategoriChips = ['' => 'Semua'] + array_combine(\App\Models\Pc::KATEGORI, \App\Models\Pc::KATEGORI);
            @endphp
            @foreach ($kategoriChips as $value => $label)
                <a href="{{ route('admin.pcs.index', array_filter(['search' => request('search'), 'status' => request('status'), 'kategori' => $value])) }}"
                   class="shrink-0 touch-manipulation whitespace-nowrap rounded-full px-3 py-1 text-[12px] font-semibold transition
                   {{ $kategoriAktif === $value ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </section>

    <!-- Daftar Aset -->
    <section class="mt-3 w-full min-w-0 lg:mt-4">
        <div class="mb-3 flex w-full min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-[#0f172a]">Daftar Perangkat</h2>
                <p class="mt-0.5 break-words text-[11px] text-[#64748b]">{{ $pcs->count() }} perangkat ditampilkan</p>
            </div>
            <button type="button" @click="openAddModal = true"
                    class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-sm font-semibold text-white shadow-[0_8px_20px_rgba(30,64,175,0.22)] transition hover:bg-[#1d4ed8] sm:w-auto">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"></path>
                </svg>
                Tambah Aset
            </button>
        </div>

        <div class="grid w-full min-w-0 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($pcs as $pc)
                @php
                    $chip = $statusChip[$pc->status] ?? ['label' => ucfirst($pc->status), 'class' => 'bg-slate-100 text-slate-600'];
                    $meta = trim(($pc->lokasi ?? '').($pc->nomor_meja ? ' • Meja '.$pc->nomor_meja : ''));
                @endphp
                <article class="flex w-full min-w-0 flex-col gap-3 overflow-hidden rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] transition hover:border-[#bfdbfe] hover:shadow-[0px_8px_20px_0px_#0f172914]">
                    <div class="flex w-full min-w-0 items-start justify-between gap-2">
                        <div class="h-[52px] w-[74px] shrink-0 overflow-hidden rounded-[12px] bg-[#f1f5f9]">
                            <img src="{{ $pc->gambar_url }}" alt="Foto {{ $pc->nama_perangkat }}"
                                 class="h-full w-full object-cover" loading="lazy" decoding="async">
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="break-words text-[14px] font-semibold text-[#0f172a]">{{ $pc->nama_perangkat }}</p>
                            <p class="mt-0.5 break-words text-[11px] text-[#64748b]">
                                {{ $pc->kode_pc }} &bull; {{ $pc->kategori }}
                            </p>
                            <p class="mt-0.5 break-words text-[11px] text-[#94a3b8]">
                                {{ $meta ?: 'Lokasi belum diisi' }}
                            </p>
                        </div>

                        <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $chip['class'] }}">
                            {{ $chip['label'] }}
                        </span>
                    </div>

                    @if ($pc->spesifikasi)
                        <p class="line-clamp-2 break-words rounded-[10px] bg-[#f8fafc] px-3 py-2 text-[11px] leading-relaxed text-[#64748b]">
                            {{ $pc->spesifikasi }}
                        </p>
                    @endif

                    <div class="mt-auto grid w-full min-w-0 grid-cols-2 gap-2 border-t border-[#e2e8f0] pt-3 sm:flex sm:flex-wrap sm:items-center">
                        <button type="button"
                                data-id="{{ $pc->id }}"
                                data-kode-pc="{{ $pc->kode_pc }}"
                                data-nama-perangkat="{{ $pc->nama_perangkat }}"
                                data-kategori="{{ $pc->kategori }}"
                                data-lokasi="{{ $pc->lokasi }}"
                                data-nomor-meja="{{ $pc->nomor_meja }}"
                                data-spesifikasi="{{ $pc->spesifikasi }}"
                                data-gambar-url="{{ $pc->gambar_url }}"
                                data-status="{{ $pc->status }}"
                                @click="openDetail($el.dataset)"
                                class="inline-flex w-full touch-manipulation items-center justify-center gap-1.5 rounded-[10px] bg-[#f8fafc] px-3 py-2 text-[11px] font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01"></path>
                            </svg>
                            Detail
                        </button>

                        <button type="button"
                                data-qr-code="{{ $pc->kode_pc }}"
                                data-qr-name="{{ $pc->nama_perangkat }}"
                                data-qr-meta="{{ $meta ?: $pc->lokasi }}"
                                @click="showQr($el.dataset)"
                                class="inline-flex w-full touch-manipulation items-center justify-center gap-1.5 rounded-[10px] bg-[#eff6ff] px-3 py-2 text-[11px] font-semibold text-[#1e40af] transition hover:bg-[#dbeafe] sm:w-auto">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 14h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2z"></path>
                            </svg>
                            QR Code
                        </button>

                        <button type="button"
                                data-id="{{ $pc->id }}"
                                data-kode-pc="{{ $pc->kode_pc }}"
                                data-nama-perangkat="{{ $pc->nama_perangkat }}"
                                data-kategori="{{ $pc->kategori }}"
                                data-lokasi="{{ $pc->lokasi }}"
                                data-nomor-meja="{{ $pc->nomor_meja }}"
                                data-spesifikasi="{{ $pc->spesifikasi }}"
                                data-gambar-url="{{ $pc->gambar_url }}"
                                data-status="{{ $pc->status }}"
                                @click="openEdit($el.dataset)"
                                class="inline-flex w-full touch-manipulation items-center justify-center gap-1.5 rounded-[10px] bg-[#f1f5f9] px-3 py-2 text-[11px] font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4l10.5-10.5a2.1 2.1 0 00-3-3L5 17v3z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 7.5l3 3"></path>
                            </svg>
                            Ubah
                        </button>

                        <form action="{{ route('admin.pcs.destroy', $pc) }}" method="POST" class="w-full sm:ml-auto sm:w-auto"
                              id="hapus-aset-{{ $pc->id }}"
                              @submit.prevent="$dispatch('open-confirm', {
                                  title: 'Hapus Aset?',
                                  message: @js('Aset '.$pc->kode_pc.' akan dihapus. Aset dengan riwayat transaksi akan diarsipkan, bukan dihapus permanen.'),
                                  confirmLabel: 'Ya, Hapus',
                                  tone: 'danger',
                                  icon: 'trash',
                                  formId: 'hapus-aset-{{ $pc->id }}'
                              })">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex w-full touch-manipulation items-center justify-center gap-1.5 rounded-[10px] bg-[#fef2f2] px-3 py-2 text-[11px] font-semibold text-[#b91c1c] transition hover:bg-red-100 sm:h-8 sm:w-8 sm:px-0 sm:py-0"
                                    aria-label="Hapus {{ $pc->kode_pc }}">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V4h6v3m-8 0l1 13h8l1-13"></path>
                                </svg>
                                <span class="sm:hidden">Hapus</span>
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center sm:col-span-2 xl:col-span-3">
                    <p class="text-sm font-semibold text-[#475569]">Belum ada perangkat yang cocok</p>
                    <p class="mt-1 text-xs text-[#94a3b8]">Tambahkan aset baru atau ubah kata kunci pencarian Anda.</p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Modal Tambah Aset --}}
    <div x-show="openAddModal" x-cloak style="display: none;"
         class="fixed inset-0 z-[60] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="openAddModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h3 class="break-words text-lg font-extrabold text-[#0f172a]">Tambah Perangkat Baru</h3>
                    <p class="mt-0.5 break-words text-xs text-[#64748b]">Lengkapi data aset laboratorium di bawah ini.</p>
                </div>
                <button type="button" @click="openAddModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <form action="{{ route('admin.pcs.store') }}" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="w-full min-w-0 space-y-4">
                @csrf
                @include('admin.pcs.partials.form-fields', ['prefix' => 'add'])

                <div class="grid w-full grid-cols-1 gap-2 pt-2 sm:flex sm:justify-end">
                    <button type="button" @click="openAddModal = false"
                            class="w-full touch-manipulation rounded-xl bg-[#f1f5f9] px-4 py-2.5 text-sm font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#1e40af] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d4ed8] disabled:opacity-75 sm:w-auto">
                        <svg x-show="submitting" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Aset'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Aset --}}
    <div x-show="openEditModal" x-cloak style="display: none;"
         class="fixed inset-0 z-[60] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="openEditModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h3 class="break-words text-lg font-extrabold text-[#0f172a]">Ubah Data Aset</h3>
                    <p class="mt-0.5 break-words text-xs text-[#64748b]">Perbarui identitas, lokasi, spesifikasi, atau status perangkat.</p>
                </div>
                <button type="button" @click="openEditModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <form :action="editUrl" method="POST" enctype="multipart/form-data" @submit="submitting = true" class="w-full min-w-0 space-y-4">
                @csrf
                @method('PUT')
                @include('admin.pcs.partials.form-fields', ['prefix' => 'edit'])

                <div class="grid w-full grid-cols-1 gap-2 pt-2 sm:flex sm:justify-end">
                    <button type="button" @click="openEditModal = false"
                            class="w-full touch-manipulation rounded-xl bg-[#f1f5f9] px-4 py-2.5 text-sm font-semibold text-[#475569] transition hover:bg-slate-200 sm:w-auto">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#1e40af] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d4ed8] disabled:opacity-75 sm:w-auto">
                        <svg x-show="submitting" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memperbarui...' : 'Simpan Perubahan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Detail Aset --}}
    <div x-show="openDetailModal" x-cloak style="display: none;"
         class="fixed inset-0 z-[60] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="openDetailModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h3 class="break-words text-lg font-extrabold text-[#0f172a]">Detail Aset</h3>
                    <p class="mt-0.5 break-words text-xs text-[#64748b]">Informasi lengkap perangkat laboratorium.</p>
                </div>
                <button type="button" @click="openDetailModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="w-full min-w-0 space-y-3">
                <div class="flex w-full min-w-0 items-start gap-3 rounded-[14px] border border-[#e2e8f0] bg-[#f8fafc] p-3">
                    <img :src="detailPc.gambar_url || '{{ asset('images/assets/pc.svg') }}'" alt="Foto aset"
                         class="h-16 w-20 shrink-0 rounded-[10px] bg-white object-cover ring-1 ring-[#e2e8f0]" loading="lazy" decoding="async">

                    <div class="min-w-0 flex-1">
                        <p class="break-words text-[14px] font-semibold text-[#0f172a]" x-text="detailPc.nama_perangkat"></p>
                        <p class="mt-0.5 break-words text-[11px] text-[#64748b]">
                            <span x-text="detailPc.kode_pc"></span> &bull; <span x-text="detailPc.kategori"></span>
                        </p>
                        <span class="mt-1.5 inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold"
                              :class="detailStatus.class" x-text="detailStatus.label"></span>
                    </div>
                </div>

                <dl class="w-full min-w-0 divide-y divide-[#e2e8f0] rounded-[14px] border border-[#e2e8f0]">
                    <div class="flex w-full min-w-0 items-start justify-between gap-3 px-3 py-2.5">
                        <dt class="shrink-0 text-[11px] font-semibold text-[#64748b]">Lokasi</dt>
                        <dd class="min-w-0 break-words text-right text-[11px] font-medium text-[#0f172a]" x-text="detailPc.lokasi || '-'"></dd>
                    </div>
                    <div class="flex w-full min-w-0 items-start justify-between gap-3 px-3 py-2.5">
                        <dt class="shrink-0 text-[11px] font-semibold text-[#64748b]">Nomor Meja</dt>
                        <dd class="min-w-0 break-words text-right text-[11px] font-medium text-[#0f172a]" x-text="detailPc.nomor_meja || '-'"></dd>
                    </div>
                    <div class="flex w-full min-w-0 items-start justify-between gap-3 px-3 py-2.5">
                        <dt class="shrink-0 text-[11px] font-semibold text-[#64748b]">Spesifikasi</dt>
                        <dd class="min-w-0 break-words text-right text-[11px] font-medium text-[#0f172a]" x-text="detailPc.spesifikasi || '-'"></dd>
                    </div>
                </dl>
            </div>

            <div class="mt-4 grid w-full grid-cols-1 gap-2 sm:grid-cols-2">
                <button type="button" @click="openDetailModal = false"
                        class="w-full touch-manipulation rounded-xl bg-[#f1f5f9] px-4 py-2.5 text-sm font-semibold text-[#475569] transition hover:bg-slate-200">
                    Tutup
                </button>
                <button type="button" @click="openDetailModal = false; openEdit(detailRaw)"
                        class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#1e40af] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d4ed8]">
                    Ubah Data
                </button>
            </div>
        </div>
    </div>

    {{-- Modal QR Code --}}
    <div x-show="qrModal" x-cloak style="display: none;"
         class="fixed inset-0 z-[60] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="qrModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-3xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h3 class="break-words text-lg font-extrabold text-[#0f172a]">QR Code Aset</h3>
                    <p class="mt-0.5 break-words text-xs text-[#64748b]">Tempelkan pada perangkat agar mahasiswa dapat memindai.</p>
                </div>
                <button type="button" @click="qrModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-[#f8fafc] p-3 text-center sm:p-4">
                <div class="relative flex min-h-[200px] w-full items-center justify-center">
                    <img :src="qrImageData" x-show="qrImageData" x-cloak
                         alt="QR Code Aset"
                         class="mx-auto aspect-square h-auto w-full max-w-[220px] rounded-xl" decoding="async">

                    <div x-show="qrLoading" x-cloak
                         class="absolute inset-0 flex flex-col items-center justify-center gap-2 rounded-xl bg-[#f8fafc]">
                        <svg class="h-6 w-6 animate-spin text-[#1e40af]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <p class="text-[11px] font-semibold text-[#64748b]">Membuat QR Code&hellip;</p>
                    </div>

                    <p x-show="qrError" x-cloak x-text="qrError"
                       class="break-words text-[11px] font-semibold text-[#b91c1c]"></p>
                </div>

                <p class="mt-3 break-words text-[13px] font-bold text-[#0f172a]" x-text="qrName"></p>
                <p class="mt-0.5 break-words text-[11px] text-[#64748b]" x-text="qrMeta"></p>
                <p class="mt-2 inline-flex max-w-full break-all rounded-full bg-[#eff6ff] px-3 py-1 text-[11px] font-bold tracking-wide text-[#1e40af]" x-text="qrCode"></p>
                <p class="mt-2 break-all text-[10px] leading-relaxed text-[#94a3b8]" x-text="qrUrl"></p>
            </div>

            <div class="mt-4 grid w-full grid-cols-1 gap-2 sm:grid-cols-2">
                <button type="button" @click="downloadQr()"
                        class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#f1f5f9] px-3 py-2.5 text-sm font-semibold text-[#0f172a] transition hover:bg-slate-200">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v10m0 0l-4-4m4 4l4-4M5 19h14"></path>
                    </svg>
                    Unduh
                </button>
                <button type="button" @click="printQr()"
                        class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-xl bg-[#1e40af] px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d4ed8]">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 9V4h10v5M7 18H5a2 2 0 01-2-2v-4a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2h-2M7 14h10v6H7v-6z"></path>
                    </svg>
                    Cetak
                </button>
            </div>
        </div>
    </div>
</div>


@endsection

@push('scripts')
    {{-- Library QR "qrcode" (browser build UMD) dimuat lebih dulu sebagai script
         klasik agar global `QRCode` (API QRCode.toDataURL) sudah tersedia saat
         modal QR Code dipakai.

         Catatan: `qrcode@1.5.4/build/qrcode.min.js` tidak tersedia (404) karena
         paket npm `qrcode` sejak 1.5.2 tidak lagi mem-publish folder `build/`.
         Versi terakhir yang menyertakan browser build identik adalah 1.5.1. --}}
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js" defer></script>

    {{-- Seluruh logika Alpine didefinisikan di sini, bukan inline di atribut HTML. --}}
    <script>
        function assetManager() {
            return {
                openAddModal: false,
                openEditModal: false,
                openDetailModal: false,
                submitting: false,

                editPc: {
                    id: '',
                    kode_pc: '',
                    nama_perangkat: '',
                    kategori: 'PC & Komputer',
                    lokasi: '',
                    nomor_meja: '',
                    spesifikasi: '',
                    gambar_url: '',
                    status: 'tersedia'
                },
                editUrl: '',

                /* Detail aset (read-only) */
                detailRaw: {},
                detailPc: {
                    id: '',
                    kode_pc: '',
                    nama_perangkat: '',
                    kategori: '',
                    lokasi: '',
                    nomor_meja: '',
                    spesifikasi: '',
                    gambar_url: '',
                    status: ''
                },
                detailStatus: { label: '-', class: 'bg-slate-100 text-slate-600' },

                statusChip(status) {
                    const map = {
                        tersedia: { label: 'Tersedia', class: 'bg-[#ecfdf5] text-[#047857]' },
                        dipinjam: { label: 'Dipinjam', class: 'bg-[#eff6ff] text-[#1e40af]' },
                        maintenance: { label: 'Perbaikan', class: 'bg-[#fffbeb] text-[#b45309]' }
                    };

                    return map[status] || { label: status ? status : '-', class: 'bg-slate-100 text-slate-600' };
                },

                openDetail(asset) {
                    const data = asset || {};

                    this.detailRaw = data;
                    this.detailPc = {
                        id: data.id || '',
                        kode_pc: data.kodePc || '',
                        nama_perangkat: data.namaPerangkat || '',
                        kategori: data.kategori || '-',
                        lokasi: data.lokasi || '',
                        nomor_meja: data.nomorMeja || '',
                        spesifikasi: data.spesifikasi || '',
                        gambar_url: data.gambarUrl || '',
                        status: data.status || ''
                    };
                    this.detailStatus = this.statusChip(data.status);
                    this.openDetailModal = true;
                },

                openEdit(asset) {
                    const data = asset || {};

                    this.editPc = {
                        id: data.id || '',
                        kode_pc: data.kodePc || '',
                        nama_perangkat: data.namaPerangkat || '',
                        kategori: data.kategori || 'PC & Komputer',
                        lokasi: data.lokasi || '',
                        nomor_meja: data.nomorMeja || '',
                        spesifikasi: data.spesifikasi || '',
                        gambar_url: data.gambarUrl || '',
                        status: data.status || 'tersedia'
                    };

                    this.editUrl = @json(url('/admin/pcs')) + '/' + this.editPc.id;
                    this.openEditModal = true;
                },

                /* ------------------------------------------------------------
                 * QR Code
                 * Tombol "QR Code" memanggil showQr(), modal memakai qrModal,
                 * dan PNG hasil QRCode.toDataURL() disimpan pada state
                 * reaktif `qrImageData` sehingga langsung tampil di <img>.
                 * ---------------------------------------------------------- */
                qrModal: false,
                qrCode: '',
                qrName: '',
                qrMeta: '',
                qrUrl: '',
                qrImageData: '',
                qrLoading: false,
                qrError: '',

                showQr(asset) {
                    const data = asset || {};

                    this.qrCode = data.qrCode || '';
                    this.qrName = data.qrName || '';
                    this.qrMeta = data.qrMeta || '';
                    this.qrUrl = [
                        'SmartLab',
                        this.qrCode,
                        this.qrName,
                        this.qrMeta
                    ].filter(Boolean).join(' | ');

                    this.qrImageData = '';
                    this.qrError = '';
                    this.qrModal = true;
                    this.$nextTick(() => this.renderQr());
                },

                renderQr() {
                    const payload = this.qrUrl;

                    if (! payload) {
                        this.qrLoading = false;
                        this.qrImageData = '';
                        this.qrError = 'Data aset belum lengkap sehingga QR Code tidak dapat dibuat.';

                        return;
                    }

                    if (typeof QRCode === 'undefined' || typeof QRCode.toDataURL !== 'function') {
                        this.qrLoading = false;
                        this.qrImageData = '';
                        this.qrError = 'Library QR Code gagal dimuat. Periksa koneksi internet lalu muat ulang halaman.';

                        return;
                    }

                    this.qrLoading = true;
                    this.qrError = '';

                    QRCode.toDataURL(payload, { width: 220, margin: 1 }, (err, url) => {
                        // Abaikan hasil yang sudah basi (pengguna memilih aset lain).
                        if (payload !== this.qrUrl) {
                            return;
                        }

                        this.qrLoading = false;

                        if (err || ! url) {
                            this.qrImageData = '';
                            this.qrError = 'QR Code gagal dibuat. Silakan tutup lalu buka kembali modal ini.';

                            return;
                        }

                        this.qrImageData = url;
                    });
                },

                downloadQr() {
                    if (! this.qrImageData) {
                        this.qrError = 'QR Code belum siap. Tunggu sebentar lalu coba lagi.';

                        return;
                    }

                    const link = document.createElement('a');

                    link.href = this.qrImageData;
                    link.download = `qr-${this.qrCode || 'aset'}.png`;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                },

                printQr() {
                    if (! this.qrImageData) {
                        this.qrError = 'QR Code belum siap. Tunggu sebentar lalu coba lagi.';

                        return;
                    }

                    const win = window.open('', '_blank', 'width=420,height=560');

                    if (! win) {
                        this.qrError = 'Popup diblokir browser. Izinkan popup untuk mencetak QR Code.';

                        return;
                    }

                    win.document.write(`
                        <!DOCTYPE html>
                        <html lang="id">
                            <head>
                                <meta charset="utf-8">
                                <title>QR ${this.escapeHtml(this.qrCode)}</title>
                                <style>
                                    body { font-family: sans-serif; text-align: center; padding: 24px; color: #0f172a; }
                                    h2 { margin: 0 0 4px; font-size: 18px; }
                                    p { margin: 0 0 4px; color: #475569; font-size: 13px; }
                                    img { width: 220px; height: 220px; margin: 16px auto; display: block; }
                                    .hint { margin-top: 10px; font-size: 11px; color: #64748b; }
                                </style>
                            </head>
                            <body>
                                <h2>${this.escapeHtml(this.qrCode)}</h2>
                                <p>${this.escapeHtml(this.qrName)}</p>
                                <p>${this.escapeHtml(this.qrMeta)}</p>
                                <img src="${this.qrImageData}" alt="QR ${this.escapeHtml(this.qrCode)}">
                                <p class="hint">Pindai untuk identifikasi aset SmartLab</p>
                            </body>
                        </html>
                    `);
                    win.document.close();
                    win.focus();

                    // beri jeda agar gambar selesai dimuat sebelum dialog cetak dibuka
                    setTimeout(() => {
                        win.focus();
                        win.print();
                    }, 300);
                },

                escapeHtml(value) {
                    return String(value === null || value === undefined ? '' : value)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }
            };
        }
    </script>
@endpush
