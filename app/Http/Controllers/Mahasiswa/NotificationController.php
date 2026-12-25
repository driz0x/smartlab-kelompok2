<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('filter', 'semua');

        $query = AppNotification::where('user_id', Auth::id());

        if ($filter === 'belum_dibaca') {
            $query->unread();
        }

        $notifications = $query->latest()->get();

        $ringkasan = AppNotification::where('user_id', Auth::id())
            ->selectRaw('count(*) as semua, sum(case when read_at is null then 1 else 0 end) as belum_dibaca')
            ->first();

        $counts = [
            'semua' => (int) ($ringkasan->semua ?? 0),
            'belum_dibaca' => (int) ($ringkasan->belum_dibaca ?? 0),
        ];

        $aktivitas = ActivityLog::where('user_id', Auth::id())
            ->latest()
            ->take(12)
            ->get();

        return view('mahasiswa.notifications.index', compact('notifications', 'counts', 'filter', 'aktivitas'));
    }

    public function markAsRead(Request $request, AppNotification $notification)
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsRead();

        $tautan = AppNotification::normalisasiTautan($notification->tautan) ?? '';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Notifikasi ditandai sudah dibaca.',
                'tautan' => $tautan !== '' ? $tautan : null,
            ]);
        }

        if ($tautan !== '' && str_starts_with($tautan, '/') && ! str_starts_with($tautan, '//')) {
            return redirect($tautan);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead()
    {
        AppNotification::where('user_id', Auth::id())
            ->unread()
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}
