<?php

namespace App\Http\Controllers;

use App\Models\Riwayat;
use App\Models\Aset;
use App\Models\Pengaduan; // Wajib di-import!
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // 1. Keamanan: Jika yang coba buka adalah IKM, kembalikan ke ruang chat
        if ($user->role === 'ikm') {
            return redirect('/pengaduan');
        }

        // 2. Ambil 5 Tiket Pengaduan Terbaru Sesuai Role
        if ($user->role === 'admin') {
            // Admin bidang hanya melihat keluhan yang ditujukan ke bidangnya
            $pengaduans = Pengaduan::where('tujuan_bidang', $user->bidang)->latest()->take(5)->get();
        } else {
            // Superadmin melihat semua keluhan yang masuk
            $pengaduans = Pengaduan::latest()->take(5)->get();
        }

        // 3. Masukkan ke dalam Data Array untuk dikirim ke View
        $data = [
            // Statistik Modul TeleBulk
            'total_pesan'  => Riwayat::count(),
            'total_sukses' => Riwayat::where('status', 'Sukses')->count(),
            'total_gagal'  => Riwayat::where('status', 'like', 'Gagal%')->count(),

            // Statistik Modul Aset Barang
            'total_aset'   => Aset::count(),
            'aset_baik'    => Aset::where('kondisi', 'Baik')->count(),
            'aset_rusak'   => Aset::where('kondisi', '!=', 'Baik')->count(),

            // Modul Pengaduan Terbaru
            'pengaduans'   => $pengaduans
        ];

        return view('dashboard', $data);
    }
}