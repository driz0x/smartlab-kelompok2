@php
    $mode = $mode ?? 'page';
    $pcs = $pcs ?? collect();
    $aksi = $aksi ?? route('mahasiswa.peminjaman.store');
    $defaultTanggal = $defaultTanggal ?? now()->toDateString();
    $suffix = $mode === 'modal' ? 'modal' : 'halaman';
@endphp

<form method="POST" action="{{ $aksi }}" x-on:submit="kirim($event)" class="space-y-3.5">
    @csrf

    @if ($mode === 'modal')
        <input type="hidden" name="asal_form" value="modal">
    @endif

    <input type="hidden" name="pc_id" x-bind:value="asetId">

    <!-- Pemilih Aset Laboratorium -->
    <div>
        <div class="mb-1 flex items-center justify-between gap-2">
            <label class="text-[11px] font-semibold text-[#475569]">Aset Laboratorium yang Dipinjam</label>
            <span class="text-[9px] font-medium text-[#94a3b8]">Semua kategori &bull; status tersedia</span>
        </div>

        <!-- Ringkasan aset terpilih -->
        <div x-show="asetTampil" x-cloak
             class="flex items-start gap-3 rounded-[12px] border border-[#dbeafe] bg-[#eff6ff] p-2.5">
            <img x-bind:src="asetTampil ? asetTampil.gambar_url : ''"
                 x-bind:alt="asetTampil ? asetTampil.nama_perangkat : 'Foto aset'"
                 class="h-16 w-24 shrink-0 rounded-[10px] bg-white object-cover ring-1 ring-white" loading="lazy" decoding="async">

            <div class="min-w-0 flex-1">
                <p class="truncate text-[12px] font-bold text-[#0f2e6b]" x-text="asetTampil ? asetTampil.nama_perangkat : ''"></p>
                <p class="mt-0.5 truncate text-[10px] font-semibold uppercase tracking-wide text-[#475569]">
                    <span x-text="asetTampil ? asetTampil.kode_pc : ''"></span> &bull;
                    <span x-text="asetTampil ? asetTampil.kategori : ''"></span>
                </p>
                <p class="mt-0.5 truncate text-[10px] text-[#475569]" x-text="labelLokasi(asetTampil)"></p>
            </div>
        </div>

        <div x-show="! asetTampil" x-cloak
             class="rounded-[12px] border border-dashed border-[#e2e8f0] bg-[#f8fafc] px-3 py-4 text-center text-[10.5px] text-[#94a3b8]">
            Pilih salah satu aset lab yang tersedia pada daftar di bawah ini.
        </div>

        <!-- Filter kategori cepat -->
        <div class="scrollbar-slim mt-2 flex gap-1.5 overflow-x-auto pb-1">
            <button type="button" x-on:click="filterKategori = ''"
                    x-bind:class="filterKategori === '' ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200'"
                    class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold transition">
                Semua
            </button>
            @foreach (\App\Models\Pc::KATEGORI as $kategori)
                <button type="button" x-on:click="filterKategori = @js($kategori)"
                        x-bind:class="filterKategori === @js($kategori) ? 'bg-[#1e40af] text-white' : 'bg-[#f1f5f9] text-[#64748b] hover:bg-slate-200'"
                        class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold transition">
                    {{ $kategori }}
                </button>
            @endforeach
        </div>

        <!-- Daftar aset tersedia -->
        <div class="scrollbar-slim mt-1 max-h-52 space-y-1.5 overflow-y-auto rounded-[10px] border border-[#e2e8f0] bg-white p-1.5">
            <template x-for="aset in daftarTampil" x-bind:key="aset.id">
                <button type="button" x-on:click="pilihAset(aset.id)"
                        x-bind:class="asetId === String(aset.id) ? 'border-[#1e40af] bg-[#eff6ff]' : 'border-transparent hover:bg-[#f8fafc]'"
                        class="flex w-full items-center gap-2.5 rounded-[10px] border px-2 py-2 text-left transition">
                    <img x-bind:src="aset.gambar_url" x-bind:alt="aset.nama_perangkat"
                         class="h-10 w-14 shrink-0 rounded-md bg-[#f1f5f9] object-cover" loading="lazy" decoding="async">

                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[11px] font-bold text-[#0f172a]" x-text="aset.nama_perangkat"></span>
                        <span class="block truncate text-[9.5px] font-semibold uppercase tracking-wide text-[#94a3b8]">
                            <span x-text="aset.kode_pc"></span> &bull; <span x-text="aset.kategori"></span>
                        </span>
                        <span class="block truncate text-[9.5px] text-[#64748b]" x-text="labelLokasi(aset)"></span>
                    </span>

                    <svg x-show="asetId === String(aset.id)" x-cloak class="h-4 w-4 shrink-0 text-[#1e40af]"
                         fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                    </svg>
                </button>
            </template>

            <p x-show="daftarTampil.length === 0" x-cloak
               class="px-2 py-4 text-center text-[10.5px] text-[#94a3b8]">
                Tidak ada aset tersedia pada kategori ini.
            </p>
        </div>

        @if ($pcs->isEmpty())
            <p class="mt-1.5 text-[10px] font-medium text-[#b45309]">
                Belum ada aset laboratorium yang tersedia saat ini. Silakan cek kembali nanti.
            </p>
        @endif
    </div>

    <!-- Jadwal -->
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="{{ $suffix }}-tanggal-pinjam" class="mb-1 block text-[11px] font-semibold text-[#475569]">Tanggal Pemakaian</label>
            <input type="date" id="{{ $suffix }}-tanggal-pinjam" name="tanggal_pinjam"
                   value="{{ old('tanggal_pinjam', $defaultTanggal) }}"
                   min="{{ now()->toDateString() }}" required
                   class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] text-[#0f172a] focus:border-[#1e40af] focus:ring-[#1e40af]">
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label for="{{ $suffix }}-jam-mulai" class="mb-1 block text-[11px] font-semibold text-[#475569]">Jam Mulai</label>
                <input type="time" id="{{ $suffix }}-jam-mulai" name="jam_mulai" value="{{ old('jam_mulai') }}" required
                       class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] text-[#0f172a] focus:border-[#1e40af] focus:ring-[#1e40af]">
            </div>
            <div>
                <label for="{{ $suffix }}-jam-selesai" class="mb-1 block text-[11px] font-semibold text-[#475569]">Jam Selesai</label>
                <input type="time" id="{{ $suffix }}-jam-selesai" name="jam_selesai" value="{{ old('jam_selesai') }}" required
                       class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] text-[#0f172a] focus:border-[#1e40af] focus:ring-[#1e40af]">
            </div>
        </div>
    </div>

    <div>
        <label for="{{ $suffix }}-dosen-pembimbing" class="mb-1 block text-[11px] font-semibold text-[#475569]">Dosen Pembimbing</label>
        <input type="text" id="{{ $suffix }}-dosen-pembimbing" name="dosen_pembimbing" value="{{ old('dosen_pembimbing') }}"
               maxlength="100" required placeholder="Contoh: Fathoni, M.Kom."
               class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] text-[#0f172a] placeholder:text-[#94a3b8] focus:border-[#1e40af] focus:ring-[#1e40af]">
    </div>

    <div>
        <div class="mb-1 flex items-center justify-between">
            <label for="{{ $suffix }}-keperluan" class="text-[11px] font-semibold text-[#475569]">Tujuan Penggunaan Aset</label>
            <span class="text-[9px] font-medium text-[#94a3b8]">Maks. 500 karakter</span>
        </div>
        <textarea id="{{ $suffix }}-keperluan" name="keperluan" rows="3" maxlength="500" required
                  placeholder="Praktikum jaringan, presentasi sidang proyektor, atau peminjaman laptop kegiatan akademik."
                  class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] leading-relaxed text-[#0f172a] placeholder:text-[#94a3b8] focus:border-[#1e40af] focus:ring-[#1e40af]">{{ old('keperluan') }}</textarea>
    </div>

    <!-- SOP -->
    <div class="rounded-[12px] border border-[#e2e8f0] bg-[#f8fafc] p-3.5">
        <p class="text-[11px] font-bold uppercase tracking-wide text-[#475569]">Standar Operasional Prosedur</p>

        <ul class="mt-2 space-y-1.5 text-[11px] leading-relaxed text-[#475569]">
            <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#1e40af]"></span>Menggunakan aset laboratorium sesuai keperluan akademik dan tidak untuk kepentingan pribadi.</li>
            <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#1e40af]"></span>Menjaga kebersihan aset serta tidak mengubah konfigurasi perangkat keras maupun jaringan.</li>
            <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#1e40af]"></span>Melaporkan kerusakan atau kendala aset kepada laboran sebelum meninggalkan ruang.</li>
            <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-[#1e40af]"></span>Menyelesaikan sesi peminjaman sesuai jadwal dan mengembalikan aset pada tempatnya.</li>
        </ul>

        <label class="mt-3 flex cursor-pointer items-start gap-2.5 rounded-[10px] border border-[#dbeafe] bg-white p-2.5">
            <input type="checkbox" name="sop_setuju" value="1" x-model="setuju"
                   class="mt-0.5 h-4 w-4 rounded border-[#cbd5e1] text-[#1e40af] focus:ring-[#1e40af]">
            <span class="text-[10.5px] leading-relaxed text-[#475569]">
                Saya telah membaca dan memahami <span class="font-semibold text-[#0f2e6b]">SOP Peminjaman Aset Laboratorium SmartLab</span>
                serta bersedia bertanggung jawab atas kondisi aset dan seluruh konfigurasi sistem yang saya gunakan.
            </span>
        </label>
    </div>

    <button type="submit" x-bind:disabled="! setuju || mengirim || ! asetId"
            x-bind:class="(! setuju || mengirim || ! asetId) ? 'cursor-not-allowed bg-[#cbd5e1] text-white' : 'bg-[#1e40af] text-white hover:bg-[#1d4ed8]'"
            class="flex w-full items-center justify-center gap-2 rounded-[12px] px-4 py-3 text-[13px] font-bold transition">
        <svg x-show="mengirim" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span x-text="mengirim ? 'Mengirim pengajuan…' : 'Pinjam Aset Ini'"></span>
    </button>

    <p x-show="! asetId" x-cloak class="text-center text-[10px] font-medium text-[#94a3b8]">
        Pilih aset laboratorium terlebih dahulu untuk mengaktifkan tombol pengajuan.
    </p>
    <p x-show="asetId && ! setuju" x-cloak class="text-center text-[10px] font-medium text-[#94a3b8]">
        Centang persetujuan SOP terlebih dahulu untuk mengaktifkan tombol pengajuan.
    </p>
</form>
