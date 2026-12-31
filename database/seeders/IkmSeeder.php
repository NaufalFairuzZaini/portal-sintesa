<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User; // Pastikan model User di-import

class IkmSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Password seed dari .env; bila kosong dibuat acak dan ditampilkan sekali di terminal.
        $seedPassword = env('SEED_IKM_PASSWORD') ?: Str::random(12);
        $data_ikm = [
            ['name' => 'IKM Lunpia Mataram (Ibu Lina)', 'email' => 'lunpia.lina@gmail.com'],
            ['name' => 'IKM Batik Semarangan (Bpk. Hadi)', 'email' => 'batikhadi@yahoo.com'],
            ['name' => 'Sentra Logam Bugasan (Bpk. Joko)', 'email' => 'logam.bugasan@smg.co.id'],
            ['name' => 'IKM Bandeng Presto Pamularsih', 'email' => 'bandeng.pamularsih@gmail.com'],
            ['name' => 'Mebel Jati Mijen (Bpk. Agus)', 'email' => 'mebel.mijen@gmail.com'],
            ['name' => 'IKM Tahu Bakso Mapan (Ibu Sari)', 'email' => 'tahubakso.mapan@gmail.com'],
            ['name' => 'CV Konveksi Genuk Indah', 'email' => 'konveksi.genuk@yahoo.com'],
            ['name' => 'IKM Kopi Gunungpati (Bpk. Rahmat)', 'email' => 'kopi.gunungpati@gmail.com'],
            ['name' => 'Kerajinan Tas Kulit Mandiri', 'email' => 'kulit.mandiri@smg.co.id'],
            ['name' => 'IKM Jamu Herbal Tembalang', 'email' => 'herbal.tembalang@gmail.com'],
        ];

        $adaAkunBaru = User::whereIn('email', array_column($data_ikm, 'email'))->count() < count($data_ikm);
        if ($adaAkunBaru && !env('SEED_IKM_PASSWORD')) {
            $this->command?->warn('Password seed (IkmSeeder.php): ' . $seedPassword . ' — catat dan ganti setelah login pertama.');
        } elseif (!$adaAkunBaru) {
            $this->command?->warn('Akun IKM contoh sudah ada; password lama tidak diubah oleh seeder.');
        }
        foreach ($data_ikm as $ikm) {
            User::firstOrCreate(
                ['email' => $ikm['email']],
                [                'name' => $ikm['name'],

                'password' => Hash::make($seedPassword),
                'role' => 'ikm', 
                ]
            );
        }
    }
}