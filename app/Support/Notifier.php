<?php

namespace App\Support;

use App\Models\AppNotification;

class Notifier
{
    /**
     * Kirim notifikasi aplikasi ke satu pengguna.
     */
    public static function send(
        int $userId,
        string $judul,
        string $pesan,
        string $tipe,
        ?string $tautan = null,
    ): AppNotification {
        return AppNotification::create([
            'user_id' => $userId,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'tautan' => $tautan,
            'read_at' => null,
        ]);
    }
}
