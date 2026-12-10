@extends('layouts.admin')

@section('title', 'Dashboard Laboran')
@section('header', 'Ringkasan Statistik & Aset PC')

@section('content')
<div x-data="{ openModal: false, submitting: false }" x-cloak>

    <!-- 4 Kartu Ringkasan Statistik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <!-- Total Aset -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-slate-500 uppercase">Total Aset PC</p>
            <p class="text-3xl font-bold text-[#1E293B] mt-2">{{ $stats['total'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Seluruh unit terdaftar</p>
        </div>

        <!-- Tersedia -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-emerald-600 uppercase">Tersedia</p>
            <p class="text-3xl font-bold text-emerald-600 mt-2">{{ $stats['tersedia'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Siap digunakan praktikum</p>
        </div>

        <!-- Sedang Dipinjam -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-amber-600 uppercase">Sedang Dipinjam</p>
            <p class="text-3xl font-bold text-amber-600 mt-2">{{ $stats['dipinjam'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Aktif digunakan mahasiswa</p>
        </div>

        <!-- Perlu Maintenance -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-red-600 uppercase">Perlu Maintenance</p>
            <p class="text-3xl font-bold text-red-600 mt-2">{{ $stats['maintenance'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Dalam perbaikan / kendala</p>
        </div>
    </div>

    <!-- Header Tabel + Tombol Tambah PC -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-[#1E293B]">Daftar Perangkat Laboratorium</h2>
                <p class="text-xs text-slate-500">Kelola ketersediaan dan status kondisi PC secara real-time.</p>
            </div>
            <button @click="openModal = true"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#2552D0] hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition">
                <span>+ Tambah Aset PC</span>
            </button>
        </div>

        <!-- Tabel Data PC -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-5">Kode PC</th>
                        <th class="py-3.5 px-5">Nama Perangkat</th>
                        <th class="py-3.5 px-5">Spesifikasi</th>
                        <th class="py-3.5 px-5">Lokasi</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-sm">
                    @forelse ($pcs as $pc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5 font-semibold text-[#2552D0]">{{ $pc->kode_pc }}</td>
                            <td class="py-3.5 px-5 font-medium text-[#1E293B]">{{ $pc->nama_perangkat }}</td>
                            <td class="py-3.5 px-5 text-slate-500 max-w-xs truncate">{{ $pc->spesifikasi ?? '-' }}</td>
                            <td class="py-3.5 px-5 text-slate-600">{{ $pc->lokasi }}</td>
                            <td class="py-3.5 px-5">
                                <!-- Ubah Status Langsung -->
                                <form action="{{ route('admin.pcs.updateStatus', $pc) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()"
                                        class="text-xs font-semibold rounded-full px-3 py-1 border-0 cursor-pointer focus:ring-2 focus:ring-[#2552D0]
                                        {{ $pc->status === 'tersedia' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                        {{ $pc->status === 'dipinjam' ? 'bg-amber-100 text-amber-700' : '' }}
                                        {{ $pc->status === 'maintenance' ? 'bg-red-100 text-red-700' : '' }}">
                                        <option value="tersedia" {{ $pc->status === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                                        <option value="dipinjam" {{ $pc->status === 'dipinjam' ? 'selected' : '' }}>Dipinjam</option>
                                        <option value="maintenance" {{ $pc->status === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                                    </select>
                                </form>
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                <form action="{{ route('admin.pcs.destroy', $pc) }}" method="POST" onsubmit="return confirm('Hapus perangkat {{ $pc->kode_pc }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">Belum ada data perangkat PC.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Aset PC -->
    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-[#1E293B]">Tambah Perangkat PC Baru</h3>
                <button @click="openModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form action="{{ route('admin.pcs.store') }}" method="POST" @submit="submitting = true" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kode PC</label>
                    <input type="text" name="kode_pc" placeholder="Contoh: PC-LAB1-04" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Perangkat</label>
                    <input type="text" name="nama_perangkat" placeholder="Contoh: Workstation RPL 04" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Ruangan</label>
                    <input type="text" name="lokasi" value="Lab Komputer 1" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Spesifikasi</label>
                    <textarea name="spesifikasi" rows="2" placeholder="Contoh: Intel Core i7, RAM 16GB, SSD 512GB"
                              class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status Awal</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                        <option value="tersedia">Tersedia</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="openModal = false"
                            class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-[#2552D0] hover:bg-blue-700 disabled:opacity-75 rounded-lg">
                        <svg x-show="submitting" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perangkat'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection