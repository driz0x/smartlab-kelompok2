<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — SmartLab</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Scripts & Tailwind -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-[#0F172A] flex justify-center antialiased"
      style="font-family: 'Plus Jakarta Sans', sans-serif;">

    <!-- Container Mobile-First (Tampilan Penuh di HP, Terpusat Rapi di Desktop) -->
    <div class="w-full max-w-[430px] min-h-screen bg-white shadow-sm flex flex-col"
         x-data="{
             role: 'mahasiswa',
             showPassword: false,
             loading: false,
             ssoNotice: false
         }">

        <!-- Zona Atas: Header & Brand SmartLab (#F4F6FA) -->
        <div class="bg-[#F4F6FA] pt-10 pb-8 px-6 text-center">
            <!-- Ikon App Rounded Blue dengan Labu Ukur -->
            <div class="mx-auto w-16 h-16 rounded-[18px] bg-gradient-to-b from-[#3B66F5] to-[#1D4ED8] flex items-center justify-center shadow-lg shadow-blue-600/25">
                <svg class="w-8 h-8 text-white" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M9 3v2h1v4.28L5.22 17.5A2.25 2.25 0 007.17 21h9.66a2.25 2.25 0 001.95-3.5L14 9.28V5h1V3H9zm3 7.5l3.15 5.5H8.85L12 10.5z"/>
                </svg>
            </div>

            <!-- Nama Aplikasi + Status Dot Hijau -->
            <div class="mt-4 flex items-center justify-center">
                <h1 class="text-[26px] font-extrabold tracking-tight text-[#0F172A] leading-none">
                    Smart<span class="text-[#1D4ED8]">Lab</span>
                </h1>
                <span class="ml-1.5 inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/15">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </span>
            </div>

            <!-- Subtitle -->
            <p class="mt-2.5 text-xs text-slate-500 leading-relaxed max-w-[260px] mx-auto">
                Sistem Inventaris, Reservasi &amp;<br>
                Maintenance Laboratorium Komputer
            </p>
        </div>

        <!-- Zona Bawah: Card Form Login -->
        <div class="flex-1 bg-white px-5 py-6">
            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-[0_2px_16px_rgba(15,23,42,0.04)]">

                <!-- Pemilih Tipe Akses Pengguna -->
                <div class="mb-5">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">
                        Tipe Akses Pengguna
                    </label>
                    <div class="grid grid-cols-2 gap-1 p-1 bg-[#F1F5F9] rounded-xl">
                        <button type="button"
                                @click="role = 'mahasiswa'"
                                :class="role === 'mahasiswa'
                                    ? 'bg-white text-[#0F172A] font-semibold shadow-sm'
                                    : 'text-slate-500 hover:text-[#0F172A] font-medium'"
                                class="py-2.5 px-2 text-xs rounded-lg transition-all duration-150">
                            Mahasiswa / Praktikan
                        </button>
                        <button type="button"
                                @click="role = 'laboran'"
                                :class="role === 'laboran'
                                    ? 'bg-white text-[#0F172A] font-semibold shadow-sm'
                                    : 'text-slate-500 hover:text-[#0F172A] font-medium'"
                                class="py-2.5 px-2 text-xs rounded-lg transition-all duration-150">
                            Laboran / Admin
                        </button>
                    </div>
                </div>

                <!-- Alert Error Autentikasi -->
                @if ($errors->any())
                    <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 flex items-start gap-2 text-red-700 text-xs">
                        <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ $errors->first('login') ?: 'NIM/NIP, email, atau kata sandi tidak sesuai.' }}</span>
                    </div>
                @endif

                <!-- Alert Info SSO -->
                <div x-show="ssoNotice" x-cloak
                     class="mb-4 p-3 rounded-xl bg-blue-50 border border-blue-200 text-[#1D4ED8] text-xs flex items-start justify-between gap-2">
                    <span>Integrasi SSO Universitas / Google Kampus sedang disiapkan. Silakan masuk menggunakan NIM/NIP atau Email.</span>
                    <button type="button" @click="ssoNotice = false" class="font-bold text-sm leading-none">&times;</button>
                </div>

                <!-- Form Utama -->
                <form method="POST" action="{{ route('login') }}" @submit="loading = true" class="space-y-4">
                    @csrf

                    <!-- Input NIM / NIP / Email Institusi -->
                    <div>
                        <label for="login" class="block text-xs font-bold text-[#0F172A] mb-1.5">
                            NIM / NIP / Email Institusi
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <input id="login"
                                   type="text"
                                   name="login"
                                   value="{{ old('login') }}"
                                   required
                                   autofocus
                                   :placeholder="role === 'mahasiswa' ? 'Contoh: 2108561001' : 'Contoh: 198801012020'"
                                   class="w-full h-12 pl-10 pr-3.5 bg-[#F8FAFC] border border-slate-200 rounded-xl text-sm text-[#0F172A] placeholder:text-slate-400 focus:bg-white focus:border-[#1D4ED8] focus:ring-2 focus:ring-[#1D4ED8]/15 transition">
                        </div>
                        <p class="mt-1.5 text-[11px] text-slate-400 leading-normal">
                            Mahasiswa: NIM. Laboran/Admin: NIP atau email institusi.
                        </p>
                    </div>

                    <!-- Input Kata Sandi -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-[#0F172A]">
                                Kata Sandi
                            </label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#1D4ED8] hover:underline">
                                    Lupa Sandi?
                                </a>
                            @endif
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <input id="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   name="password"
                                   required
                                   autocomplete="current-password"
                                   placeholder="••••••••••••"
                                   class="w-full h-12 pl-10 pr-10 bg-[#F8FAFC] border border-slate-200 rounded-xl text-sm text-[#0F172A] placeholder:text-slate-400 focus:bg-white focus:border-[#1D4ED8] focus:ring-2 focus:ring-[#1D4ED8]/15 transition">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                                <svg x-show="!showPassword" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Checkbox Ingat Saya -->
                    <div class="flex items-center pt-0.5">
                        <input id="remember_me"
                               type="checkbox"
                               name="remember"
                               checked
                               class="w-4 h-4 rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]">
                        <label for="remember_me" class="ml-2.5 text-xs font-medium text-slate-600">
                            Ingat saya di perangkat ini
                        </label>
                    </div>

                    <!-- Tombol Login dengan Animasi Buffering -->
                    <div class="pt-1">
                        <button type="submit"
                                :disabled="loading"
                                :class="loading ? 'opacity-80 cursor-not-allowed' : 'hover:bg-blue-800'"
                                class="w-full h-12 bg-[#1D4ED8] text-white text-sm font-semibold rounded-xl flex items-center justify-center gap-2 transition duration-150 shadow-sm">
                            <svg x-show="loading" x-cloak class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span x-text="loading ? 'Memproses...' : 'Login'"></span>
                        </button>
                    </div>
                </form>

                <!-- Divider ATAU MASUK VIA -->
                <div class="my-5 flex items-center">
                    <div class="flex-1 border-t border-slate-100"></div>
                    <span class="px-3 text-[10px] font-semibold tracking-widest text-slate-400 uppercase">
                        Atau Masuk Via
                    </span>
                    <div class="flex-1 border-t border-slate-100"></div>
                </div>

                <!-- Tombol SSO Universitas / Google Kampus -->
                <button type="button"
                        @click="ssoNotice = true"
                        class="w-full h-12 bg-white hover:bg-slate-50 text-[#0F172A] border border-slate-200 text-xs sm:text-sm font-semibold rounded-xl flex items-center justify-center gap-2.5 transition">
                    <!-- Logo Google Multi-warna -->
                    <svg class="w-4 h-4" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                        <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.615 24 12.255 24z"/>
                        <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"/>
                        <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.64 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                    </svg>
                    <span>SSO Universitas / Google Kampus</span>
                </button>

            </div>
        </div>
    </div>

</body>
</html>