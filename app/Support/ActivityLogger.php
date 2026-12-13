<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * Catat aktivitas operasional laboran ke tabel activity_logs.
     */
    public static function record(
        string $aksi,
        string $targetTipe,
        ?int $targetId = null,
        ?string $keterangan = null,
        ?int $userId = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'target_tipe' => $targetTipe,
            'target_id' => $targetId,
            'keterangan' => $keterangan,
        ]);
    }
}
