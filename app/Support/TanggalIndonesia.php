<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Pemformatan tanggal & waktu bergaya Indonesia untuk ringkasan modal feedback.
 */
class TanggalIndonesia
{
    /**
     * Format tanggal Indonesia, mis. "14 Des 2026".
     */
    public static function tanggal(\DateTimeInterface $tanggal): string
    {
        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        $carbon = Carbon::instance($tanggal);

        return $carbon->format('d').' '.$bulan[(int) $carbon->format('n')].' '.$carbon->format('Y');
    }

    /**
     * Format rentang jam Indonesia, mis. "09.00–12.00 WIB".
     */
    public static function rentangWaktu(string $jamMulai, string $jamSelesai): string
    {
        $rapikan = fn (string $jam): string => str_replace(':', '.', substr($jam, 0, 5));

        return $rapikan($jamMulai).'–'.$rapikan($jamSelesai).' WIB';
    }
}
