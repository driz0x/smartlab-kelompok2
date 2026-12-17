<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SmartLab') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="w-full overflow-x-hidden bg-[#f7f8fb] text-[#0f172a] antialiased" style="font-family: 'Plus Jakarta Sans', sans-serif;">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:px-6">
            <a href="/" class="rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1e40af]/30">
                <x-smartlab-logo size="md" stacked />
            </a>

            <div class="mt-6 w-full max-w-md overflow-hidden rounded-2xl border border-[#e2e8f0]/90 bg-white p-6 shadow-[0_10px_25px_-5px_rgba(15,23,42,0.06),0_8px_10px_-6px_rgba(15,23,42,0.03)]">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-[11px] text-[#94a3b8]">
                © {{ now()->year }} SmartLab · Laboratorium Komputer
            </p>
        </div>
    </body>
</html>
