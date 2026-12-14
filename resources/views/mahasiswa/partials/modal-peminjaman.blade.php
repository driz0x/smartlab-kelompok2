@php
    $pcsModal = $pcsModal ?? collect();
    $pcModalTerpilih = $pcModalTerpilih ?? null;
    $bukaModal = (bool) ($bukaModal ?? false);

    $daftarAsetModal = $pcsModal->map(fn ($aset) => [
        'id' => (string) $aset->id,
        'kode_pc' => $aset->kode_pc,
        'nama_perangkat' => $aset->nama_perangkat,
        'kategori' => $aset->kategori,
        'lokasi' => $aset->lokasi,
        'nomor_meja' => $aset->nomor_meja,
        'gambar_url' => $aset->gambar_url,
    ])->values()->all();

    $asetAwalModal = old('pc_id') ?: ($pcModalTerpilih->id ?? null);
@endphp

@include('mahasiswa.partials.peminjaman-script')

<div x-data="peminjamanForm(@js([
        'modal' => true,
        'open' => $bukaModal,
        'tampilError' => $errors->any() && $bukaModal,
        'errorAwal' => $errors->all(),
        'asetId' => (string) ($asetAwalModal ?? ''),
        'setuju' => (bool) old('sop_setuju'),
        'daftarAset' => $daftarAsetModal,
    ]))"
     x-on:peminjaman-open.window="buka($event.detail)"
     x-on:keydown.escape.window="if (open) tutup()">

    {{-- Tahap 1 — Formulir Peminjaman --}}
    <div x-show="open && tahap === 'form'" x-cloak style="display: none;"
         class="fixed inset-0 z-[65] flex items-end justify-center bg-[#0f172a]/60 p-0 backdrop-blur-sm sm:items-center sm:p-4"
         role="dialog" aria-modal="true" aria-labelledby="peminjaman-modal-title"
         x-on:click.self="tutup()">

        <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-3xl bg-white shadow-2xl sm:max-w-lg sm:rounded-3xl">
            <div class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-[#f1f5f9] bg-white/95 px-4 py-3 backdrop-blur sm:px-5">
                <div class="min-w-0">
                    <h2 id="peminjaman-modal-title" class="text-[15px] font-extrabold text-[#0f172a]">Formulir Peminjaman Aset</h2>
                    <p class="mt-0.5 text-[10px] text-[#94a3b8]">Pilih aset lab, atur jadwal, lalu setujui SOP penggunaan.</p>
                </div>

                <button type="button" x-on:click="tutup()"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#f1f5f9] text-[#64748b] transition hover:bg-slate-200"
                        aria-label="Tutup formulir peminjaman">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-4 sm:p-5">
                <div x-show="tampilError" x-cloak class="mb-3 rounded-[12px] border border-red-200 bg-red-50 p-3">
                    <p class="text-[11px] font-bold text-red-700">Periksa kembali data pengajuan:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 text-[10.5px] leading-relaxed text-red-700">
                        <template x-for="(pesan, urutan) in daftarError" x-bind:key="urutan">
                            <li x-text="pesan"></li>
                        </template>
                    </ul>
                </div>

                @include('mahasiswa.partials.form-peminjaman', [
                    'mode' => 'modal',
                    'pcs' => $pcsModal,
                    'aksi' => route('mahasiswa.peminjaman.store'),
                    'defaultTanggal' => old('tanggal_pinjam', now()->toDateString()),
                ])
            </div>
        </div>
    </div>

    {{-- Tahap 2 — Loading --}}
    <div x-show="tahap === 'loading'" x-cloak style="display: none;"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="peminjaman-loading-title" aria-live="polite">

        <div class="w-full max-w-xs rounded-2xl bg-white p-6 text-center shadow-xl">
            <svg class="mx-auto h-14 w-14 animate-spin" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                @for ($i = 0; $i < 12; $i++)
                    <circle cx="24" cy="7" r="2.4" fill="#1e40af"
                            opacity="{{ number_format(0.12 + ($i * 0.075), 3) }}"
                            transform="rotate({{ $i * 30 }} 24 24)" />
                @endfor
            </svg>

            <h2 id="peminjaman-loading-title" class="mt-4 text-base font-bold text-slate-900">Memproses Pengajuan...</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Mohon tunggu, pengajuan peminjaman Anda sedang dikirim.</p>
        </div>
    </div>

    {{-- Tahap 3 — Feedback Berhasil --}}
    <div x-show="tahap === 'berhasil'" x-cloak style="display: none;"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="peminjaman-berhasil-title">

        <div class="relative w-full max-w-sm overflow-hidden rounded-2xl bg-white p-6 text-center shadow-xl">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                @include('mahasiswa.partials.confetti-particles')
            </div>

            <div class="relative">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                        </svg>
                    </div>
                </div>

                <h2 id="peminjaman-berhasil-title" class="mt-4 text-lg font-bold text-slate-900">Pengajuan Berhasil Dikirim!</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                    Pengajuan peminjaman Anda berhasil dikirim dan sedang menunggu persetujuan dari laboran.
                </p>

                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-left">
                    <p class="text-sm font-bold text-slate-900" x-text="sukses.nama_aset"></p>

                    <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span x-text="sukses.status_label"></span>
                    </span>

                    <div class="mt-3 grid grid-cols-2 gap-3 border-t border-slate-200/70 pt-3">
                        <div>
                            <p class="text-[11px] text-slate-400">Tanggal penggunaan</p>
                            <p class="mt-0.5 text-xs font-semibold text-slate-800" x-text="sukses.tanggal_label"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">Waktu penggunaan</p>
                            <p class="mt-0.5 text-xs font-semibold text-slate-800" x-text="sukses.waktu_label"></p>
                        </div>
                    </div>

                    <p class="mt-2.5 text-[10px] text-slate-400">Tanggal dan waktu di atas adalah acuan</p>
                </div>

                <div class="mt-5 space-y-2.5">
                    <button type="button" x-on:click="lihatStatus()"
                            class="w-full rounded-xl bg-[#1e40af] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#0f2e6b]">
                        Lihat Status Peminjaman
                    </button>

                    <button type="button" x-on:click="tutupBerhasil()"
                            class="w-full rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200/80">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
