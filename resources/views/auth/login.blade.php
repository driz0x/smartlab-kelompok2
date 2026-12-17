<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f7f8fb">
    <title>Masuk — SmartLab</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:400,700&display=swap" rel="stylesheet" />

    <!-- Scripts & Tailwind -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }

        /* Placeholder NIM/NIP pada desain memakai JetBrains Mono. */
        .text-input-mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            letter-spacing: -0.337px;
        }

        /* Tekstur grid halus pada header (frame "Star", node 6125:4226). */
        .login-head-grid {
            background-image:
                linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px);
            background-size: 26px 26px;
            -webkit-mask-image: radial-gradient(ellipse 80% 70% at 50% 0%, #000 30%, transparent 78%);
            mask-image: radial-gradient(ellipse 80% 70% at 50% 0%, #000 30%, transparent 78%);
        }
    </style>
</head>
<body class="flex min-h-screen w-full justify-center overflow-x-hidden bg-[#eef2f8] text-[#0f172a] antialiased"
      style="font-family: 'Plus Jakarta Sans', sans-serif;">

    {{-- Kolom aplikasi: penuh di HP (360px–430px), terpusat rapi di desktop. --}}
    <div class="flex w-full max-w-[430px] flex-col overflow-hidden bg-white shadow-[0_24px_70px_-40px_rgba(15,23,42,0.35)] sm:my-8 sm:min-h-[calc(100vh_-_4rem)] sm:rounded-[28px] sm:border sm:border-white/70"
         x-data="{
             showPassword: false,
             loading: false
         }">

        {{-- ================= Header Branding (Head 6125:4225) ================= --}}
        <header class="relative overflow-hidden bg-[#f7f8fb] px-6 pb-5 pt-[72px] text-center">
            <div class="login-head-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <div class="pointer-events-none absolute left-1/2 top-4 h-40 w-40 -translate-x-1/2 rounded-full bg-[#2578ff]/10 blur-[32px]" aria-hidden="true"></div>

            <div class="relative flex flex-col items-center">
                <x-smartlab-logo size="lg" stacked />

                <p class="mt-3 max-w-[232px] text-[12.5px] leading-[20.3px] text-[#64748b]">
                    Sistem Inventaris, Reservasi &amp;<br>
                    Maintenance Laboratorium Komputer
                </p>
            </div>
        </header>

        {{-- ================= Kartu Login (Main Card 6125:4649) ================= --}}
        <main class="relative flex-1 bg-white px-4 pb-10 pt-6">
            <section class="rounded-2xl border border-[#e2e8f0]/90 bg-white p-5 shadow-[0_10px_25px_-5px_rgba(15,23,42,0.06),0_8px_10px_-6px_rgba(15,23,42,0.03)]">

                {{-- Status sesi (mis. tautan reset sandi berhasil dikirim) --}}
                @if (session('status'))
                    <div role="status"
                         class="mb-4 flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-emerald-700">
                        <svg class="mt-px h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.5l2 2 4-4.5M12 21a9 9 0 100-18 9 9 0 000 18z" />
                        </svg>
                        <p class="min-w-0 break-words text-[11.5px] font-medium leading-relaxed">{{ session('status') }}</p>
                    </div>
                @endif

                {{-- Alert error validasi Laravel --}}
                @if ($errors->any())
                    <div role="alert"
                         class="mb-4 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 p-3 text-red-700">
                        <svg class="mt-px h-4 w-4 shrink-0 text-red-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.5m0 3h.01M12 21a9 9 0 100-18 9 9 0 000 18z" />
                        </svg>
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-[11.5px] font-bold">Gagal masuk</p>
                            @foreach ($errors->all() as $error)
                                <p class="break-words text-[11.5px] leading-[16.5px]">{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Form login: atribut & name tidak diubah agar sesuai LoginRequest --}}
                <form id="login-form"
                      method="POST"
                      action="{{ route('login') }}"
                      @submit="loading = true"
                      :aria-busy="loading ? 'true' : 'false'">

                    @csrf

                    {{-- Identitas (NIM / NIP / Email Institusi) --}}
                    <div>
                        <label for="login" class="block text-[12.5px] font-semibold leading-[18.75px] text-[#334155]">
                            NIM / NIP / Email Institusi
                        </label>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-[15.6px] flex items-center text-[#94a3b8]" aria-hidden="true">
                                <svg class="h-[15.833px] w-[15.833px]" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z" />
                                </svg>
                            </span>

                            <input id="login"
                                   type="text"
                                   name="login"
                                   value="{{ old('login') }}"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   aria-describedby="login-hint"
                                   placeholder="Contoh: 198801012005011001"
                                   class="text-input-mono h-11 w-full rounded-xl border border-[#e2e8f0] bg-[#f8fafc]/70 py-[13px] pl-[41px] pr-[13px] text-[13.5px] text-[#0f172a] placeholder:text-[#94a3b8] transition focus:border-[#1e40af] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1e40af]/15">
                        </div>

                        <p id="login-hint" class="mt-1.5 pl-1 text-[11px] leading-[16.5px] text-[#64748b]">
                            Mahasiswa: NIM. Laboran/Admin: NIP atau email institusi.
                        </p>
                    </div>

                    {{-- Kata sandi --}}
                    <div class="mt-4">
                        <div class="flex items-center justify-between gap-2">
                            <label for="password" class="block text-[12.5px] font-semibold leading-[18.75px] text-[#334155]">
                                Kata Sandi
                            </label>

                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}"
                                   class="rounded text-[11.5px] font-medium leading-[17.25px] text-[#2563eb] transition hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1e40af]/30">
                                    Lupa Sandi?
                                </a>
                            @endif
                        </div>

                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-[17.2px] flex items-center text-[#94a3b8]" aria-hidden="true">
                                <svg class="h-[16.625px] w-[12.667px]" viewBox="0 0 12.6667 16.625" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M1.58333 16.625C1.14792 16.625 0.775174 16.47 0.465104 16.1599C0.155035 15.8498 0 15.4771 0 15.0417V7.125C0 6.68958 0.155035 6.31684 0.465104 6.00677C0.775174 5.6967 1.14792 5.54167 1.58333 5.54167H2.375V3.95833C2.375 2.86319 2.76094 1.92969 3.53281 1.15781C4.30469 0.385937 5.23819 0 6.33333 0C7.42847 0 8.36198 0.385937 9.13385 1.15781C9.90573 1.92969 10.2917 2.86319 10.2917 3.95833V5.54167H11.0833C11.5187 5.54167 11.8915 5.6967 12.2016 6.00677C12.5116 6.31684 12.6667 6.68958 12.6667 7.125V15.0417C12.6667 15.4771 12.5116 15.8498 12.2016 16.1599C11.8915 16.47 11.5187 16.625 11.0833 16.625H1.58333M1.58333 15.0417H11.0833V7.125H1.58333V15.0417M6.33333 12.6667C6.76875 12.6667 7.14149 12.5116 7.45156 12.2016C7.76163 11.8915 7.91667 11.5187 7.91667 11.0833C7.91667 10.6479 7.76163 10.2752 7.45156 9.9651C7.14149 9.65504 6.76875 9.5 6.33333 9.5C5.89792 9.5 5.52517 9.65504 5.2151 9.9651C4.90503 10.2752 4.75 10.6479 4.75 11.0833C4.75 11.5187 4.90503 11.8915 5.2151 12.2016C5.52517 12.5116 5.89792 12.6667 6.33333 12.6667M3.95833 5.54167H8.70833V3.95833C8.70833 3.29861 8.47743 2.73785 8.01562 2.27604C7.55382 1.81424 6.99306 1.58333 6.33333 1.58333C5.67361 1.58333 5.11285 1.81424 4.65104 2.27604C4.18924 2.73785 3.95833 3.29861 3.95833 3.95833V5.54167M1.58333 15.0417V7.125V15.0417Z" />
                                </svg>
                            </span>

                            <input id="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   name="password"
                                   required
                                   autocomplete="current-password"
                                   placeholder="••••••••••••"
                                   class="text-input-mono h-11 w-full rounded-xl border border-[#e2e8f0] bg-[#f8fafc]/70 py-[13px] pl-[41px] pr-[45px] text-[13.5px] text-[#0f172a] placeholder:text-[#94a3b8] transition focus:border-[#1e40af] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#1e40af]/15">

                            <button type="button"
                                    @click="showPassword = ! showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    :aria-pressed="showPassword"
                                    class="absolute right-1.5 top-1/2 flex h-[30px] w-[30px] -translate-y-1/2 items-center justify-center rounded-lg text-[#94a3b8] transition hover:bg-[#f1f5f9] hover:text-[#475569] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1e40af]/25">
                                {{-- Mata terbuka (asset Figma 6125:4692) --}}
                                <svg x-show="! showPassword" class="h-[11.875px] w-[17.4167px]" viewBox="0 0 17.4167 11.875" fill="currentColor" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <path d="M8.70833 9.5C9.69792 9.5 10.5391 9.15365 11.2318 8.46094C11.9245 7.76823 12.2708 6.92708 12.2708 5.9375C12.2708 4.94792 11.9245 4.10677 11.2318 3.41406C10.5391 2.72135 9.69792 2.375 8.70833 2.375C7.71875 2.375 6.8776 2.72135 6.1849 3.41406C5.49219 4.10677 5.14583 4.94792 5.14583 5.9375C5.14583 6.92708 5.49219 7.76823 6.1849 8.46094C6.8776 9.15365 7.71875 9.5 8.70833 9.5M8.70833 8.075C8.11458 8.075 7.6099 7.86719 7.19427 7.45156C6.77865 7.03594 6.57083 6.53125 6.57083 5.9375C6.57083 5.34375 6.77865 4.83906 7.19427 4.42344C7.6099 4.00781 8.11458 3.8 8.70833 3.8C9.30208 3.8 9.80677 4.00781 10.2224 4.42344C10.638 4.83906 10.8458 5.34375 10.8458 5.9375C10.8458 6.53125 10.638 7.03594 10.2224 7.45156C9.80677 7.86719 9.30208 8.075 8.70833 8.075M8.70833 11.875C6.78194 11.875 5.02708 11.3373 3.44375 10.262C1.86042 9.18663 0.7125 7.74514 0 5.9375C0.7125 4.12986 1.86042 2.68837 3.44375 1.61302C5.02708 0.537674 6.78194 0 8.70833 0C10.6347 0 12.3896 0.537674 13.9729 1.61302C15.5562 2.68837 16.7042 4.12986 17.4167 5.9375C16.7042 7.74514 15.5562 9.18663 13.9729 10.262C12.3896 11.3373 10.6347 11.875 8.70833 11.875M8.70833 5.9375M8.70833 10.2917C10.1993 10.2917 11.5682 9.89913 12.8151 9.11406C14.062 8.32899 15.0153 7.27014 15.675 5.9375C15.0153 4.60486 14.062 3.54601 12.8151 2.76094C11.5682 1.97587 10.1993 1.58333 8.70833 1.58333C7.21736 1.58333 5.84844 1.97587 4.60156 2.76094C3.35469 3.54601 2.40139 4.60486 1.74167 5.9375C2.40139 7.27014 3.35469 8.32899 4.60156 9.11406C5.84844 9.89913 7.21736 10.2917 8.70833 10.2917" />
                                </svg>

                                {{-- Mata tertutup: ditampilkan saat sandi sedang terlihat --}}
                                <svg x-show="showPassword" x-cloak class="h-[17px] w-[17px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 5.1A10.9 10.9 0 0112 5c4.4 0 8.2 2.9 9.5 7a10.6 10.6 0 01-3 4.2" />
                                    <path d="M6.6 6.6A10.7 10.7 0 002.5 12c1.3 4.1 5.1 7 9.5 7a10.8 10.8 0 004.4-.9" />
                                    <path d="M9.9 9.9a3 3 0 004.2 4.2" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Ingat saya --}}
                    <div class="mt-4 flex items-center">
                        <input id="remember_me"
                               type="checkbox"
                               name="remember"
                               value="1"
                               @checked(old('remember', true))
                               class="h-[18px] w-[18px] shrink-0 rounded-[6px] border border-[#cbd5e1] bg-[#f8fafc] text-[#1e3a8a] focus:ring-2 focus:ring-[#1e3a8a]/25 focus:ring-offset-0">
                        <label for="remember_me" class="ml-2.5 select-none text-[12.5px] leading-[18.75px] text-[#475569]">
                            Ingat saya di perangkat ini
                        </label>
                    </div>

                    {{-- Tombol aksi utama (elemen terakhir di dalam kartu) --}}
                    <div class="mt-4">
                        <button type="submit"
                                :disabled="loading"
                                :class="loading ? 'cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.995]'"
                                class="relative flex h-12 w-full items-center justify-center gap-2 overflow-hidden rounded-[10px] border border-white bg-[#1e40af] text-base font-semibold tracking-[-0.16px] text-white shadow-[0_1px_2px_0_rgba(37,62,167,0.48)] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1e40af]/40 focus-visible:ring-offset-2">
                            <span class="pointer-events-none absolute inset-0 bg-gradient-to-b from-white/10 to-transparent" aria-hidden="true"></span>

                            <svg x-show="loading" x-cloak class="relative h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>

                            <span class="relative" x-text="loading ? 'Memproses...' : 'Login'">Login</span>
                        </button>
                    </div>
                </form>
            </section>

            <p class="mt-6 text-center text-[10.5px] leading-[16px] text-[#94a3b8]">
                © {{ now()->year }} SmartLab · Laboratorium Komputer
            </p>
        </main>
    </div>

</body>
</html>
