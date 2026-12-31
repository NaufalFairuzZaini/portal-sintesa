<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AsetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $now = Carbon::now();

        $data_aset = [
            [
                'kode_aset'       => 'INV-2026-IT-088',
                'kode_npwp'       => '01.234.567.8-503.000',
                'nama_barang'     => 'Proyektor BenQ MX560',
                'kategori_barang' => 'Elektronik',
                'gambar_aset'     => null,
                'qr_code'         => null,
                'jumlah'          => 2,
                'kondisi'         => 'Baik',
                'created_at'      => $now,
                'updated_at'      => $now,
            ],
            [
                'kode_aset'       => 'INV-2026-FURN-012',
                'kode_npwp'       => '01.234.567.8-503.000',
                'nama_barang'     => 'Meja Rapat Direktur Kayu Jati',
                'kategori_barang' => 'Mebel',
                'gambar_aset'     => null,
                'qr_code'         => null,
                'jumlah'          => 1,
                'kondisi'         => 'Baik',
                'created_at'      => $now->copy()->subDays(5),
                'updated_at'      => $now->copy()->subDays(5),
            ],
            [
                'kode_aset'       => 'INV-2025-VEH-001',
                'kode_npwp'       => '01.234.567.8-503.000',
                'nama_barang'     => 'Mobil Dinas Toyota Innova Reborn (H 1 A)',
                'kategori_barang' => 'Kendaraan',
                'gambar_aset'     => null,
                'qr_code'         => null,
                'jumlah'          => 1,
                'kondisi'         => 'Baik',
                'created_at'      => $now->copy()->subMonths(8),
                'updated_at'      => $now->copy()->subMonths(8),
            ],
            [
                'kode_aset'       => 'INV-2024-IT-045',
                'kode_npwp'       => '01.234.567.8-503.000',
                'nama_barang'     => 'Printer Epson L3110 EcoTank',
                'kategori_barang' => 'Elektronik',
                'gambar_aset'     => null,
                'qr_code'         => null,
                'jumlah'          => 5,
                'kondisi'         => 'Rusak Ringan',
                'created_at'      => $now->copy()->subYear(),
                'updated_at'      => $now->copy()->subMonths(2), // Tanggal update karena rusak
            ],
            [
                'kode_aset'       => 'INV-2023-ELC-022',
                'kode_npwp'       => '01.234.567.8-503.000',
                'nama_barang'     => 'AC Daikin 1 PK Standard',
                'kategori_barang' => 'Elektronik',
                'gambar_aset'     => null,
                'qr_code'         => null,
                'jumlah'          => 3,
                'kondisi'         => 'Rusak Berat',
                'created_at'      => $now->copy()->subYears(2),
                'updated_at'      => $now->copy()->subDays(10),
            ],
        ];

        foreach ($data_aset as $aset) {
            DB::table('asets')->updateOrInsert(['kode_aset' => $aset['kode_aset']], $aset);
        }

        $this->command->info('Data Aset Barang Dummy berhasil ditambahkan ke dalam tabel asets! 📦');
    }
}