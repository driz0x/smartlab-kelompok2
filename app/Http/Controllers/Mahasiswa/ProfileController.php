<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Laporan;
use App\Models\Peminjaman;
use App\Rules\NomorWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $statistik = [
            'peminjaman' => Peminjaman::where('user_id', $user->id)->count(),
            'aktif' => Peminjaman::where('user_id', $user->id)->whereIn('status', ['aktif', 'disetujui'])->count(),
            'laporan' => Laporan::where('user_id', $user->id)->count(),
            'selesai' => Laporan::where('user_id', $user->id)->where('status', 'selesai')->count(),
        ];

        $aktivitas = ActivityLog::where('user_id', $user->id)
            ->latest()
            ->take(15)
            ->get();

        return view('mahasiswa.profile', compact('user', 'statistik', 'aktivitas'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'no_whatsapp' => ['nullable', 'string', 'max:25', new NomorWhatsApp],
        ], [
            'no_whatsapp.max' => 'Nomor WhatsApp maksimal 25 karakter.',
        ]);

        $request->user()->update([
            'no_whatsapp' => array_key_exists('no_whatsapp', $validated)
                ? $validated['no_whatsapp']
                : $request->user()->no_whatsapp,
        ]);

        return back()->with('success', 'Nomor WhatsApp berhasil diperbarui.');
    }
}
