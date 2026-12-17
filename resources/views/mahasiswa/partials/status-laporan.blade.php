@php
    $gaya = [
        'menunggu' => ['label' => 'Menunggu', 'class' => 'bg-[#fffbeb] text-[#b45309]', 'dot' => 'bg-[#f59e0b]'],
        'diproses' => ['label' => 'Diproses', 'class' => 'bg-[#eff6ff] text-[#1e40af]', 'dot' => 'bg-[#2563eb]'],
        'selesai'  => ['label' => 'Selesai', 'class' => 'bg-[#ecfdf5] text-[#047857]', 'dot' => 'bg-[#10b981]'],
    ];

    $item = $gaya[$status] ?? ['label' => ucfirst((string) $status), 'class' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400'];
@endphp

<span class="inline-flex max-w-full min-w-0 shrink items-center gap-1.5 whitespace-normal break-words rounded-full px-2.5 py-1 text-[10px] font-bold leading-snug {{ $item['class'] }}">
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $item['dot'] }}"></span>
    <span class="min-w-0 break-words">{{ $item['label'] }}</span>
</span>
