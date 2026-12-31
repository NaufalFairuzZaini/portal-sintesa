<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kriteria;
use App\Models\SubKriteria;
use App\Models\AhpPerbandingan;
use App\Services\AhpSawService;
use Illuminate\Support\Facades\Auth;

class AhpController extends Controller
{
    // Proteksi RBAC: Hanya Superadmin (Sekretariat) yang bisa mengakses pengaturan AHP
    private function checkSuperadmin()
    {
        if (Auth::user()->role !== 'superadmin') {
            abort(403, 'Akses Ditolak! Hanya Superadmin yang dapat mengatur bobot kriteria AHP.');
        }
    }

    // 1. Tampilkan Halaman Kriteria, Sub-Kriteria, dan Matriks Perbandingan AHP
    public function index()
    {
        $this->checkSuperadmin();

        $kriterias = Kriteria::with('subKriterias')->orderBy('id')->get();
        $perbandingans = AhpPerbandingan::all();

        // Petakan nilai perbandingan yang sudah tersimpan agar muncul kembali di form
        $nilaiMatriks = [];
        foreach ($perbandingans as $p) {
            $nilaiMatriks[$p->kriteria_1_id][$p->kriteria_2_id] = (float) $p->nilai_perbandingan;
        }

        return view('ahp.index', compact('kriterias', 'nilaiMatriks'));
    }

    // 2. Simpan Kriteria Baru
    public function storeKriteria(Request $request)
    {
        $this->checkSuperadmin();

        $request->validate([
            'kode' => 'required|string|max:20|unique:kriterias,kode',
            'nama_kriteria' => 'required|string|max:255',
            'atribut' => 'required|in:benefit,cost',
        ]);

        Kriteria::create($request->only('kode', 'nama_kriteria', 'atribut'));

        return back()->with('success', 'Kriteria berhasil ditambahkan. Jangan lupa hitung ulang matriks AHP.');
    }

    // 3. Hapus Kriteria
    public function destroyKriteria($id)
    {
        $this->checkSuperadmin();

        Kriteria::findOrFail($id)->delete();
        return back()->with('success', 'Kriteria berhasil dihapus.');
    }

    // 4. Simpan Sub-Kriteria / Pilihan Skala Nilai untuk Form IKM
    public function storeSubKriteria(Request $request)
    {
        $this->checkSuperadmin();

        $request->validate([
            'kriteria_id' => 'required|exists:kriterias,id',
            'nama_pilihan' => 'required|string|max:255',
            'nilai' => 'required|integer|min:1|max:10',
        ]);

        SubKriteria::create($request->only('kriteria_id', 'nama_pilihan', 'nilai'));

        return back()->with('success', 'Pilihan sub-kriteria berhasil ditambahkan.');
    }

    // 5. Hapus Sub-Kriteria
    public function destroySubKriteria($id)
    {
        $this->checkSuperadmin();

        SubKriteria::findOrFail($id)->delete();
        return back()->with('success', 'Pilihan sub-kriteria dihapus.');
    }

    // 6. Proses Matriks Perbandingan Berpasangan & Hitung Bobot AHP
    public function prosesPerbandingan(Request $request, AhpSawService $ahpSawService)
    {
        $this->checkSuperadmin();

        $kriterias = Kriteria::orderBy('id')->get();
        $ids = $kriterias->pluck('id')->toArray();

        if (count($ids) < 2) {
            return back()->with('error', 'Minimal harus ada 2 kriteria untuk melakukan perbandingan AHP.');
        }

        // Skala Saaty: nilai perbandingan sah antara 1/9 dan 9.
        $request->validate([
            'perbandingan' => 'nullable|array',
            'perbandingan.*' => 'array',
            'perbandingan.*.*' => 'numeric|min:0.1111|max:9',
        ], [
            'perbandingan.*.*.numeric' => 'Nilai perbandingan AHP harus berupa angka.',
            'perbandingan.*.*.min' => 'Nilai perbandingan AHP minimal 1/9 (0,1111).',
            'perbandingan.*.*.max' => 'Nilai perbandingan AHP maksimal 9 (skala Saaty).',
        ]);

        // Simpan nilai segitiga atas & otomatis isi kebalikannya (1/x) di segitiga bawah
        for ($i = 0; $i < count($ids); $i++) {
            for ($j = $i; $j < count($ids); $j++) {
                $id1 = $ids[$i];
                $id2 = $ids[$j];

                if ($id1 === $id2) {
                    $nilai = 1;
                } else {
                    $nilai = (float) $request->input("perbandingan.{$id1}.{$id2}", 1);
                    if ($nilai <= 0) $nilai = 1;
                }

                // Simpan A vs B
                AhpPerbandingan::updateOrCreate(
                    ['kriteria_1_id' => $id1, 'kriteria_2_id' => $id2],
                    ['nilai_perbandingan' => $nilai]
                );

                // Simpan kebalikannya B vs A = 1 / nilai
                if ($id1 !== $id2) {
                    AhpPerbandingan::updateOrCreate(
                        ['kriteria_1_id' => $id2, 'kriteria_2_id' => $id1],
                        ['nilai_perbandingan' => round(1 / $nilai, 4)]
                    );
                }
            }
        }

        // Jalankan perhitungan Eigen Vector & Consistency Ratio (CR)
        $hasil = $ahpSawService->hitungAhp();

        if ($hasil['valid']) {
            return back()->with('success', "Perhitungan AHP Konsisten! (CR = {$hasil['cr']} ≤ 0.1). Bobot kriteria dan ranking SAW telah diperbarui.");
        } else {
            return back()->with('error', "Perhitungan Tidak Konsisten! (CR = {$hasil['cr']} > 0.1). Bobot belum disimpan, silakan sesuaikan kembali nilai perbandingan.");
        }
    }
}