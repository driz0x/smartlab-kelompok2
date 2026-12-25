@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')
@section('header', 'Manajemen Pengguna (Mahasiswa & Laboran)')

@section('content')
<div x-data="{
    openAddModal: false,
    openEditModal: false,
    submitting: false,
    editUser: { id: '', name: '', nim_nip: '', email: '', no_whatsapp: '', role: 'mahasiswa' },
    editUrl: '',
    openEdit(user) {
        this.editUser = {
            id: user.id,
            name: user.name,
            nim_nip: user.nim_nip,
            email: user.email,
            no_whatsapp: user.no_whatsapp || '',
            role: user.role
        };
        this.editUrl = '{{ url('/admin/users') }}/' + user.id;
        this.openEditModal = true;
    }
}" @keydown.escape.window="openAddModal = false; openEditModal = false"
     class="w-full min-w-0 max-w-full overflow-x-hidden">

    <!-- 3 Kartu Ringkasan Pengguna -->
    <div class="mb-8 grid w-full min-w-0 grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="w-full min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="break-words text-xs font-semibold uppercase text-slate-500">Total Pengguna</p>
            <p class="mt-2 text-3xl font-bold text-[#1E293B]">{{ $counts['total'] }}</p>
            <p class="mt-1 break-words text-xs text-slate-400">Akun aktif terdaftar</p>
        </div>

        <div class="w-full min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="break-words text-xs font-semibold uppercase text-[#2552D0]">Mahasiswa / Praktikan</p>
            <p class="mt-2 text-3xl font-bold text-[#2552D0]">{{ $counts['mahasiswa'] }}</p>
            <p class="mt-1 break-words text-xs text-slate-400">Akses katalog & peminjaman</p>
        </div>

        <div class="w-full min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="break-words text-xs font-semibold uppercase text-emerald-600">Laboran / Admin</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $counts['laboran'] }}</p>
            <p class="mt-1 break-words text-xs text-slate-400">Akses penuh pengelolaan lab</p>
        </div>
    </div>

    <!-- Container Tabel & Filter -->
    <div class="w-full min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex w-full min-w-0 flex-col justify-between gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center">
            <div class="min-w-0">
                <h2 class="break-words text-base font-bold text-[#1E293B]">Daftar Akun Pengguna</h2>
                <p class="break-words text-xs text-slate-500">Kelola akses mahasiswa dan staf laboran sistem SmartLab.</p>
            </div>

            <div class="flex w-full min-w-0 flex-col items-stretch gap-2.5 sm:flex-row sm:items-center lg:w-auto">
                <!-- Form Pencarian & Filter Role -->
                <form method="GET" action="{{ route('admin.users.index') }}" class="flex w-full min-w-0 flex-col gap-2 sm:flex-row lg:w-auto">
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama, NIM/NIP, email..."
                           class="w-full min-w-0 rounded-lg border-slate-300 text-xs focus:border-[#2552D0] focus:ring-[#2552D0] sm:w-auto sm:text-sm">

                    <select name="role" onchange="this.form.submit()"
                            class="w-full min-w-0 touch-manipulation rounded-lg border-slate-300 text-xs focus:border-[#2552D0] focus:ring-[#2552D0] sm:w-auto sm:text-sm">
                        <option value="">Semua Role</option>
                        <option value="mahasiswa" {{ request('role') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                        <option value="laboran" {{ request('role') === 'laboran' ? 'selected' : '' }}>Laboran</option>
                    </select>
                </form>

                <!-- Tombol Tambah Pengguna -->
                <button type="button" @click="openAddModal = true"
                        class="inline-flex w-full shrink-0 touch-manipulation items-center justify-center gap-2 rounded-lg bg-[#2552D0] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-700 sm:w-auto sm:text-sm">
                    <span>+ Tambah Pengguna</span>
                </button>
            </div>
        </div>

        {{-- Daftar kartu (mobile & tablet) --}}
        <div class="divide-y divide-slate-200 md:hidden">
            @forelse ($users as $user)
                <article class="w-full min-w-0 space-y-3 p-4">
                    <div class="flex w-full min-w-0 flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-sm font-semibold text-[#1E293B]">
                                {{ $user->name }}
                                @if ($user->id === Auth::id())
                                    <span class="ml-1.5 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Anda</span>
                                @endif
                            </p>
                            <p class="mt-0.5 break-all text-[11px] font-medium text-[#2552D0]">NIM {{ $user->nim_nip }}</p>
                            <p class="break-all text-[11px] text-slate-500">{{ $user->email }}</p>
                            @if ($user->no_whatsapp)
                                <p class="break-all text-[11px] text-slate-500">WA: {{ $user->no_whatsapp }}</p>
                            @endif
                        </div>

                        <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $user->role === 'laboran' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-[#2552D0]' }}">
                            {{ $user->role === 'laboran' ? 'Laboran / Admin' : 'Mahasiswa' }}
                        </span>
                    </div>

                    <div class="grid w-full grid-cols-2 gap-2">
                        <button type="button"
                                @click="openEdit(@js($user->only(['id', 'name', 'nim_nip', 'email', 'no_whatsapp', 'role'])))"
                                class="inline-flex w-full touch-manipulation items-center justify-center rounded-lg bg-[#eff6ff] px-3 py-2 text-[11px] font-semibold text-[#2552D0] transition hover:bg-blue-100">
                            Edit
                        </button>

                        @if ($user->id !== Auth::id())
                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="w-full"
                                  id="hapus-pengguna-mobile-{{ $user->id }}"
                                  @submit.prevent="$dispatch('open-confirm', {
                                      title: 'Hapus Pengguna?',
                                      message: @js('Akun '.$user->name.' ('.$user->nim_nip.') akan dihapus dari sistem. Tindakan ini tidak dapat dibatalkan.'),
                                      confirmLabel: 'Ya, Hapus',
                                      tone: 'danger',
                                      icon: 'trash',
                                      formId: 'hapus-pengguna-mobile-{{ $user->id }}'
                                  })">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex w-full touch-manipulation items-center justify-center rounded-lg bg-[#fef2f2] px-3 py-2 text-[11px] font-semibold text-[#b91c1c] transition hover:bg-red-100">
                                    Hapus
                                </button>
                            </form>
                        @else
                            <span class="inline-flex w-full items-center justify-center rounded-lg bg-slate-50 px-3 py-2 text-[11px] font-semibold text-slate-400">
                                Akun Aktif
                            </span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="p-8 text-center text-sm text-slate-400">Tidak ada data pengguna ditemukan.</p>
            @endforelse
        </div>

        {{-- Tabel data pengguna (desktop) --}}
        <div class="hidden w-full min-w-0 overflow-x-auto md:block">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                        <th class="whitespace-nowrap px-5 py-3.5">Nama Lengkap</th>
                        <th class="whitespace-nowrap px-5 py-3.5">NIM / NIP</th>
                        <th class="whitespace-nowrap px-5 py-3.5">Email Institusi</th>
                        <th class="whitespace-nowrap px-5 py-3.5">No. WhatsApp</th>
                        <th class="whitespace-nowrap px-5 py-3.5">Role</th>
                        <th class="whitespace-nowrap px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-sm">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50/70">
                            <td class="break-words px-5 py-3.5 font-semibold text-[#1E293B]">
                                {{ $user->name }}
                                @if ($user->id === Auth::id())
                                    <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Anda</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-medium text-[#2552D0]">{{ $user->nim_nip }}</td>
                            <td class="break-words px-5 py-3.5 text-slate-600">{{ $user->email }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $user->no_whatsapp ?: '-' }}</td>
                            <td class="px-5 py-3.5">
                                @if ($user->role === 'laboran')
                                    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        Laboran / Admin
                                    </span>
                                @else
                                    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-[#2552D0]">
                                        Mahasiswa
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <button type="button"
                                        @click="openEdit(@js($user->only(['id', 'name', 'nim_nip', 'email', 'no_whatsapp', 'role'])))"
                                        class="touch-manipulation text-xs font-semibold text-[#2552D0] hover:underline">
                                    Edit
                                </button>

                                @if ($user->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="ml-3 inline"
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
                                        <button type="submit" class="touch-manipulation text-xs font-semibold text-red-600 hover:underline">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">Tidak ada data pengguna ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Pengguna -->
    <div x-show="openAddModal" x-cloak style="display: none;"
         class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="openAddModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-5 shadow-xl sm:rounded-2xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <h3 class="min-w-0 break-words text-lg font-bold text-[#1E293B]">Tambah Pengguna Baru</h3>
                <button type="button" @click="openAddModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-slate-100 text-lg leading-none text-slate-400 transition hover:bg-slate-200 hover:text-slate-600"
                        aria-label="Tutup">&times;</button>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST" @submit="submitting = true" class="w-full min-w-0 space-y-4">
                @csrf
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                    <input type="text" name="name" placeholder="Contoh: Chintiya Sri Multiani" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">NIM / NIP</label>
                    <input type="text" name="nim_nip" placeholder="Contoh: 240160121015" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Email Institusi</label>
                    <input type="email" name="email" placeholder="Contoh: chintiya@smartlab.ac.id" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nomor WhatsApp <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="tel" name="no_whatsapp" value="{{ old('no_whatsapp') }}" maxlength="25" autocomplete="tel"
                           placeholder="Contoh: 081234567890"
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                    @error('no_whatsapp')
                        <p class="mt-1 text-[10.5px] font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Role Akses</label>
                    <select name="role" class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                        <option value="mahasiswa">Mahasiswa / Praktikan</option>
                        <option value="laboran">Laboran / Admin</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Kata Sandi (Minimal 8 karakter)</label>
                    <input type="password" name="password" placeholder="••••••••" minlength="8" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="grid w-full grid-cols-1 gap-2 pt-2 sm:flex sm:justify-end">
                    <button type="button" @click="openAddModal = false"
                            class="w-full touch-manipulation rounded-lg bg-slate-100 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200 sm:w-auto">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-lg bg-[#2552D0] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-75 sm:w-auto">
                        <svg x-show="submitting" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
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
    <div x-show="openEditModal" x-cloak style="display: none;"
         class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div @click.away="openEditModal = false"
             class="mx-auto max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-5 shadow-xl sm:rounded-2xl sm:p-6">
            <div class="mb-4 flex w-full min-w-0 items-start justify-between gap-3">
                <h3 class="min-w-0 break-words text-lg font-bold text-[#1E293B]">Edit Data Pengguna</h3>
                <button type="button" @click="openEditModal = false"
                        class="flex h-8 w-8 shrink-0 touch-manipulation items-center justify-center rounded-full bg-slate-100 text-lg leading-none text-slate-400 transition hover:bg-slate-200 hover:text-slate-600"
                        aria-label="Tutup">&times;</button>
            </div>

            <form :action="editUrl" method="POST" @submit="submitting = true" class="w-full min-w-0 space-y-4">
                @csrf
                @method('PUT')

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editUser.name" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">NIM / NIP</label>
                    <input type="text" name="nim_nip" x-model="editUser.nim_nip" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Email Institusi</label>
                    <input type="email" name="email" x-model="editUser.email" required
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nomor WhatsApp <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="tel" name="no_whatsapp" x-model="editUser.no_whatsapp" maxlength="25" autocomplete="tel"
                           placeholder="Contoh: 081234567890"
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Role Akses</label>
                    <select name="role" x-model="editUser.role"
                            class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                        <option value="mahasiswa">Mahasiswa / Praktikan</option>
                        <option value="laboran">Laboran / Admin</option>
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Kata Sandi Baru <span class="font-normal text-slate-400">(Kosongkan jika tidak diubah)</span></label>
                    <input type="password" name="password" placeholder="Minimal 8 karakter" minlength="8"
                           class="w-full min-w-0 rounded-lg border-slate-300 text-sm focus:border-[#2552D0] focus:ring-[#2552D0]">
                </div>

                <div class="grid w-full grid-cols-1 gap-2 pt-2 sm:flex sm:justify-end">
                    <button type="button" @click="openEditModal = false"
                            class="w-full touch-manipulation rounded-lg bg-slate-100 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200 sm:w-auto">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="inline-flex w-full touch-manipulation items-center justify-center gap-2 rounded-lg bg-[#2552D0] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-75 sm:w-auto">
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
</div>
@endsection
