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

<div x-data="peminjamanIndex(@js([
        'filter' => $filter,
        'daftarFilter' => array_keys($filterChips),
        'counts' => $counts,
        'labelStatus' => $filterChips,
    ]))" class="space-y-4 overflow-x-hidden">
    <section class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-lg font-extrabold text-[#0f172a] md:text-xl">Peminjaman Saya</h1>
            <p class="break-words text-[12px] text-[#64748b]">Pantau status pengajuan dan kelola sesi peminjaman aktif Anda.</p>
        </div>
        <a href="{{ route('mahasiswa.peminjaman.create') }}"
           onclick="event.preventDefault(); smartlabBukaPeminjaman();"
           class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-[12px] bg-[#1e40af] px-4 py-2.5 text-[12px] font-bold text-white shadow-[0_8px_20px_rgba(30,64,175,0.22)] transition hover:bg-[#1d4ed8] active:scale-95 sm:w-auto">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
            Ajukan Peminjaman
        </a>
    </section>

    <!-- Filter Status -->
    <section class="no-scrollbar -mx-4 flex scroll-smooth gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0"
             role="tablist"
             aria-label="Filter status peminjaman">
        @foreach ($filterChips as $value => $label)
            <a href="{{ route('mahasiswa.peminjaman.index', array_filter(['status' => $value === 'semua' ? null : $value])) }}"
               x-ref="tab-{{ $value }}"
               @click.prevent="setFilter(@js($value))"
               role="tab"
               :aria-selected="filter === @js($value) ? 'true' : 'false'"
               class="inline-flex shrink-0 items-center rounded-full px-3.5 py-1.5 text-[11px] font-semibold transition active:scale-95 focus:outline-none focus:ring-2 focus:ring-blue-200"
               :class="filter === @js($value) ? 'bg-[#1e40af] text-white shadow-[0_6px_16px_rgba(30,64,175,0.22)]' : 'bg-white text-[#64748b] ring-1 ring-[#e2e8f0] hover:bg-[#f8fafc]'">
                {{ $label }}
                <span class="ml-1 text-[10px]"
                      :class="filter === @js($value) ? 'text-[#bfdbfe]' : 'text-[#94a3b8]'">{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </section>

    <!-- Daftar Peminjaman -->
    <section class="grid min-w-0 gap-3 lg:grid-cols-2">
        @if ($peminjamans->isEmpty())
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
                   class="mt-3 inline-flex rounded-xl bg-[#1e40af] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8] active:scale-95">
                    Buka Katalog
                </a>
            </div>
        @else
            <div x-show="kosongPadaFilter"
                 x-cloak
                 style="display: none;"
                 class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-10 text-center lg:col-span-2">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#f1f5f9]">
                    <svg class="h-6 w-6 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5h6A1.5 1.5 0 0116.5 6v0A1.5 1.5 0 0115 7.5H9A1.5 1.5 0 017.5 6v0A1.5 1.5 0 019 4.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 6H6a2 2 0 00-2 2v11a2 2 0 002 2h12a2 2 0 002-2V8a2 2 0 00-2-2h-1.5M9 12h6M9 16h4" />
                    </svg>
                </div>
                <p class="mt-3 text-sm font-semibold text-[#475569]">
                    Belum ada peminjaman berstatus
                    <span class="font-bold text-[#1e40af]" x-text="labelFilterAktif"></span>
                </p>
                <p class="mt-1 text-[11px] text-[#94a3b8]">Ajukan peminjaman baru atau pilih filter status lain di atas.</p>
                <button type="button"
                        @click="setFilter('semua')"
                        class="mt-3 inline-flex rounded-xl bg-[#1e40af] px-4 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8] active:scale-95">
                    Tampilkan Semua
                </button>
            </div>

            @foreach ($peminjamans as $peminjaman)
                @php
                    $jumlahAksi = (int) $peminjaman->bisaDibatalkan()
                        + (int) $peminjaman->bisaDiselesaikan()
                        + (int) ($peminjaman->pc && in_array($peminjaman->status, ['disetujui', 'aktif'], true));
                    $timerConfig = [
                        'status' => $peminjaman->status,
                        'mulai_ts' => $peminjaman->waktuMulaiCarbon()->getTimestamp(),
                        'selesai_ts' => $peminjaman->waktuSelesaiCarbon()->getTimestamp(),
                        'durasi_menit' => $peminjaman->durasiMenit(),
                        'ambang_menit' => $peminjaman->ambangPengingatMenit(),
                        'server_ts' => now(\App\Models\Peminjaman::ZONA_WAKTU)->getTimestamp(),
                        'jam_mulai' => substr($peminjaman->jam_mulai, 0, 5),
                        'jam_selesai' => substr($peminjaman->jam_selesai, 0, 5),
                    ];
                @endphp

                <article x-data="smartlabSesiTimer(@js($timerConfig))"
                         x-show="tampil(@js($peminjaman->status))"
                         x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="flex min-w-0 flex-col rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] transition duration-200 active:scale-[0.99]">

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-start sm:gap-3">
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <div class="h-12 w-[70px] shrink-0 overflow-hidden rounded-[12px] bg-[#eff6ff] sm:h-[60px] sm:w-16">
                                <img src="{{ $peminjaman->pc?->gambar_url ?? asset(\App\Models\Pc::gambarDefault(null)) }}"
                                     alt="Foto {{ $peminjaman->pc->nama_perangkat ?? 'aset laboratorium' }}"
                                     class="h-full w-full object-cover" loading="lazy" decoding="async">
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="break-words text-[13px] font-bold text-[#0f172a]">{{ $peminjaman->pc->nama_perangkat ?? 'Aset dihapus' }}</p>
                                <p class="mt-0.5 break-words text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">
                                    {{ $peminjaman->pc->kategori ?? 'Aset' }} &bull; {{ $peminjaman->kode_booking }}
                                </p>
                            </div>
                        </div>

                        <div class="order-first flex min-w-0 max-w-full flex-col items-start gap-1.5 self-start sm:order-none sm:ml-auto sm:shrink-0 sm:items-end">
                            @if ($peminjaman->status === 'aktif')
                                <span x-show="status === 'aktif'"
                                      x-cloak
                                      style="display: none;"
                                      class="inline-flex max-w-full min-w-0 shrink items-center gap-1.5 whitespace-normal break-words rounded-full px-2.5 py-1 text-left text-[10px] font-bold leading-snug sm:shrink-0"
                                      :class="kondisi === 'terlambat' ? 'bg-[#fef2f2] text-[#b91c1c]' : (kondisi === 'hampir_habis' ? 'bg-[#fffbeb] text-[#b45309] animate-pulse' : 'bg-[#ecfdf5] text-[#047857]')">
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full"
                                          :class="kondisi === 'terlambat' ? 'bg-[#dc2626]' : (kondisi === 'hampir_habis' ? 'bg-[#f59e0b]' : 'bg-[#10b981]')"></span>
                                    <span class="min-w-0 break-words" x-text="badgeAktif"></span>
                                </span>
                                <p x-show="kondisi !== 'terlambat'"
                                   x-cloak
                                   style="display: none;"
                                   class="break-words text-[10px] font-semibold text-[#64748b]">
                                    Sisa waktu
                                    <span class="font-mono text-[11px] font-bold text-[#0f172a]" x-text="sisaLabel"></span>
                                </p>
                            @elseif ($peminjaman->status === 'disetujui')
                                @include('mahasiswa.partials.status-peminjaman', ['status' => $peminjaman->status])
                                <p class="w-full max-w-full whitespace-normal break-words text-left text-[10px] font-semibold leading-snug text-[#1e40af] sm:max-w-[210px] sm:text-right" x-text="statusMulaiLabel"></p>
                            @elseif ($peminjaman->status === 'menunggu')
                                @include('mahasiswa.partials.status-peminjaman', ['status' => $peminjaman->status])
                                <p class="w-full max-w-full whitespace-normal break-words text-left text-[10px] font-medium leading-snug text-[#b45309] sm:max-w-[180px] sm:text-right">Menunggu verifikasi laboran</p>
                            @else
                                @include('mahasiswa.partials.status-peminjaman', ['status' => $peminjaman->status])
                            @endif
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-1 gap-3 rounded-[10px] bg-[#f8fafc] px-3 py-2.5 xs:grid-cols-2 sm:grid-cols-2">
                        <div class="flex min-w-0 items-start gap-2">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <rect x="3.5" y="5" width="17" height="15" rx="2.5" />
                                <path stroke-linecap="round" d="M8 3v4M16 3v4M3.5 10h17" />
                            </svg>
                            <div class="min-w-0">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">Tanggal</p>
                                <p class="break-words text-[11px] font-semibold text-[#0f172a]">{{ $peminjaman->tanggal_pinjam->translatedFormat('d M Y') }}</p>
                            </div>
                        </div>

                        <div class="flex min-w-0 items-start gap-2">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="8.5" />
                                <path stroke-linecap="round" d="M12 7.5V12l3 2" />
                            </svg>
                            <div class="min-w-0">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-[#94a3b8]">Waktu</p>
                                <p class="break-words text-[11px] font-semibold text-[#0f172a]">
                                    {{ substr($peminjaman->jam_mulai, 0, 5) }}–{{ substr($peminjaman->jam_selesai, 0, 5) }} WIB
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-2 space-y-1.5">
                        <p class="flex min-w-0 items-start gap-1.5 text-[10.5px] text-[#64748b]">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.6 7-11a7 7 0 10-14 0c0 5.4 7 11 7 11z" />
                                <circle cx="12" cy="10" r="2.4" />
                            </svg>
                            <span class="min-w-0 flex-1 break-words">{{ $peminjaman->pc?->lokasi_label ?? '-' }}</span>
                        </p>
                        <p class="flex min-w-0 items-start gap-1.5 text-[10.5px] text-[#64748b]">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="3.2" />
                                <path stroke-linecap="round" d="M5.5 20c0-3.2 2.9-5.8 6.5-5.8s6.5 2.6 6.5 5.8" />
                            </svg>
                            <span class="min-w-0 flex-1 break-words">Dosen pembimbing: <span class="font-semibold text-[#475569]">{{ $peminjaman->dosen_pembimbing }}</span></span>
                        </p>
                        <p class="break-words text-[10.5px] leading-relaxed text-[#64748b]">
                            <span class="font-semibold text-[#475569]">Keperluan:</span> {{ $peminjaman->keperluan }}
                        </p>
                    </div>

                    @if ($peminjaman->status === 'aktif')
                        <div class="mt-2.5 min-w-0 space-y-2">
                            <div x-show="kondisi === 'hampir_habis'"
                                 x-cloak
                                 style="display: none;"
                                 class="w-full max-w-full min-w-0 break-words whitespace-normal rounded-[10px] border border-amber-200 bg-amber-50 px-3 py-2">
                                <p class="break-words text-[10px] font-bold text-amber-700">Waktu Peminjaman Hampir Habis</p>
                                <p class="mt-0.5 w-full max-w-full min-w-0 break-words whitespace-normal text-[10.5px] leading-relaxed text-amber-800">
                                    Sesi berakhir pukul {{ substr($peminjaman->jam_selesai, 0, 5) }} WIB. Sisa
                                    <span class="font-bold" x-text="sisaLabel"></span>. Segera siapkan pengembalian aset.
                                </p>
                            </div>
                            <div x-show="kondisi === 'terlambat'"
                                 x-cloak
                                 style="display: none;"
                                 class="w-full max-w-full min-w-0 break-words whitespace-normal rounded-[10px] border border-red-200 bg-red-50 px-3 py-2">
                                <p class="break-words text-[10px] font-bold text-red-700">Waktu Peminjaman Telah Berakhir</p>
                                <p class="mt-0.5 w-full max-w-full min-w-0 break-words whitespace-normal text-[10.5px] leading-relaxed text-red-800">
                                    Sesi melewati batas pukul {{ substr($peminjaman->jam_selesai, 0, 5) }} WIB. Segera kembalikan aset dan tekan tombol
                                    <span class="font-bold">Selesaikan Sesi</span>.
                                </p>
                            </div>
                        </div>
                    @endif

                    @if ($peminjaman->status === 'ditolak' && $peminjaman->alasan_penolakan)
                        <div class="mt-2.5 w-full max-w-full min-w-0 break-words whitespace-normal rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-[#b91c1c]">Alasan Penolakan</p>
                            <p class="mt-0.5 break-words text-[10.5px] leading-relaxed text-[#7f1d1d]">{{ $peminjaman->alasan_penolakan }}</p>
                            @if ($peminjaman->reviewer || $peminjaman->reviewed_at)
                                <p class="mt-1 break-words text-[9.5px] text-[#b91c1c]">
                                    @if ($peminjaman->reviewer)
                                        Ditolak oleh {{ $peminjaman->reviewer->name }}
                                    @endif
                                    @if ($peminjaman->reviewed_at)
                                        {{ $peminjaman->reviewer ? '•' : '' }} {{ $peminjaman->reviewed_at->translatedFormat('d M Y') }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    @elseif ($peminjaman->status === 'disetujui')
                        <div class="mt-2.5 w-full max-w-full min-w-0 break-words whitespace-normal rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-3 py-2">
                            <p class="text-[9px] font-bold uppercase tracking-wide text-[#1e40af]">Catatan Laboran</p>
                            <p class="mt-0.5 break-words text-[10.5px] leading-relaxed text-[#1e3a8a]">
                                Pengajuan telah disetujui{{ $peminjaman->reviewer ? ' oleh '.$peminjaman->reviewer->name : '' }}{{ $peminjaman->reviewed_at ? ' pada '.$peminjaman->reviewed_at->translatedFormat('d M Y') : '' }}. Silakan gunakan aset sesuai jadwal yang diajukan.
                            </p>
                        </div>
                    @endif

                    <div class="mt-3 flex min-w-0 flex-col gap-3 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
                        <span class="inline-flex min-w-0 max-w-full items-start gap-1 break-words whitespace-normal text-[9px] font-medium text-[#94a3b8]">
                            <svg class="mt-0.5 h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6" />
                            </svg>
                            <span class="min-w-0 break-words">SOP disetujui {{ $peminjaman->sop_disetujui_at?->translatedFormat('d M Y') ?? '—' }}</span>
                        </span>

                        @if ($jumlahAksi > 0)
                            <div class="flex w-full min-w-0 max-w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center sm:justify-end">
                                @if ($peminjaman->bisaDibatalkan())
                                    <form action="{{ route('mahasiswa.peminjaman.cancel', $peminjaman) }}" method="POST"
                                          id="batalkan-{{ $peminjaman->id }}"
                                          class="w-full sm:w-auto"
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
                                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] font-bold text-[#b91c1c] transition hover:bg-red-100 active:scale-95 sm:w-auto">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
                                            </svg>
                                            Batalkan
                                        </button>
                                    </form>
                                @endif

                                @if ($peminjaman->bisaDiselesaikan())
                                    <form action="{{ route('mahasiswa.peminjaman.complete', $peminjaman) }}" method="POST"
                                          id="selesai-{{ $peminjaman->id }}"
                                          class="w-full sm:w-auto"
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
                                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-[10px] bg-[#1e40af] px-3 py-2 text-[11px] font-bold text-white transition hover:bg-[#1d4ed8] active:scale-95 sm:w-auto">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12l4 4L19 6" />
                                            </svg>
                                            Selesaikan Sesi
                                        </button>
                                    </form>
                                @endif

                                @if ($peminjaman->pc && in_array($peminjaman->status, ['disetujui', 'aktif'], true))
                                    <a href="{{ route('mahasiswa.laporan.index', ['pc' => $peminjaman->pc_id]) }}"
                                       class="inline-flex w-full items-center justify-center gap-1.5 rounded-[10px] bg-[#f1f5f9] px-3 py-2 text-[11px] font-bold text-[#475569] transition hover:bg-slate-200 active:scale-95 sm:w-auto">
                                        Lapor Kerusakan
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        @endif
    </section>

    @include('mahasiswa.partials.modal-peminjaman')
</div>
@endsection

@pushOnce('scripts')
<script>
    /**
     * State filter status halaman Peminjaman Saya.
     * Filter berjalan instan di sisi klien tanpa reload halaman;
     * parameter URL `?status=...` diperbarui lewat history.replaceState.
     */
    function peminjamanIndex(config) {
        const data = config || {};
        const daftarFilter = Array.isArray(data.daftarFilter) ? data.daftarFilter : ['semua'];
        const labelStatus = data.labelStatus || {};
        const counts = data.counts || {};
        const filterAwal = typeof data.filter === 'string' && daftarFilter.includes(data.filter)
            ? data.filter
            : 'semua';

        return {
            filter: filterAwal,
            labelStatus: labelStatus,
            counts: counts,

            tampil(status) {
                return this.filter === 'semua' || this.filter === status;
            },

            get kosongPadaFilter() {
                if (this.filter === 'semua') {
                    return false;
                }

                return (Number(this.counts[this.filter]) || 0) === 0;
            },

            get labelFilterAktif() {
                return this.labelStatus[this.filter] || this.filter;
            },

            setFilter(status) {
                const tujuan = daftarFilter.includes(status) ? status : 'semua';

                this.filter = tujuan;

                const url = new URL(window.location.href);

                url.searchParams.delete('filter');

                if (tujuan === 'semua') {
                    url.searchParams.delete('status');
                } else {
                    url.searchParams.set('status', tujuan);
                }

                window.history.replaceState({}, '', url.toString());

                this.$nextTick(() => {
                    const tab = this.$refs['tab-' + tujuan];

                    if (tab && typeof tab.scrollIntoView === 'function') {
                        tab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                    }
                });
            },
        };
    }
</script>
@endPushOnce
