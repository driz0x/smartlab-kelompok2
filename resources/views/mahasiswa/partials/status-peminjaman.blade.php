@php
    $gaya = [
        'menunggu'   => ['label' => 'Menunggu', 'class' => 'bg-[#fffbeb] text-[#b45309]', 'dot' => 'bg-[#f59e0b]'],
        'disetujui'  => ['label' => 'Disetujui', 'class' => 'bg-[#eff6ff] text-[#1e40af]', 'dot' => 'bg-[#2563eb]'],
        'ditolak'    => ['label' => 'Ditolak', 'class' => 'bg-[#fef2f2] text-[#b91c1c]', 'dot' => 'bg-[#dc2626]'],
        'aktif'      => ['label' => 'Aktif', 'class' => 'bg-[#ecfdf5] text-[#047857]', 'dot' => 'bg-[#10b981]'],
        'selesai'    => ['label' => 'Selesai', 'class' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-slate-100 text-slate-500', 'dot' => 'bg-slate-400'],
    ];

    $item = $gaya[$status] ?? ['label' => ucfirst((string) $status), 'class' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400'];
@endphp

<span class="inline-flex max-w-full min-w-0 shrink items-center gap-1.5 whitespace-normal break-words rounded-full px-2.5 py-1 text-[10px] font-bold leading-snug {{ $item['class'] }}">
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $item['dot'] }}"></span>
    <span class="min-w-0 break-words">{{ $item['label'] }}</span>
</span>
