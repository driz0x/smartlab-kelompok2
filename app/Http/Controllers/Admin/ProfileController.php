<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Laporan;
use App\Models\Peminjaman;
use App\Models\User;
use App\Rules\NomorWhatsApp;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $activityLogs = $user->activityLogs()
            ->latest()
            ->take(12)
            ->get();

        $stats = [
            'disetujui' => Peminjaman::where('reviewed_by', $user->id)
                ->whereIn('status', ['disetujui', 'aktif', 'selesai'])
                ->count(),
            'ditangani' => Laporan::where('handled_by', $user->id)->count(),
            'notifikasi' => AppNotification::where('user_id', $user->id)->unread()->count(),
        ];

        return view('admin.profile', compact('user', 'activityLogs', 'stats'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['required', 'string', 'max:50', Rule::unique('users', 'nim_nip')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_whatsapp' => ['nullable', 'string', 'max:25', new NomorWhatsApp],
        ], [
            'no_whatsapp.max' => 'Nomor WhatsApp maksimal 25 karakter.',
        ]);

        $user->update($validated);

        ActivityLogger::record(
            'perbarui_profil',
            User::class,
            $user->id,
            'Memperbarui informasi akun laboran.'
        );

        return back()->with('success', 'Informasi akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($validated['password'])]);

        ActivityLogger::record(
            'ubah_kata_sandi',
            User::class,
            $user->id,
            'Mengubah kata sandi akun laboran.'
        );

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
