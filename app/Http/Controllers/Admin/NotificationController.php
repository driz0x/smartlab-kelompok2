<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        $counts = [
            'semua' => AppNotification::where('user_id', Auth::id())->count(),
            'belum_dibaca' => AppNotification::where('user_id', Auth::id())->unread()->count(),
        ];

        return view('admin.notifications.index', compact('notifications', 'counts', 'filter'));
    }

    public function markAsRead(AppNotification $notification)
    {
        abort_unless((int) $notification->user_id === (int) Auth::id(), 403);

        $notification->markAsRead();

        if ($notification->tautan && str_starts_with($notification->tautan, '/admin')) {
            return redirect($notification->tautan);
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
