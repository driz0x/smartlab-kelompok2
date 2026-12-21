@php($isEdit = $prefix === 'edit')

<div class="min-w-0">
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Kode / No. Inventaris</label>
    <input type="text" name="kode_pc" placeholder="Contoh: PC-LAB1-04" required
           @if ($isEdit) x-model="editPc.kode_pc" @else value="{{ old('kode_pc') }}" @endif
           class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
</div>

<div class="min-w-0">
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Nama Perangkat</label>
    <input type="text" name="nama_perangkat" placeholder="Contoh: PC Desktop OptiPlex 7010" required
           @if ($isEdit) x-model="editPc.nama_perangkat" @else value="{{ old('nama_perangkat') }}" @endif
           class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
</div>

<div class="grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
    <div class="min-w-0">
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Kategori</label>
        <select name="kategori" required
                @if ($isEdit) x-model="editPc.kategori" @endif
                class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
            @foreach (\App\Models\Pc::KATEGORI as $kategori)
                <option value="{{ $kategori }}" @if (! $isEdit) {{ old('kategori', 'PC & Komputer') === $kategori ? 'selected' : '' }} @endif>{{ $kategori }}</option>
            @endforeach
        </select>
    </div>

    <div class="min-w-0">
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Status</label>
        <select name="status" required
                @if ($isEdit) x-model="editPc.status" @endif
                class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
            <option value="tersedia" @if (! $isEdit) {{ old('status', 'tersedia') === 'tersedia' ? 'selected' : '' }} @endif>Tersedia</option>
            <option value="dipinjam" @if (! $isEdit) {{ old('status') === 'dipinjam' ? 'selected' : '' }} @endif>Dipinjam</option>
            <option value="maintenance" @if (! $isEdit) {{ old('status') === 'maintenance' ? 'selected' : '' }} @endif>Perbaikan</option>
        </select>
    </div>
</div>

<div class="grid w-full min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
    <div class="min-w-0">
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Lokasi Ruangan</label>
        <input type="text" name="lokasi" placeholder="Contoh: Lab Komputer 1" required
               @if ($isEdit) x-model="editPc.lokasi" @else value="{{ old('lokasi', 'Lab Komputer 1') }}" @endif
               class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
    </div>

    <div class="min-w-0">
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Nomor Meja</label>
        <input type="text" name="nomor_meja" placeholder="Contoh: 04"
               @if ($isEdit) x-model="editPc.nomor_meja" @else value="{{ old('nomor_meja') }}" @endif
               class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
    </div>
</div>

<div class="min-w-0">
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Spesifikasi</label>
    <textarea name="spesifikasi" rows="2" placeholder="Contoh: Intel Core i7, RAM 16GB, SSD 512GB"
              @if ($isEdit) x-model="editPc.spesifikasi" @endif
              class="w-full min-w-0 rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">{{ $isEdit ? '' : old('spesifikasi') }}</textarea>
</div>

<div class="min-w-0">
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Foto Aset</label>
    <p class="mb-1.5 break-words text-[10px] leading-relaxed text-[#94a3b8]">
        JPG/PNG/WEBP, maks. 3 MB. Kosongkan untuk memakai ilustrasi default sesuai kategori aset.
    </p>

    @if ($isEdit)
        <div class="mb-2 flex w-full min-w-0 flex-wrap items-center gap-3 rounded-xl border border-[#e2e8f0] bg-[#f8fafc] p-2">
            <img x-bind:src="editPc.gambar_url || '{{ asset('images/assets/pc.svg') }}'" alt="Foto aset saat ini"
                 class="h-14 w-20 shrink-0 rounded-lg bg-white object-cover ring-1 ring-[#e2e8f0]" loading="lazy" decoding="async">

            <label class="flex min-w-0 cursor-pointer items-center gap-2 text-[11px] font-semibold text-[#b91c1c]">
                <input type="checkbox" name="hapus_gambar" value="1"
                       class="h-3.5 w-3.5 shrink-0 touch-manipulation rounded border-[#cbd5e1] text-[#b91c1c] focus:ring-red-300">
                Hapus foto saat ini
            </label>
        </div>
    @endif

    <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp"
           class="block w-full cursor-pointer touch-manipulation rounded-xl border border-[#e2e8f0] bg-white text-xs text-[#475569] file:mr-3 file:cursor-pointer file:border-0 file:bg-[#eff6ff] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#1e40af]">
</div>
