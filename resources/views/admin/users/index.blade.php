@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('header', 'Manajemen Pengguna (Mahasiswa & Laboran)')

@section('content')
<div x-data="{
    openAddModal: false,
    openEditModal: false,
    submitting: false,
    editUser: { id: '', name: '', nim_nip: '', email: '', role: 'mahasiswa' },
    editUrl: '',
    openEdit(user) {
        this.editUser = {
            id: user.id,
            name: user.name,
            nim_nip: user.nim_nip,
            email: user.email,
            role: user.role
        };
        this.editUrl = '{{ url('/admin/users') }}/' + user.id;
        this.openEditModal = true;
    }
}">

    <!-- 3 Kartu Ringkasan Pengguna -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-slate-500 uppercase">Total Pengguna</p>
            <p class="text-3xl font-bold text-[#1E293B] mt-2">{{ $counts['total'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Akun aktif terdaftar</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-[#2552D0] uppercase">Mahasiswa / Praktikan</p>
            <p class="text-3xl font-bold text-[#2552D0] mt-2">{{ $counts['mahasiswa'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Akses katalog & peminjaman</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-emerald-600 uppercase">Laboran / Admin</p>
            <p class="text-3xl font-bold text-emerald-600 mt-2">{{ $counts['laboran'] }}</p>
            <p class="text-xs text-slate-400 mt-1">Akses penuh pengelolaan lab</p>
        </div>
    </div>

    <!-- Container Tabel & Filter -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-[#1E293B]">Daftar Akun Pengguna</h2>
                <p class="text-xs text-slate-500">Kelola akses mahasiswa dan staf laboran sistem SmartLab.</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <!-- Form Pencarian & Filter Role -->
                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-2">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama, NIM/NIP, email..."
                           class="rounded-lg border-slate-300 text-xs sm:text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">

                    <select name="role" onchange="this.form.submit()"
                            class="rounded-lg border-slate-300 text-xs sm:text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                        <option value="">Semua Role</option>
                        <option value="mahasiswa" {{ request('role') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                        <option value="laboran" {{ request('role') === 'laboran' ? 'selected' : '' }}>Laboran</option>
                    </select>
                </form>

                <!-- Tombol Tambah Pengguna -->
                <button @click="openAddModal = true"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-[#2552D0] hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-lg transition shrink-0">
                    <span>+ Tambah Pengguna</span>
                </button>
            </div>
        </div>

        <!-- Tabel Data Pengguna -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-5">Nama Lengkap</th>
                        <th class="py-3.5 px-5">NIM / NIP</th>
                        <th class="py-3.5 px-5">Email Institusi</th>
                        <th class="py-3.5 px-5">Role</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-sm">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5 font-semibold text-[#1E293B]">
                                {{ $user->name }}
                                @if ($user->id === Auth::id())
                                    <span class="ml-1.5 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Anda</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 font-medium text-[#2552D0]">{{ $user->nim_nip }}</td>
                            <td class="py-3.5 px-5 text-slate-600">{{ $user->email }}</td>
                            <td class="py-3.5 px-5">
                                @if ($user->role === 'laboran')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        Laboran / Admin
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-[#2552D0]">
                                        Mahasiswa
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right space-x-3">
                                <button type="button"
                                        @click='openEdit({{ json_encode($user->only(["id", "name", "nim_nip", "email", "role"])) }})'
                                        class="text-xs font-semibold text-[#2552D0] hover:underline">
                                    Edit
                                </button>

                                @if ($user->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline"
                                          id="hapus-pengguna-{{ $user->id }}"
                                          @submit.prevent="$dispatch('open-confirm', {
                                              title: 'Hapus Pengguna?',
                                              message: @js('Akun '.$user->name.' ('.$user->nim_nip.') akan dihapus dari sistem. Tindakan ini tidak dapat dibatalkan.'),
                                              confirmLabel: 'Ya, Hapus',
                                              tone: 'danger',
                                              icon: 'trash',
                                              formId: 'hapus-pengguna-{{ $user->id }}'
                                          })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada data pengguna ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Pengguna -->
    <div x-show="openAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openAddModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-[#1E293B]">Tambah Pengguna Baru</h3>
                <button @click="openAddModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST" @submit="submitting = true" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" placeholder="Contoh: Chintiya Sri Multiani" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">NIM / NIP</label>
                    <input type="text" name="nim_nip" placeholder="Contoh: 240160121015" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email Institusi</label>
                    <input type="email" name="email" placeholder="Contoh: chintiya@smartlab.ac.id" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Role Akses</label>
                    <select name="role" class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                        <option value="mahasiswa">Mahasiswa / Praktikan</option>
                        <option value="laboran">Laboran / Admin</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kata Sandi (Minimal 8 karakter)</label>
                    <input type="password" name="password" placeholder="••••••••" minlength="8" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="openAddModal = false"
                            class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-[#2552D0] hover:bg-blue-700 disabled:opacity-75 rounded-lg">
                        <svg x-show="submitting" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengguna'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Pengguna -->
    <div x-show="openEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openEditModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-[#1E293B]">Edit Data Pengguna</h3>
                <button @click="openEditModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>

            <form :action="editUrl" method="POST" @submit="submitting = true" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editUser.name" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">NIM / NIP</label>
                    <input type="text" name="nim_nip" x-model="editUser.nim_nip" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email Institusi</label>
                    <input type="email" name="email" x-model="editUser.email" required
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Role Akses</label>
                    <select name="role" x-model="editUser.role"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                        <option value="mahasiswa">Mahasiswa / Praktikan</option>
                        <option value="laboran">Laboran / Admin</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kata Sandi Baru <span class="font-normal text-slate-400">(Kosongkan jika tidak diubah)</span></label>
                    <input type="password" name="password" placeholder="Minimal 8 karakter" minlength="8"
                           class="w-full rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="openEditModal = false"
                            class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-[#2552D0] hover:bg-blue-700 disabled:opacity-75 rounded-lg">
                        <svg x-show="submitting" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memperbarui...' : 'Simpan Perubahan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection