@php($isEdit = $prefix === 'edit')

<div>
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Kode / No. Inventaris</label>
    <input type="text" name="kode_pc" placeholder="Contoh: PC-LAB1-04" required
           @if ($isEdit) x-model="editPc.kode_pc" @else value="{{ old('kode_pc') }}" @endif
           class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
</div>

<div>
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Nama Perangkat</label>
    <input type="text" name="nama_perangkat" placeholder="Contoh: PC Desktop OptiPlex 7010" required
           @if ($isEdit) x-model="editPc.nama_perangkat" @else value="{{ old('nama_perangkat') }}" @endif
           class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
</div>

<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Kategori</label>
        <select name="kategori" required
                @if ($isEdit) x-model="editPc.kategori" @endif
                class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
            @foreach (\App\Models\Pc::KATEGORI as $kategori)
                <option value="{{ $kategori }}" @if (! $isEdit) {{ old('kategori', 'PC & Komputer') === $kategori ? 'selected' : '' }} @endif>{{ $kategori }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Status</label>
        <select name="status" required
                @if ($isEdit) x-model="editPc.status" @endif
                class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
            <option value="tersedia" @if (! $isEdit) {{ old('status', 'tersedia') === 'tersedia' ? 'selected' : '' }} @endif>Tersedia</option>
            <option value="dipinjam" @if (! $isEdit) {{ old('status') === 'dipinjam' ? 'selected' : '' }} @endif>Dipinjam</option>
            <option value="maintenance" @if (! $isEdit) {{ old('status') === 'maintenance' ? 'selected' : '' }} @endif>Perbaikan</option>
        </select>
    </div>
</div>

<div class="grid grid-cols-2 gap-3">
    <div>
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Lokasi Ruangan</label>
        <input type="text" name="lokasi" placeholder="Contoh: Lab Komputer 1" required
               @if ($isEdit) x-model="editPc.lokasi" @else value="{{ old('lokasi', 'Lab Komputer 1') }}" @endif
               class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-[#475569]">Nomor Meja</label>
        <input type="text" name="nomor_meja" placeholder="Contoh: 04"
               @if ($isEdit) x-model="editPc.nomor_meja" @else value="{{ old('nomor_meja') }}" @endif
               class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">
    </div>
</div>

<div>
    <label class="mb-1 block text-xs font-semibold text-[#475569]">Spesifikasi</label>
    <textarea name="spesifikasi" rows="2" placeholder="Contoh: Intel Core i7, RAM 16GB, SSD 512GB"
              @if ($isEdit) x-model="editPc.spesifikasi" @endif
              class="w-full rounded-xl border-[#e2e8f0] text-sm focus:border-[#1e40af] focus:ring-[#1e40af]">{{ $isEdit ? '' : old('spesifikasi') }}</textarea>
</div>
