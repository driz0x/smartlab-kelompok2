<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\NomorWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(nim_nip) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"]);
            });
        }

        if ($request->filled('role') && in_array($request->role, ['mahasiswa', 'laboran'])) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()->get();

        $roleCounts = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $counts = [
            'total' => (int) $roleCounts->sum(),
            'mahasiswa' => (int) ($roleCounts['mahasiswa'] ?? 0),
            'laboran' => (int) ($roleCounts['laboran'] ?? 0),
        ];

        return view('admin.users.index', compact('users', 'counts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['required', 'string', 'max:50', 'unique:users,nim_nip'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_whatsapp' => ['nullable', 'string', 'max:25', new NomorWhatsApp],
            'role' => ['required', Rule::in(['mahasiswa', 'laboran'])],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'no_whatsapp.max' => 'Nomor WhatsApp maksimal 25 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'nim_nip' => $validated['nim_nip'],
            'email' => $validated['email'],
            'no_whatsapp' => $validated['no_whatsapp'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['required', 'string', 'max:50', Rule::unique('users', 'nim_nip')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_whatsapp' => ['nullable', 'string', 'max:25', new NomorWhatsApp],
            'role' => ['required', Rule::in(['mahasiswa', 'laboran'])],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'no_whatsapp.max' => 'Nomor WhatsApp maksimal 25 karakter.',
        ]);

        $data = [
            'name' => $validated['name'],
            'nim_nip' => $validated['nim_nip'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (array_key_exists('no_whatsapp', $validated)) {
            $data['no_whatsapp'] = $validated['no_whatsapp'];
        }

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users.index')->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $nama = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "Akun {$nama} berhasil dihapus.");
    }
}
