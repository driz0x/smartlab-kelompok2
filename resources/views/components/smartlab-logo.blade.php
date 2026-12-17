@props([
    'size' => 'md',
    'tone' => 'light',
    'stacked' => false,
    'wordmark' => true,
])

@php
    /*
     * Logo SmartLab baru — diekstrak dari frame Figma "Log in - Laboran"
     * (node 6125:4221, badge logo 6138:2685). Ikon memakai SVG inline agar
     * tetap tajam di semua ukuran dan bebas berkas aset eksternal.
     */
    $presets = [
        'sm' => [
            'badge' => 'h-9 w-9 rounded-[10px]',
            'icon' => 'h-5 w-5',
            'text' => 'text-[15px] leading-none tracking-[-0.3px]',
        ],
        'md' => [
            'badge' => 'h-10 w-10 rounded-xl',
            'icon' => 'h-[22px] w-[22px]',
            'text' => 'text-lg leading-none tracking-[-0.45px]',
        ],
        'lg' => [
            'badge' => 'h-16 w-16 rounded-2xl',
            'icon' => 'h-9 w-9',
            'text' => 'text-[25px] leading-[1.5] tracking-[-0.625px]',
        ],
    ];

    $preset = $presets[$size] ?? $presets['md'];
    $isDark = $tone === 'dark';

    $badgeClasses = $isDark
        ? 'border-white/15 bg-white text-[#1e40af] shadow-[0_8px_20px_rgba(2,6,23,0.28)]'
        : 'border-white/25 bg-[linear-gradient(45deg,#1e40af_0%,#1e40af_50%,#2578ff_100%)] text-white shadow-[0_10px_15px_-3px_rgba(23,37,84,0.20),0_4px_6px_-4px_rgba(23,37,84,0.20)]';

    $smartClasses = $isDark ? 'text-white' : 'text-[#001949]';
    $labClasses = $isDark ? 'text-[#93c5fd]' : 'text-[#0051d5]';
@endphp

<span {{ $attributes->class([
    'inline-flex shrink-0',
    'flex-col items-center gap-3' => $stacked,
    'items-center gap-2.5' => ! $stacked,
]) }}>
    <span class="relative inline-flex shrink-0 items-center justify-center overflow-hidden border {{ $preset['badge'] }} {{ $badgeClasses }}">
        {{-- Kilau halus di bagian atas badge (node 6138:2694). --}}
        <span class="pointer-events-none absolute inset-0 rounded-[inherit] bg-gradient-to-b from-white/25 to-white/0"></span>

        <svg class="relative {{ $preset['icon'] }}" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <g fill="currentColor" fill-rule="evenodd" clip-rule="evenodd">
                {{-- Ikon monitor (node 6138:2690). --}}
                <g transform="translate(2 7)">
                    <path d="M2 0H20C20.5304 0 21.0391 0.210714 21.4142 0.585786C21.7893 0.960859 22 1.46957 22 2V15C22 15.5304 21.7893 16.0391 21.4142 16.4142C21.0391 16.7893 20.5304 17 20 17H13V20.5H16.75C17.1478 20.5 17.5294 20.658 17.8107 20.9393C18.092 21.2206 18.25 21.6022 18.25 22V23.5H3.75V22C3.75 21.6022 3.90804 21.2206 4.18934 20.9393C4.47064 20.658 4.85218 20.5 5.25 20.5H9V17H2C1.46957 17 0.960859 16.7893 0.585786 16.4142C0.210714 16.0391 0 15.5304 0 15V2C0 1.46957 0.210714 0.960859 0.585786 0.585786C0.960859 0.210714 1.46957 0 2 0ZM3 3V13.5H19V3H3Z" />
                </g>

                {{-- Ikon tower/CPU (node 6138:2692). --}}
                <g transform="translate(26 5.5)">
                    <path d="M1.75 0H6.25C6.71413 0 7.15925 0.184375 7.48744 0.512563C7.81563 0.840752 8 1.28587 8 1.75V23.25C8 23.7141 7.81563 24.1592 7.48744 24.4874C7.15925 24.8156 6.71413 25 6.25 25H1.75C1.28587 25 0.840752 24.8156 0.512564 24.4874C0.184375 24.1592 0 23.7141 0 23.25V1.75C0 1.28587 0.184375 0.840752 0.512564 0.512563C0.840752 0.184375 1.28587 0 1.75 0ZM5.4 4.5C5.4 4.31615 5.36379 4.1341 5.29343 3.96424C5.22308 3.79439 5.11995 3.64005 4.98995 3.51005C4.85995 3.38005 4.70561 3.27693 4.53576 3.20657C4.3659 3.13621 4.18385 3.1 4 3.1C3.81615 3.1 3.6341 3.13621 3.46424 3.20657C3.29439 3.27693 3.14005 3.38005 3.01005 3.51005C2.88005 3.64005 2.77692 3.79439 2.70657 3.96424C2.63621 4.1341 2.6 4.31615 2.6 4.5C2.6 4.68385 2.63621 4.8659 2.70657 5.03576C2.77692 5.20561 2.88005 5.35995 3.01005 5.48995C3.14005 5.61995 3.29439 5.72307 3.46424 5.79343C3.6341 5.86379 3.81615 5.9 4 5.9C4.18385 5.9 4.3659 5.86379 4.53576 5.79343C4.70561 5.72307 4.85995 5.61995 4.98995 5.48995C5.11995 5.35995 5.22308 5.20561 5.29343 5.03576C5.36379 4.8659 5.4 4.68385 5.4 4.5Z" />
                </g>
            </g>
        </svg>
    </span>

    @if ($wordmark)
        <span class="font-extrabold {{ $preset['text'] }} {{ $smartClasses }}">Smart<span class="{{ $labClasses }}">Lab</span></span>
    @endif
</span>
