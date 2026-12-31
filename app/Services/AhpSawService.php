<?php

namespace App\Services;

use App\Models\Kriteria;
use App\Models\AhpPerbandingan;
use App\Models\Pengaduan;
use App\Models\PengaduanNilai;

class AhpSawService
{
    // Tabel Random Index (RI) Saaty untuk n = 1 s.d. 10
    private array $randomIndex = [
        1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12,
        6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49
    ];

    /**
     * 1. Hitung Bobot Kriteria & Uji Konsistensi AHP
     */
    public function hitungAhp(): array
    {
        $kriterias = Kriteria::orderBy('id')->get();
        $n = $kriterias->count();
        if ($n < 2) return ['valid' => false, 'cr' => 0, 'message' => 'Minimal butuh 2 kriteria.'];

        $ids = $kriterias->pluck('id')->toArray();
        $matriks = [];

        // Susun Matriks Perbandingan Berpasangan
        foreach ($ids as $i => $id1) {
            foreach ($ids as $j => $id2) {
                if ($id1 === $id2) {
                    $matriks[$i][$j] = 1.0;
                } else {
                    $data = AhpPerbandingan::where('kriteria_1_id', $id1)
                        ->where('kriteria_2_id', $id2)->first();
                    $matriks[$i][$j] = $data ? (float) $data->nilai_perbandingan : 1.0;
                }
            }
        }

        // Jumlahkan tiap kolom
        $jumlahKolom = array_fill(0, $n, 0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) {
                $jumlahKolom[$j] += $matriks[$i][$j];
            }
        }

        // Normalisasi Matriks & Hitung Eigen Vector (Bobot Prioritas)
        $bobot = array_fill(0, $n, 0);
        for ($i = 0; $i < $n; $i++) {
            $jumlahBaris = 0;
            for ($j = 0; $j < $n; $j++) {
                $jumlahBaris += ($matriks[$i][$j] / $jumlahKolom[$j]);
            }
            $bobot[$i] = $jumlahBaris / $n;
        }

        // Hitung Lambda Max, CI, dan CR
        $lambdaMax = 0;
        for ($j = 0; $j < $n; $j++) {
            $lambdaMax += ($jumlahKolom[$j] * $bobot[$j]);
        }

        $ci = ($lambdaMax - $n) / ($n - 1);
        $ri = $this->randomIndex[$n] ?? 1.49;
        $cr = $ri > 0 ? ($ci / $ri) : 0;

        // Simpan bobot ke database jika konsisten (CR <= 0.1)
        if ($cr <= 0.1) {
            foreach ($kriterias as $idx => $kriteria) {
                $kriteria->update(['bobot_ahp' => round($bobot[$idx], 5)]);
            }
            // Otomatis hitung ulang skor SAW semua tiket aktif
            $this->hitungSaw();
        }

        return [
            'valid' => $cr <= 0.1,
            'lambda_max' => round($lambdaMax, 4),
            'ci' => round($ci, 4),
            'cr' => round($cr, 4),
            'bobot' => $bobot
        ];
    }

    /**
     * 2. Hitung Normalisasi & Skor Akhir SAW untuk Tiket Terbuka
     */
    public function hitungSaw(): void
    {
        $kriterias = Kriteria::orderBy('id')->get();
        $tikets = Pengaduan::where('status', 'Terbuka')->with('nilais')->get();

        if ($tikets->isEmpty() || $kriterias->isEmpty()) return;

        // Cari nilai Max (untuk Benefit) dan Min (untuk Cost) tiap kriteria
        $minMax = [];
        foreach ($kriterias as $k) {
            $nilaiKriteria = PengaduanNilai::whereIn('pengaduan_id', $tikets->pluck('id'))
                ->where('kriteria_id', $k->id)
                ->pluck('nilai');

            $minMax[$k->id] = [
                'max' => $nilaiKriteria->max() ?: 1,
                'min' => $nilaiKriteria->min() ?: 1,
            ];
        }

        // Hitung R_ij dan V_i = Sum(W_j * R_ij)
        foreach ($tikets as $tiket) {
            $skorTotal = 0;
            foreach ($kriterias as $k) {
                $nilaiObj = $tiket->nilais->firstWhere('kriteria_id', $k->id);
                $x_ij = $nilaiObj ? (float) $nilaiObj->nilai : 1.0;

                if ($k->atribut === 'benefit') {
                    $r_ij = $x_ij / $minMax[$k->id]['max'];
                } else {
                    $r_ij = $minMax[$k->id]['min'] / ($x_ij ?: 1);
                }

                $skorTotal += ($k->bobot_ahp * $r_ij);
            }

            $tiket->update(['skor_saw' => round($skorTotal, 5)]);
        }
    }
}