@extends('layouts.mahasiswa')

@section('title', 'Laporan Kerusakan')

@section('content')
@php
    $pcTerpilih = $pcTerpilih ?? null;
    $pcTerkunci = $pcTerkunci ?? null;

    $oldPcId = old('pc_id');
    $oldPc = ($oldPcId !== null && $oldPcId !== '')
        ? $pcs->first(fn ($pc) => (string) $pc->id === (string) $oldPcId)
        : null;

    if ($oldPc && $oldPc->terkunciUntukLaporan()) {
        if (! $pcTerpilih) {
            $pcTerkunci = $pcTerkunci ?? $oldPc;
        }
        $oldPcId = null;
    }

    if ($pcTerpilih && $pcTerpilih->terkunciUntukLaporan()) {
        $pcTerkunci = $pcTerpilih;
        $pcTerpilih = null;
    }

    $asetTerkunci = $pcTerkunci;
    $nilaiPcTerpilih = $oldPcId ?: ($pcTerpilih?->id);
@endphp

@include('mahasiswa.partials.confetti-style')

<div x-data="laporanForm(@js([
        'teks' => old('deskripsi', ''),
        'tampilError' => $errors->any(),
        'errorAwal' => $errors->all(),
        'redirectUrl' => route('mahasiswa.laporan.index'),
    ]))" class="w-full max-w-full min-w-0 space-y-4 overflow-x-hidden">
    <section class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-lg font-extrabold text-[#0f172a] md:text-xl">Pemeliharaan &amp; Laporan Kerusakan</h1>
            <p class="text-[12px] text-[#64748b]">Laporkan kendala perangkat agar laboran dapat segera menindaklanjuti.</p>
        </div>
        <a href="{{ route('mahasiswa.scan.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-[12px] bg-[#eff6ff] px-4 py-2.5 text-[12px] font-bold text-[#1e40af] transition hover:bg-[#dbeafe]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V5.5A1.5 1.5 0 015.5 4H8M16 4h2.5A1.5 1.5 0 0120 5.5V8M20 16v2.5a1.5 1.5 0 01-1.5 1.5H16M8 20H5.5A1.5 1.5 0 014 18.5V16" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 12h10" />
            </svg>
            Scan QR Aset
        </a>
    </section>

    <div class="grid w-full max-w-full min-w-0 gap-4 lg:grid-cols-5">
        <!-- Formulir -->
        <section class="min-w-0 lg:col-span-3">
            <div class="w-full max-w-full min-w-0 rounded-[16px] border border-[#e2e8f0] bg-white p-4 shadow-[0px_2px_8px_0px_#0f17290f] sm:p-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#fef2f2] text-[#b91c1c]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-[13px] font-extrabold text-[#0f172a]">Detail Kerusakan</p>
                        <p class="text-[10px] text-[#94a3b8]">Semua kolom bertanda wajib harus dilengkapi.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('mahasiswa.laporan.store') }}" enctype="multipart/form-data"
                      x-on:submit="kirim($event)" class="mt-4 space-y-4">
                    @csrf

                    <div x-show="tampilError" x-cloak class="rounded-[12px] border border-red-200 bg-red-50 p-3">
                        <p class="text-[11px] font-bold text-red-700">Periksa kembali data laporan:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-[10.5px] leading-relaxed text-red-700">
                            <template x-for="(pesan, urutan) in daftarError" x-bind:key="urutan">
                                <li x-text="pesan"></li>
                            </template>
                        </ul>
                    </div>

                    <!-- Perangkat -->
                    <div class="min-w-0">
                        <label for="pc_id" class="mb-1 block text-[11px] font-semibold text-[#475569]">Perangkat</label>

                        @if ($asetTerkunci)
                            <div role="alert"
                                 class="mb-2 flex w-full max-w-full min-w-0 items-start gap-2 rounded-[10px] border border-[#fde68a] bg-[#fffbeb] p-2.5 text-[10.5px] leading-relaxed text-[#92400e]">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#b45309]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                </svg>
                                <p class="min-w-0 flex-1 break-words">
                                    <span class="font-bold">{{ $asetTerkunci->kode_pc }} — {{ $asetTerkunci->nama_perangkat }}</span>
                                    sedang {{ $asetTerkunci->sedangDalamPemeliharaan() ? 'dalam pemeliharaan laboran' : 'menunggu penanganan laporan aktif' }}
                                    sehingga tidak dapat dipilih untuk laporan baru. Silakan pilih perangkat lain yang tersedia.
                                </p>
                            </div>
                        @endif

                        @if ($pcTerpilih)
                            <div class="flex w-full max-w-full min-w-0 items-center gap-3 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] p-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-white text-[#1e40af]">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <rect x="3" y="4" width="18" height="12" rx="2" />
                                        <path stroke-linecap="round" d="M9 20h6M12 16v4" />
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-[12px] font-bold text-[#0f2e6b]">{{ $pcTerpilih->nama_perangkat }}</p>
                                    <p class="break-words text-[10px] text-[#475569]">
                                        {{ $pcTerpilih->kode_pc }} &bull; {{ $pcTerpilih->lokasi }}@if ($pcTerpilih->nomor_meja) &bull; Meja {{ $pcTerpilih->nomor_meja }} @endif
                                    </p>
                                </div>
                            </div>
                            <input type="hidden" name="pc_id" value="{{ $nilaiPcTerpilih }}">
                            <a href="{{ route('mahasiswa.laporan.index') }}" class="mt-1.5 inline-block text-[10px] font-semibold text-[#1e40af] hover:underline">
                                Ganti perangkat
                            </a>
                        @else
                            <select id="pc_id" name="pc_id" required aria-describedby="pc_id_bantuan"
                                    class="block w-full max-w-full min-w-0 rounded-[10px] border-[#e2e8f0] text-[12px] text-[#0f172a] focus:border-[#1e40af] focus:ring-[#1e40af]">
                                <option value="">Pilih perangkat yang bermasalah…</option>
                                @foreach ($pcs as $pc)
                                    @php
                                        $alasanKunci = $pc->labelTerkunciLaporan();
                                    @endphp
                                    <option value="{{ $pc->id }}" @disabled($alasanKunci !== null) {{ $alasanKunci === null && (string) $oldPcId === (string) $pc->id ? 'selected' : '' }}>{{ $pc->kode_pc }} — {{ $pc->nama_perangkat }} ({{ $pc->lokasi }})@if ($alasanKunci) [{{ $alasanKunci }}]@endif</option>
                                @endforeach
                            </select>
                            <p id="pc_id_bantuan" class="mt-1 w-full max-w-full break-words text-[10px] leading-relaxed text-[#94a3b8]">
                                Perangkat yang sedang dalam pemeliharaan atau masih memiliki laporan aktif (menunggu/diproses) dikunci sementara untuk mencegah laporan ganda.
                            </p>
                        @endif
                    </div>

                    <!-- Jenis kerusakan -->
                    <div>
                        <p class="mb-1.5 text-[11px] font-semibold text-[#475569]">Jenis Kerusakan</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\Laporan::KATEGORI_MASALAH as $kategori)
                                <div>
                                    <input type="radio" id="kategori-{{ \Illuminate\Support\Str::slug($kategori) }}"
                                           name="kategori_masalah" value="{{ $kategori }}" class="peer sr-only" required
                                           {{ old('kategori_masalah') === $kategori ? 'checked' : '' }}>
                                    <label for="kategori-{{ \Illuminate\Support\Str::slug($kategori) }}"
                                           class="inline-flex cursor-pointer rounded-full border border-[#e2e8f0] bg-white px-3.5 py-1.5 text-[11px] font-semibold text-[#475569] transition hover:bg-[#f8fafc]
                                           peer-checked:border-[#1e40af] peer-checked:bg-[#1e40af] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#bfdbfe]">
                                        {{ $kategori }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Prioritas -->
                    <div>
                        <p class="mb-1.5 text-[11px] font-semibold text-[#475569]">Tingkat Prioritas</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $nilai => $label)
                                <div>
                                    <input type="radio" id="prioritas-{{ $nilai }}" name="prioritas" value="{{ $nilai }}"
                                           class="peer sr-only" {{ old('prioritas', 'sedang') === $nilai ? 'checked' : '' }}>
                                    <label for="prioritas-{{ $nilai }}"
                                           class="flex cursor-pointer items-center justify-center gap-1 rounded-[10px] border border-[#e2e8f0] bg-white px-2 py-2 text-[11px] font-semibold text-[#475569] transition hover:bg-[#f8fafc]
                                           peer-checked:border-[#1e40af] peer-checked:bg-[#eff6ff] peer-checked:text-[#1e40af] peer-focus-visible:ring-2 peer-focus-visible:ring-[#bfdbfe]
                                           {{ $nilai === 'tinggi' ? 'peer-checked:border-[#dc2626] peer-checked:bg-[#fef2f2] peer-checked:text-[#b91c1c]' : '' }}">
                                        @if ($nilai === 'tinggi')
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#dc2626]"></span>
                                        @endif
                                        {{ $label }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <div class="mb-1 flex items-center justify-between">
                            <label for="deskripsi" class="text-[11px] font-semibold text-[#475569]">Deskripsi Kerusakan</label>
                            <span class="text-[9px] font-medium text-[#94a3b8]"><span x-text="panjangTeks"></span>/250</span>
                        </div>
                        <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="250" required x-model="teks"
                                  placeholder="Jelaskan gejala kerusakan, kapan terjadi, dan pesan galat yang muncul bila ada."
                                  class="w-full rounded-[10px] border-[#e2e8f0] text-[12px] leading-relaxed text-[#0f172a] placeholder:text-[#94a3b8] focus:border-[#1e40af] focus:ring-[#1e40af]">{{ old('deskripsi') }}</textarea>
                    </div>

                    <!-- Foto bukti -->
                    <div>
                        <p class="mb-1.5 text-[11px] font-semibold text-[#475569]">Foto Bukti Kerusakan <span class="font-normal text-[#94a3b8]">(opsional)</span></p>

                        <label for="foto_bukti"
                               class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-[12px] border-2 border-dashed border-[#bfdbfe] bg-[#f8fbff] px-4 py-5 text-center transition hover:bg-[#eff6ff]">
                            <template x-if="pratinjau">
                                <img :src="pratinjau" alt="Pratinjau foto bukti" class="max-h-40 w-auto rounded-[10px] object-contain" decoding="async">
                            </template>

                            <template x-if="! pratinjau">
                                <div class="flex flex-col items-center gap-1">
                                    <svg class="h-6 w-6 text-[#1e40af]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8.5A1.5 1.5 0 015.5 7h1.6a1.5 1.5 0 001.2-.6l.9-1.2A1.5 1.5 0 0110.4 4h3.2a1.5 1.5 0 011.2.6l.9 1.2a1.5 1.5 0 001.2.6h1.6A1.5 1.5 0 0120 7.9v9.6a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 17.5V8.5z" />
                                        <circle cx="12" cy="12.5" r="3.2" />
                                    </svg>
                                    <span class="text-[11px] font-bold text-[#1e40af]">Tambah foto bukti</span>
                                    <span class="text-[9px] text-[#94a3b8]">JPG/PNG/WEBP, maks. 5 MB</span>
                                </div>
                            </template>

                            <input type="file" id="foto_bukti" name="foto_bukti" accept="image/png,image/jpeg,image/webp"
                                   class="sr-only" @change="pilihFoto($event)">
                        </label>

                        <p x-show="namaFoto" x-cloak class="mt-1.5 truncate text-[10px] font-medium text-[#475569]" x-text="namaFoto"></p>
                    </div>

                    <button type="submit" :disabled="mengirim"
                            class="flex w-full items-center justify-center gap-2 rounded-[12px] bg-[#1e40af] px-4 py-3 text-[13px] font-bold text-white transition hover:bg-[#1d4ed8] disabled:opacity-75">
                        <svg x-show="mengirim" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="mengirim ? 'Mengirim laporan…' : 'Kirim Laporan Kerusakan'"></span>
                    </button>
                </form>
            </div>
        </section>

        <!-- Riwayat Laporan -->
        <section class="min-w-0 lg:col-span-2">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#0f172a]">Riwayat Laporan</h2>
                <span class="text-[10px] text-[#94a3b8]">{{ $counts['total'] }} laporan</span>
            </div>

            <div class="mb-2.5 grid grid-cols-3 gap-2">
                @foreach ([
                    ['label' => 'Menunggu', 'value' => $counts['menunggu'], 'class' => 'text-[#b45309]'],
                    ['label' => 'Diproses', 'value' => $counts['diproses'], 'class' => 'text-[#1e40af]'],
                    ['label' => 'Selesai', 'value' => $counts['selesai'], 'class' => 'text-[#047857]'],
                ] as $stat)
                    <div class="rounded-[10px] border border-[#e2e8f0] bg-white py-2 text-center">
                        <p class="text-base font-extrabold leading-none {{ $stat['class'] }}">{{ $stat['value'] }}</p>
                        <p class="mt-0.5 text-[9px] font-semibold uppercase tracking-wide text-[#94a3b8]">{{ $stat['label'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="space-y-2.5">
                @forelse ($laporans as $laporan)
                    <article class="rounded-[16px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0px_2px_8px_0px_#0f17290f]">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-[12px] font-bold text-[#0f172a]">{{ $laporan->kategori_masalah }}</p>
                                <p class="truncate text-[10px] text-[#94a3b8]">
                                    {{ $laporan->pc->kode_pc ?? 'Aset dihapus' }} &bull; {{ $laporan->created_at->translatedFormat('d M Y, H:i') }}
                                </p>
                            </div>
                            @include('mahasiswa.partials.status-laporan', ['status' => $laporan->status])
                        </div>

                        <p class="mt-1.5 break-words text-[11px] leading-relaxed text-[#475569]">{{ $laporan->deskripsi }}</p>

                        @if ($laporan->foto_bukti)
                            <a href="{{ $laporan->foto_bukti_url }}" target="_blank" rel="noopener"
                               class="mt-2 inline-flex items-center gap-1.5 rounded-[8px] bg-[#f1f5f9] px-2.5 py-1.5 text-[10px] font-semibold text-[#475569] hover:bg-slate-200">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8.5A1.5 1.5 0 015.5 7h1.6a1.5 1.5 0 001.2-.6l.9-1.2A1.5 1.5 0 0110.4 4h3.2a1.5 1.5 0 011.2.6l.9 1.2a1.5 1.5 0 001.2.6h1.6A1.5 1.5 0 0120 7.9v9.6a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 17.5V8.5z" />
                                    <circle cx="12" cy="12.5" r="3.2" />
                                </svg>
                                Lihat foto bukti
                            </a>
                        @endif

                        @if ($laporan->catatan_laboran)
                            <div class="mt-2 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-3 py-2">
                                <p class="text-[9px] font-bold uppercase tracking-wide text-[#1e40af]">
                                    Catatan Laboran{{ $laporan->handler ? ' • '.$laporan->handler->name : '' }}
                                </p>
                                <p class="mt-0.5 text-[10.5px] leading-relaxed text-[#1e3a8a]">{{ $laporan->catatan_laboran }}</p>
                            </div>
                        @endif

                        @if ($laporan->status === 'menunggu')
                            <p class="mt-2 text-[9px] font-medium text-[#94a3b8]">Laporan Anda masuk antrean pemeliharaan laboran.</p>
                        @endif
                    </article>
                @empty
                    <div class="rounded-[16px] border border-dashed border-[#e2e8f0] bg-white p-8 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#f1f5f9]">
                            <svg class="h-6 w-6 text-[#94a3b8]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5a4 4 0 00-5.2 5.2L4 16v4h4l5.3-5.3a4 4 0 105.2-5.2l-2.8 2.8-2.1-2.1 2.9-2.7z" />
                            </svg>
                        </div>
                        <p class="mt-3 text-[12px] font-semibold text-[#475569]">Belum ada laporan kerusakan</p>
                        <p class="mt-1 text-[10px] text-[#94a3b8]">Laporan yang Anda kirim akan tampil di sini beserta statusnya.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Tahap loading — Mengirim Laporan... --}}
    <div x-show="tahap === 'loading'" x-cloak style="display: none;"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="laporan-loading-title" aria-live="polite">

        <div class="w-full max-w-xs rounded-2xl bg-white p-6 text-center shadow-xl">
            <svg class="mx-auto h-14 w-14 animate-spin" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                @for ($i = 0; $i < 12; $i++)
                    <circle cx="24" cy="7" r="2.4" fill="#1e40af"
                            opacity="{{ number_format(0.12 + ($i * 0.075), 3) }}"
                            transform="rotate({{ $i * 30 }} 24 24)" />
                @endfor
            </svg>

            <h2 id="laporan-loading-title" class="mt-4 text-base font-bold text-slate-900">Mengirim Laporan...</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Mohon tunggu, laporan kerusakan Anda sedang dikirim.</p>
        </div>
    </div>

    {{-- Tahap berhasil — Laporan Kerusakan Terkirim! --}}
    <div x-show="tahap === 'berhasil'" x-cloak style="display: none;"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="laporan-berhasil-title">

        <div class="relative w-full max-w-sm overflow-hidden rounded-2xl bg-white p-6 text-center shadow-xl">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                @include('mahasiswa.partials.confetti-particles')
            </div>

            <div class="relative">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500 text-white">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12.5l4.5 4.5L19 7.5" />
                        </svg>
                    </div>
                </div>

                <h2 id="laporan-berhasil-title" class="mt-4 text-lg font-bold text-slate-900">Laporan Kerusakan Terkirim!</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                    Laporan kendala perangkat Anda berhasil dikirim dan masuk ke antrean penanganan laboran.
                </p>

                <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-left">
                    <p class="text-sm font-bold text-slate-900" x-text="sukses.nama_aset"></p>
                    <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="sukses.kode_aset"></p>

                    <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span x-text="sukses.status_label"></span>
                    </span>

                    <div class="mt-3 grid grid-cols-2 gap-3 border-t border-slate-200/70 pt-3">
                        <div>
                            <p class="text-[11px] text-slate-400">Kategori &amp; Prioritas</p>
                            <p class="mt-0.5 text-xs font-semibold text-slate-800">
                                <span x-text="sukses.kategori_masalah"></span> &bull; <span x-text="sukses.prioritas_label"></span>
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-400">Waktu Laporan</p>
                            <p class="mt-0.5 text-xs font-semibold text-slate-800" x-text="sukses.tanggal_label"></p>
                        </div>
                    </div>

                    <p class="mt-2.5 text-[10px] text-slate-400">Laporan Anda akan ditindaklanjuti sesuai antrean laboran</p>
                </div>

                <div class="mt-5 space-y-2.5">
                    <button type="button" x-on:click="lihatRiwayat()"
                            class="w-full rounded-xl bg-[#1e40af] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#0f2e6b]">
                        Lihat Riwayat Laporan
                    </button>

                    <button type="button" x-on:click="tutupBerhasil()"
                            class="w-full rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200/80">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function laporanForm(config) {
        const data = config || {};
        const suksesAwal = data.sukses && typeof data.sukses === 'object' ? data.sukses : {};

        return {
            mengirim: false,
            teks: data.teks || '',
            pratinjau: null,
            namaFoto: '',

            // Tahapan modal: 'form' -> 'loading' -> 'berhasil'.
            tahap: 'form',
            tampilError: Boolean(data.tampilError),
            daftarError: Array.isArray(data.errorAwal) ? data.errorAwal : [],
            redirectUrl: data.redirectUrl || '',
            sukses: {
                id: suksesAwal.id || '',
                nama_aset: suksesAwal.nama_aset || '',
                kode_aset: suksesAwal.kode_aset || '',
                kategori_masalah: suksesAwal.kategori_masalah || '',
                prioritas_label: suksesAwal.prioritas_label || '',
                status_label: suksesAwal.status_label || 'Menunggu Penanganan',
                tanggal_label: suksesAwal.tanggal_label || '',
            },

            get panjangTeks() {
                return (this.teks || '').length;
            },

            pilihFoto(event) {
                const berkas = event && event.target && event.target.files ? event.target.files[0] : null;

                if (! berkas) {
                    this.pratinjau = null;
                    this.namaFoto = '';

                    return;
                }

                if (berkas.size > 5 * 1024 * 1024) {
                    event.target.value = '';
                    this.pratinjau = null;
                    this.namaFoto = '';
                    this.tampilError = true;
                    this.daftarError = ['Ukuran foto bukti maksimal 5 MB.'];

                    return;
                }

                this.tampilError = false;
                this.daftarError = [];
                this.pratinjau = URL.createObjectURL(berkas);
                this.namaFoto = berkas.name;
            },

            /**
             * Kirim laporan via fetch + FormData agar boundary multipart tetap valid,
             * lalu tampilkan modal loading dan feedback berhasil.
             */
            kirim(event) {
                event.preventDefault();

                if (this.mengirim) {
                    return;
                }

                const form = event.currentTarget;

                if (! form) {
                    return;
                }

                const mulai = Date.now();
                const token = form.querySelector('input[name="_token"]');

                this.mengirim = true;
                this.tampilError = false;
                this.daftarError = [];
                this.tahap = 'loading';

                fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token ? token.value : '',
                    },
                    body: new FormData(form),
                })
                    .then((respons) => respons.json()
                        .catch(() => ({}))
                        .then((hasil) => ({ status: respons.status, ok: respons.ok, hasil: hasil })))
                    .then((jawaban) => this.jedaMinimal(mulai).then(() => jawaban))
                    .then((jawaban) => {
                        if (jawaban.status === 422) {
                            this.tampilkanError(jawaban.hasil);

                            return;
                        }

                        if (! jawaban.ok) {
                            throw new Error((jawaban.hasil && jawaban.hasil.message) || 'Laporan gagal dikirim.');
                        }

                        const ringkasan = (jawaban.hasil && jawaban.hasil.data) || {};

                        this.sukses = Object.assign({}, this.sukses, ringkasan);
                        this.mengirim = false;
                        this.tahap = 'berhasil';
                    })
                    .catch((kesalahan) => this.jedaMinimal(mulai).then(() => {
                        this.mengirim = false;
                        this.tahap = 'form';
                        this.tampilError = true;
                        this.daftarError = [
                            kesalahan && kesalahan.message
                                ? kesalahan.message
                                : 'Terjadi kesalahan jaringan. Silakan coba kirim ulang laporan Anda.',
                        ];
                    }));
            },

            /**
             * Tampilkan pesan validasi 422 dari server tanpa menghapus isian form.
             */
            tampilkanError(hasil) {
                const kumpulan = (hasil && hasil.errors) || {};
                const pesan = [];

                Object.keys(kumpulan).forEach((kunci) => {
                    const nilai = kumpulan[kunci];

                    if (Array.isArray(nilai)) {
                        nilai.forEach((satu) => pesan.push(satu));
                    } else if (nilai) {
                        pesan.push(nilai);
                    }
                });

                if (pesan.length === 0) {
                    pesan.push((hasil && hasil.message) || 'Periksa kembali data laporan Anda.');
                }

                this.daftarError = pesan;
                this.tampilError = true;
                this.mengirim = false;
                this.tahap = 'form';
            },

            /**
             * Pastikan tahap loading tampil minimal ~450ms agar transisi halus.
             */
            jedaMinimal(mulai) {
                const sisa = 450 - (Date.now() - mulai);

                return new Promise(function (selesai) {
                    window.setTimeout(selesai, sisa > 0 ? sisa : 0);
                });
            },

            lihatRiwayat() {
                window.location.href = this.redirectUrl || @js(route('mahasiswa.laporan.index'));
            },

            tutupBerhasil() {
                window.location.reload();
            },
        };
    }
</script>
@endpush
