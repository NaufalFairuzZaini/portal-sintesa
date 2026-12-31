<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Aset;
use Illuminate\Support\Facades\Storage;

class AsetController extends Controller
{
    // 1. Menampilkan Tabel Aset (Read)
    public function index()
    {
        $asets = Aset::latest()->get();
        return view('aset.index', compact('asets'));
    }

    // 2. Menampilkan Form Tambah (Create)
    public function create()
    {
        return view('aset.create');
    }

    // 3. Menyimpan Data Baru (Store)
    public function store(Request $request)
    {
        $request->validate([
            'kode_aset' => 'required|string|max:255|unique:asets',
            'kode_npwp' => 'nullable|string|max:255',
            'nama_barang' => 'required|string|max:255',
            'kategori_barang' => 'required|string|max:255',
            'jumlah' => 'nullable|integer|min:0|max:1000000',
            'kondisi' => 'nullable|in:Baik,Rusak Ringan,Rusak Berat',
            'gambar_aset' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $path_gambar = null;
        if ($request->hasFile('gambar_aset')) {
            $path_gambar = $request->file('gambar_aset')->store('aset_gambar', 'public');
        }

        Aset::create([
            'kode_aset' => $request->kode_aset,
            'kode_npwp' => $request->kode_npwp,
            'nama_barang' => $request->nama_barang,
            'kategori_barang' => $request->kategori_barang,
            'gambar_aset' => $path_gambar,
            'jumlah' => $request->jumlah ?? 1,
            'kondisi' => $request->kondisi ?? 'Baik'
        ]);

        return redirect('/aset')->with('success', 'Data Aset berhasil ditambahkan!');
    }

    // 4. Menampilkan Form Edit (Edit)
    public function edit($id)
    {
        $aset = Aset::findOrFail($id);
        return view('aset.edit', compact('aset'));
    }

    // 5. Memperbarui Data (Update)
    public function update(Request $request, $id)
    {
        $aset = Aset::findOrFail($id);

        $request->validate([
            'kode_aset' => 'required|string|max:255|unique:asets,kode_aset,' . $aset->id,
            'kode_npwp' => 'nullable|string|max:255',
            'nama_barang' => 'required|string|max:255',
            'kategori_barang' => 'required|string|max:255',
            'jumlah' => 'nullable|integer|min:0|max:1000000',
            'kondisi' => 'nullable|in:Baik,Rusak Ringan,Rusak Berat',
            'gambar_aset' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $path_gambar = $aset->gambar_aset;
        if ($request->hasFile('gambar_aset')) {
            // Hapus gambar lama jika ada
            if ($aset->gambar_aset) {
                Storage::disk('public')->delete($aset->gambar_aset);
            }
            $path_gambar = $request->file('gambar_aset')->store('aset_gambar', 'public');
        }

        $aset->update([
            'kode_aset' => $request->kode_aset,
            'kode_npwp' => $request->kode_npwp,
            'nama_barang' => $request->nama_barang,
            'kategori_barang' => $request->kategori_barang,
            'gambar_aset' => $path_gambar,
            'jumlah' => $request->jumlah ?? $aset->jumlah,
            'kondisi' => $request->kondisi ?? $aset->kondisi
        ]);

        return redirect('/aset')->with('success', 'Data Aset berhasil diperbarui!');
    }

    // 6. Menghapus Data (Destroy)
    public function destroy($id)
    {
        $aset = Aset::findOrFail($id);
        
        // Hapus gambar fisiknya dari server
        if ($aset->gambar_aset) {
            Storage::disk('public')->delete($aset->gambar_aset);
        }
        
        $aset->delete();
        return redirect('/aset')->with('success', 'Data Aset berhasil dihapus!');
    }
}