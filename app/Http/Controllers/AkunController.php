<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AkunController extends Controller
{
    // Cek Hak Akses di setiap fungsi (Hanya Superadmin yang boleh)
    private function checkAccess() {
        if(auth()->user()->role !== 'superadmin'){
            abort(403, 'Akses Ditolak! Hanya Sekretariat (Superadmin) yang boleh membuka ini.');
        }
    }

    // 1. Tampilkan Halaman & Data
    public function index()
    {
        $this->checkAccess();
        // Mengambil semua user kecuali superadmin itu sendiri
        $users = User::where('role', '!=', 'superadmin')->latest()->get();
        return view('akun.index', compact('users'));
    }

    // 2. Simpan Akun Baru
    public function store(Request $request)
    {
        $this->checkAccess();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'role' => 'required|in:superadmin,admin,ikm',
            'bidang' => 'required_if:role,admin|nullable|in:Ilmate,AI,IAHH,IKT',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            // Jika role-nya admin, simpan bidangnya. Jika IKM, kosongkan.
            'bidang' => $request->role === 'admin' ? $request->bidang : null
        ]);

        return back()->with('success', 'Akun berhasil ditambahkan!');
    }

    // 3. Update Akun
    public function update(Request $request, $id)
    {
        $this->checkAccess();
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:superadmin,admin,ikm',
            'bidang' => 'required_if:role,admin|nullable|in:Ilmate,AI,IAHH,IKT',
            'password' => 'nullable|min:6',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->role = $request->role;
        $user->bidang = $request->role === 'admin' ? $request->bidang : null;

        // Hanya ubah password jika kolom password diisi
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();
        return back()->with('success', 'Data Akun berhasil diperbarui!');
    }

    // 4. Hapus Akun
    public function destroy($id)
    {
        $this->checkAccess();
        $user = User::findOrFail($id);
        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        $user->delete();
        
        return back()->with('success', 'Akun berhasil dihapus permanen!');
    }
}