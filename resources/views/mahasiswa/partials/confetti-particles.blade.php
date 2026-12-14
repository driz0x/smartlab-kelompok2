@php
    // Partikel konfeti ringan (CSS keyframes) untuk modal feedback berhasil.
    $partikelKonfeti = [
        ['left' => '6%',  'warna' => '#10b981', 'ukuran' => 6, 'arah' => 14,  'tunda' => '0s',    'durasi' => '1.5s'],
        ['left' => '15%', 'warna' => '#f59e0b', 'ukuran' => 5, 'arah' => -10, 'tunda' => '0.12s', 'durasi' => '1.7s'],
        ['left' => '24%', 'warna' => '#3b82f6', 'ukuran' => 7, 'arah' => 8,   'tunda' => '0.28s', 'durasi' => '1.6s'],
        ['left' => '33%', 'warna' => '#f43f5e', 'ukuran' => 5, 'arah' => -16, 'tunda' => '0.05s', 'durasi' => '1.9s'],
        ['left' => '42%', 'warna' => '#8b5cf6', 'ukuran' => 6, 'arah' => 12,  'tunda' => '0.34s', 'durasi' => '1.5s'],
        ['left' => '51%', 'warna' => '#14b8a6', 'ukuran' => 5, 'arah' => -6,  'tunda' => '0.18s', 'durasi' => '1.8s'],
        ['left' => '60%', 'warna' => '#fbbf24', 'ukuran' => 7, 'arah' => 18,  'tunda' => '0.4s',  'durasi' => '1.6s'],
        ['left' => '69%', 'warna' => '#ec4899', 'ukuran' => 5, 'arah' => -12, 'tunda' => '0.22s', 'durasi' => '1.7s'],
        ['left' => '78%', 'warna' => '#22c55e', 'ukuran' => 6, 'arah' => 10,  'tunda' => '0.08s', 'durasi' => '1.9s'],
        ['left' => '87%', 'warna' => '#0ea5e9', 'ukuran' => 5, 'arah' => -18, 'tunda' => '0.3s',  'durasi' => '1.5s'],
        ['left' => '94%', 'warna' => '#f97316', 'ukuran' => 6, 'arah' => 6,   'tunda' => '0.15s', 'durasi' => '1.8s'],
    ];
@endphp

@foreach ($partikelKonfeti as $partikel)
    <span class="smartlab-konfeti"
          style="left: {{ $partikel['left'] }}; width: {{ $partikel['ukuran'] }}px; height: {{ $partikel['ukuran'] }}px; background-color: {{ $partikel['warna'] }}; --konfeti-arah: {{ $partikel['arah'] }}px; animation-delay: {{ $partikel['tunda'] }}; animation-duration: {{ $partikel['durasi'] }};"></span>
@endforeach
