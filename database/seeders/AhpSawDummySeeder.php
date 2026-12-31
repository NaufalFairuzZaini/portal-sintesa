<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Kriteria;
use App\Models\SubKriteria;
use App\Models\AhpPerbandingan;
use App\Models\Pengaduan;
use App\Models\PengaduanChat;
use App\Models\PengaduanNilai;
use App\Services\AhpSawService;

class AhpSawDummySeeder extends Seeder
{
    public function run(): void
    {
        $ahpSawService = new AhpSawService();
        $seedPassword = env('SEED_IKM_PASSWORD') ?: Str::random(12);
        $emailsDummy = ['logam.bugasan@smg.co.id', 'lunpia.lina@gmail.com',
            'bandeng.pamularsih@gmail.com', 'batikhadi@yahoo.com'];
        $adaAkunBaru = User::whereIn('email', $emailsDummy)->count() < count($emailsDummy);
        if ($adaAkunBaru && !env('SEED_IKM_PASSWORD')) {
            $this->command?->warn('Password akun dummy IKM: ' . $seedPassword);
        } elseif (!$adaAkunBaru) {
            $this->command?->warn('Akun dummy IKM sudah ada; password lama tidak diubah oleh seeder.');
        }

        // =====================================================================
        // 1. SEED KRITERIA & SUB-KRITERIA (PILIHAN DROPDOWN IKM)
        // =====================================================================
        $dataKriteria = [
            [
                'kode' => 'C1',
                'nama_kriteria' => 'Tingkat Urgensi Masalah',
                'atribut' => 'benefit',
                'subs' => [
                    ['nama_pilihan' => 'Konsultasi umum / informasi jadwal program dinas', 'nilai' => 1],
                    ['nama_pilihan' => 'Kendala administrasi ringan (pembaruan data/profil IKM)', 'nilai' => 2],
                    ['nama_pilihan' => 'Kendala perizinan/sertifikasi (NIB, SIINas, Halal, TKDN) mendekati tenggat', 'nilai' => 3],
                    ['nama_pilihan' => 'Gangguan rantai pasok bahan baku atau hambatan distribusi produk', 'nilai' => 4],
                    ['nama_pilihan' => 'Darurat — operasional produksi terhenti / ancaman sanksi hukum', 'nilai' => 5],
                ],
            ],
            [
                'kode' => 'C2',
                'nama_kriteria' => 'Dampak Terhadap Produksi & Tenaga Kerja',
                'atribut' => 'benefit',
                'subs' => [
                    ['nama_pilihan' => 'Tidak mengganggu proses produksi harian', 'nilai' => 1],
                    ['nama_pilihan' => 'Menurunkan kapasitas produksi di bawah 25%', 'nilai' => 2],
                    ['nama_pilihan' => 'Menghambat 25% - 50% kapasitas produksi usaha', 'nilai' => 3],
                    ['nama_pilihan' => 'Melumpuhkan lebih dari 50% lini produksi utama', 'nilai' => 4],
                    ['nama_pilihan' => 'Berdampak langsung pada seluruh pekerja & kelangsungan usaha', 'nilai' => 5],
                ],
            ],
            [
                'kode' => 'C3',
                'nama_kriteria' => 'Skala / Kelompok Usaha IKM',
                'atribut' => 'benefit',
                'subs' => [
                    ['nama_pilihan' => 'Industri mikro perorangan (1 - 4 tenaga kerja)', 'nilai' => 1],
                    ['nama_pilihan' => 'Industri kecil mandiri (5 - 19 tenaga kerja)', 'nilai' => 2],
                    ['nama_pilihan' => 'Industri menengah (20 - 99 tenaga kerja)', 'nilai' => 3],
                    ['nama_pilihan' => 'Kelompok Usaha Bersama (KUB) / Koperasi IKM', 'nilai' => 4],
                    ['nama_pilihan' => 'Sentra IKM terpadu / klaster unggulan Kota Semarang', 'nilai' => 5],
                ],
            ],
            [
                'kode' => 'C4',
                'nama_kriteria' => 'Kesiapan Dokumen Pendukung',
                'atribut' => 'benefit',
                'subs' => [
                    ['nama_pilihan' => 'Belum memiliki legalitas maupun dokumen pendukung', 'nilai' => 1],
                    ['nama_pilihan' => 'Baru memiliki surat pengantar kelurahan/kecamatan', 'nilai' => 2],
                    ['nama_pilihan' => 'Memiliki NIB aktif, dokumen teknis masih proses', 'nilai' => 3],
                    ['nama_pilihan' => 'NIB & legalitas usaha lengkap, kurang lampiran proposal', 'nilai' => 4],
                    ['nama_pilihan' => 'Seluruh dokumen legalitas (NIB, SK/Kemenkumham) & bukti lengkap', 'nilai' => 5],
                ],
            ],
        ];

        $kriteriaMap = [];
        foreach ($dataKriteria as $item) {
            $kriteria = Kriteria::updateOrCreate(
                ['kode' => $item['kode']],
                ['nama_kriteria' => $item['nama_kriteria'], 'atribut' => $item['atribut']]
            );
            $kriteriaMap[$item['kode']] = $kriteria->id;

            SubKriteria::where('kriteria_id', $kriteria->id)->delete();
            foreach ($item['subs'] as $sub) {
                SubKriteria::create([
                    'kriteria_id'  => $kriteria->id,
                    'nama_pilihan' => $sub['nama_pilihan'],
                    'nilai'        => $sub['nilai'],
                ]);
            }
        }

        // =====================================================================
        // 2. SEED MATRIKS PERBANDINGAN BERPASANGAN AHP (KONSISTEN CR ~ 0.048 <= 0.1)
        // =====================================================================
        $matriksSaaty = [
            'C1' => ['C1' => 1,      'C2' => 2,      'C3' => 3,      'C4' => 4],
            'C2' => ['C1' => 0.5,    'C2' => 1,      'C3' => 2,      'C4' => 3],
            'C3' => ['C1' => 0.3333, 'C2' => 0.5,    'C3' => 1,      'C4' => 2],
            'C4' => ['C1' => 0.25,   'C2' => 0.3333, 'C3' => 0.5,    'C4' => 1],
        ];

        foreach ($matriksSaaty as $kode1 => $kolom) {
            foreach ($kolom as $kode2 => $nilai) {
                AhpPerbandingan::updateOrCreate(
                    [
                        'kriteria_1_id' => $kriteriaMap[$kode1],
                        'kriteria_2_id' => $kriteriaMap[$kode2],
                    ],
                    ['nilai_perbandingan' => $nilai]
                );
            }
        }

        // Hitung & simpan bobot AHP otomatis ke tabel kriterias
        $ahpSawService->hitungAhp();

        // =====================================================================
        // 3. PASTIKAN AKUN DUMMY IKM TERSEDIA (JIKA BELUM ADA DI DB)
        // =====================================================================
        $ikmLogam = User::firstOrCreate(
            ['email' => 'logam.bugasan@smg.co.id'],
            [
                'name'     => 'Sentra Logam Bugasan (Bpk. Joko)',
                'password' => Hash::make($seedPassword),
                'role'     => 'ikm',
                'bidang'   => null,
            ]
        );

        $ikmLunpia = User::firstOrCreate(
            ['email' => 'lunpia.lina@gmail.com'],
            [
                'name'     => 'IKM Lunpia Mataram (Ibu Lina)',
                'password' => Hash::make($seedPassword),
                'role'     => 'ikm',
                'bidang'   => null,
            ]
        );

        $ikmBandeng = User::firstOrCreate(
            ['email' => 'bandeng.pamularsih@gmail.com'],
            [
                'name'     => 'IKM Bandeng Presto Pamularsih',
                'password' => Hash::make($seedPassword),
                'role'     => 'ikm',
                'bidang'   => null,
            ]
        );

        $ikmBatik = User::firstOrCreate(
            ['email' => 'batikhadi@yahoo.com'],
            [
                'name'     => 'IKM Batik Semarangan (Bpk. Hadi)',
                'password' => Hash::make($seedPassword),
                'role'     => 'ikm',
                'bidang'   => null,
            ]
        );

        // =====================================================================
        // 4. SEED 4 TIKET PENGADUAN DUMMY & NILAI KRITERIANYA
        // =====================================================================
        $daftarAduan = [
            [
                'ikm_id'          => $ikmLogam->id,
                'judul_pengaduan' => 'Pengajuan Darurat Bantuan Mesin CNC Plasma Cutting Sentra Logam',
                'tujuan_bidang'   => 'Ilmate',
                'pesan'           => 'Yth. Bapak/Ibu Dinas Perindustrian. Mesin potong plat manual di sentra kami rusak berat sehingga lebih dari 50% pesanan komponen karoseri terhenti. Kami memohon fasilitasi percepatan hibah/bantuan mesin CNC.',
                'nilai'           => ['C1' => 5, 'C2' => 4, 'C3' => 5, 'C4' => 4],
            ],
            [
                'ikm_id'          => $ikmLunpia->id,
                'judul_pengaduan' => 'Kendala Sinkronisasi NIB pada Sistem SIHALAL Jelang Audit',
                'tujuan_bidang'   => 'IAHH',
                'pesan'           => 'Selamat pagi tim Disperin. KBLI pada NIB kami gagal terbaca otomatis di sistem SIHALAL padahal jadwal pendampingan sertifikasi halal minggu depan. Seluruh dokumen legalitas sudah siap.',
                'nilai'           => ['C1' => 3, 'C2' => 3, 'C3' => 2, 'C4' => 5],
            ],
            [
                'ikm_id'          => $ikmBandeng->id,
                'judul_pengaduan' => 'Permohonan Fasilitasi Uji Masa Simpan & Kemasan Retort',
                'tujuan_bidang'   => 'AI',
                'pesan'           => 'Halo Admin Bidang Agro Industri, kami ingin berkonsultasi mengenai fasilitas uji laboratorium masa simpan dan desain kemasan vakum untuk memperluas pengiriman ke luar kota.',
                'nilai'           => ['C1' => 2, 'C2' => 2, 'C3' => 2, 'C4' => 3],
            ],
            [
                'ikm_id'          => $ikmBatik->id,
                'judul_pengaduan' => 'Informasi Jadwal Kurasi Pameran INACRAFT & Pelatihan Pewarna Alam',
                'tujuan_bidang'   => 'IKT',
                'pesan'           => 'Mohon informasi jadwal pendaftaran kurasi produk untuk pameran kerajinan tingkat nasional tahun ini bagi paguyuban perajin batik kami.',
                'nilai'           => ['C1' => 1, 'C2' => 1, 'C3' => 4, 'C4' => 3],
            ],
        ];

        foreach ($daftarAduan as $aduan) {
            $pengaduan = Pengaduan::firstOrCreate(
                ['ikm_id' => $aduan['ikm_id'], 'judul_pengaduan' => $aduan['judul_pengaduan']],
                ['tujuan_bidang' => $aduan['tujuan_bidang'], 'status' => 'Terbuka', 'skor_saw' => 0]
            );

            PengaduanChat::firstOrCreate([
                'pengaduan_id' => $pengaduan->id,
                'sender_id'    => $aduan['ikm_id'],
                'pesan'        => $aduan['pesan'],
            ]);

            foreach ($aduan['nilai'] as $kodeKriteria => $skor) {
                PengaduanNilai::updateOrCreate(
                    ['pengaduan_id' => $pengaduan->id, 'kriteria_id' => $kriteriaMap[$kodeKriteria]],
                    ['nilai' => $skor]
                );
            }
        }

        // Hitung normalisasi & skor preferensi SAW untuk seluruh tiket dummy
        $ahpSawService->hitungSaw();
    }
}