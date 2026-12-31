<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;

class PengaduanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $now = Carbon::now();

        // Hasil merge: jangan pakai ID user hardcoded. Ambil admin per bidang
        // dan tiga user IKM pertama dari database; lewati bila belum ada.
        $adminByBidang = User::where('role', 'admin')->pluck('id', 'bidang');
        $ikmIds = User::where('role', 'ikm')->orderBy('id')->pluck('id')->all();
        if (count($ikmIds) < 3 || !isset($adminByBidang['IAHH'], $adminByBidang['Ilmate'], $adminByBidang['IKT'])) {
            $this->command?->warn('PengaduanSeeder dilewati: jalankan UserSeeder dan IkmSeeder dulu.');
            return;
        }
        if (DB::table('pengaduans')->where('judul_pengaduan', 'Kendala Sinkronisasi NIB pada Sistem SIHALAL')->exists()) {
            $this->command?->info('PengaduanSeeder sudah pernah dijalankan, dilewati.');
            return;
        }
        [$ikm1, $ikm2, $ikm3] = [$ikmIds[0], $ikmIds[1], $ikmIds[2]];

        // ======================================================================
        // TIKET 1: LUNPIA MATARAM (ID: 9) -> BIDANG IAHH (ID: 5)
        // Status: Terbuka (Terkait Sertifikasi Halal)
        // ======================================================================
        $tiket1_id = DB::table('pengaduans')->insertGetId([
            'ikm_id'          => $ikm1,
            'judul_pengaduan' => 'Kendala Sinkronisasi NIB pada Sistem SIHALAL',
            'tujuan_bidang'   => 'IAHH',
            'status'          => 'Terbuka', // DIUBAH KE TERBUKA SESUAI ENUM MIGRATION
            'created_at'      => $now->copy()->subDays(2),
            'updated_at'      => $now->copy()->subDays(1),
        ]);

        DB::table('pengaduan_chats')->insert([
            [
                'pengaduan_id' => $tiket1_id, 
                'sender_id'    => $ikm1, // IKM yang kirim
                'pesan'        => 'Selamat pagi, tim Disperin. Saya sedang mengikuti program fasilitasi Sertifikasi Halal Gratis (SEHATI). Namun, saat saya memasukkan Nomor Induk Berusaha (NIB) ke sistem, muncul notifikasi bahwa KBLI tidak sesuai dengan kriteria industri pangan. Mohon arahannya.', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subDays(2), 
                'updated_at'   => $now->copy()->subDays(2)
            ],
            [
                'pengaduan_id' => $tiket1_id, 
                'sender_id'    => $adminByBidang['IAHH'], // Admin IAHH yang balas
                'pesan'        => 'Selamat pagi, Ibu Lina. Menindaklanjuti kendala tersebut, kemungkinan terdapat ketidaksesuaian titik koma pada deskripsi KBLI di sistem OSS. Boleh mohon dikirimkan file PDF NIB beserta lampiran KBLI-nya agar kami bantu cek silang dengan satgas Halal?', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subDays(1), 
                'updated_at'   => $now->copy()->subDays(1)
            ],
            [
                'pengaduan_id' => $tiket1_id, 
                'sender_id'    => $ikm1, // IKM balas pakai lampiran
                'pesan'        => 'Baik, Bapak/Ibu. Berikut saya lampirkan dokumen NIB dan tangkapan layar error di sistem. Terima kasih atas bantuan cepatnya.', 
                'file_path'    => 'uploads/pengaduan/nib_lunpia.pdf', // Contoh file dummy
                'created_at'   => $now, 
                'updated_at'   => $now
            ],
        ]);


        // ======================================================================
        // TIKET 2: SENTRA LOGAM BUGASAN (ID: 11) -> BIDANG ILMATE (ID: 3)
        // Status: Terbuka (Terkait Bantuan Mesin Hibah)
        // ======================================================================
        $tiket2_id = DB::table('pengaduans')->insertGetId([
            'ikm_id'          => $ikm2,
            'judul_pengaduan' => 'Prosedur Pengajuan Hibah Mesin Potong Pelat CNC',
            'tujuan_bidang'   => 'Ilmate',
            'status'          => 'Terbuka', // DIUBAH KE TERBUKA SESUAI ENUM MIGRATION
            'created_at'      => $now->copy()->subHours(5),
            'updated_at'      => $now->copy()->subHours(5),
        ]);

        DB::table('pengaduan_chats')->insert([
            [
                'pengaduan_id' => $tiket2_id, 
                'sender_id'    => $ikm2, // IKM yang kirim
                'pesan'        => 'Yth. Bapak/Ibu Dinas Perindustrian. Mewakili paguyuban Sentra Logam Bugasan, kami ingin menanyakan prosedur pengajuan bantuan mesin CNC Plasma Cutting. Mesin potong manual di sentra kami usianya sudah lebih dari 10 tahun dan sangat menghambat kapasitas produksi pesanan komponen karoseri saat ini.', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subHours(5), 
                'updated_at'   => $now->copy()->subHours(5)
            ],
            [
                'pengaduan_id' => $tiket2_id, 
                'sender_id'    => $adminByBidang['Ilmate'], // Admin Ilmate yang balas
                'pesan'        => 'Selamat siang, Bpk. Joko. Untuk pengajuan bantuan hibah mesin tahun anggaran 2027, paguyuban wajib menyusun proposal yang ditujukan kepada Kepala Dinas, melampirkan profil kelompok, susunan pengurus, dan analisa kebutuhan mesin. Apakah paguyuban Bapak sudah memiliki legalitas Kemenkumham?', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subHours(2), 
                'updated_at'   => $now->copy()->subHours(2)
            ],
            [
                'pengaduan_id' => $tiket2_id, 
                'sender_id'    => $ikm2, // IKM membalas lagi
                'pesan'        => 'Untuk legalitas paguyuban berbentuk KUB (Kelompok Usaha Bersama) sudah ada SK dari Kelurahan, namun untuk Kemenkumham sedang dalam proses. Apakah kami masih bisa mengajukan proposalnya bulan ini?', 
                'file_path'    => null, 
                'created_at'   => $now, 
                'updated_at'   => $now
            ],
        ]);


        // ======================================================================
        // TIKET 3: BATIK SEMARANGAN (ID: 10) -> BIDANG IKT (ID: 6)
        // Status: Selesai (Terkait Pameran INACRAFT)
        // ======================================================================
        $tiket3_id = DB::table('pengaduans')->insertGetId([
            'ikm_id'          => $ikm3,
            'judul_pengaduan' => 'Syarat Kurasi Pameran INACRAFT 2026',
            'tujuan_bidang'   => 'IKT',
            'status'          => 'Selesai', // TETAP SELESAI KARENA ADA DI ENUM
            'created_at'      => $now->copy()->subDays(5),
            'updated_at'      => $now->copy()->subDays(3),
        ]);

        DB::table('pengaduan_chats')->insert([
            [
                'pengaduan_id' => $tiket3_id, 
                'sender_id'    => $ikm3, // IKM yang kirim
                'pesan'        => 'Mohon informasi, apakah tahun ini Disperin Kota Semarang kembali membuka pendaftaran fasilitasi booth untuk pameran INACRAFT di Jakarta? Jika iya, kapan jadwal kurasi produknya akan dilaksanakan?', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subDays(5), 
                'updated_at'   => $now->copy()->subDays(5)
            ],
            [
                'pengaduan_id' => $tiket3_id, 
                'sender_id'    => $adminByBidang['IKT'], // Admin IKT yang balas
                'pesan'        => 'Halo Bpk. Hadi. Betul, fasilitasi INACRAFT 2026 akan dibuka. Pendaftaran kurasi akan diumumkan secara resmi melalui sistem SINTESA dan Instagram Disperin pada minggu ketiga bulan Juli. Syarat utamanya adalah produk harus memiliki inovasi motif terbaru dan kapasitas produksi minimal 100 pieces per bulan.', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subDays(4), 
                'updated_at'   => $now->copy()->subDays(4)
            ],
            [
                'pengaduan_id' => $tiket3_id, 
                'sender_id'    => $ikm3, // IKM mengucapkan terima kasih
                'pesan'        => 'Alhamdulillah, informasi yang sangat membantu. Kami akan menyiapkan portofolio motif terbaru kami. Terima kasih banyak atas pelayanannya.', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subDays(3), 
                'updated_at'   => $now->copy()->subDays(3)
            ],
            [
                'pengaduan_id' => $tiket3_id, 
                'sender_id'    => $adminByBidang['IKT'], // Admin IKT menutup tiket
                'pesan'        => 'Sama-sama, Bpk. Hadi. Tiket pengaduan ini kami tutup. Sukses selalu untuk Batik Semarangan.', 
                'file_path'    => null, 
                'created_at'   => $now->copy()->subDays(3), 
                'updated_at'   => $now->copy()->subDays(3)
            ],
        ]);
        
        $this->command->info('Data Pengaduan & Chat Dummy untuk SINTESA berhasil ditambahkan tanpa Error! 🚀');
    }
}