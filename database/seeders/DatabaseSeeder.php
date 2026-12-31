<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed bawaan hanya membuat akun awal (superadmin, admin bidang, contoh IKM).
     * Seeder data contoh/demo dijalankan manual bila diperlukan, misalnya:
     *   php artisan db:seed --class=IkmSeeder
     *   php artisan db:seed --class=AhpSawDummySeeder
     *   php artisan db:seed --class=AsetSeeder
     *   php artisan db:seed --class=PengaduanSeeder
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);
    }
}
