<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pc;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total'       => Pc::count(),
            'tersedia'    => Pc::where('status', 'tersedia')->count(),
            'dipinjam'    => Pc::where('status', 'dipinjam')->count(),
            'maintenance' => Pc::where('status', 'maintenance')->count(),
        ];

        $pcs = Pc::latest()->get();

        return view('admin.dashboard', compact('stats', 'pcs'));
    }
}