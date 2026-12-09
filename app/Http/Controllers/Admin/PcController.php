<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pc;
use Illuminate\Http\Request;

class PcController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_pc'        => 'required|string|max:50|unique:pcs,kode_pc',
            'nama_perangkat' => 'required|string|max:100',
            'spesifikasi'    => 'nullable|string',
            'lokasi'         => 'required|string|max:100',
            'status'         => 'required|in:tersedia,dipinjam,maintenance',
        ]);

        Pc::create($validated);

        return redirect()->route('admin.dashboard')->with('success', 'Perangkat PC berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, Pc $pc)
    {
        $validated = $request->validate([
            'status' => 'required|in:tersedia,dipinjam,maintenance',
        ]);

        $pc->update(['status' => $validated['status']]);

        return redirect()->route('admin.dashboard')->with('success', "Status {$pc->kode_pc} berhasil diperbarui.");
    }

    public function destroy(Pc $pc)
    {
        $kode = $pc->kode_pc;
        $pc->delete();

        return redirect()->route('admin.dashboard')->with('success', "Perangkat {$kode} berhasil dihapus.");
    }
}