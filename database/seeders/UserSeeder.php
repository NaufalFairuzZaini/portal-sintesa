<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Password seed dari .env; bila kosong dibuat acak dan ditampilkan sekali di terminal.
        $seedPassword = env('SEED_USER_PASSWORD') ?: Str::random(12);
        // firstOrCreate tidak mengubah akun lama: password hanya dicetak bila
        // memang ada akun baru yang dibuat, agar tidak menyesatkan saat rerun.
        $emailsAwal = ['sekretariat@smg.go.id', 'ilmate@smg.go.id', 'ai@smg.go.id',
            'iahh@smg.go.id', 'ikt@smg.go.id', 'ikm.budi@gmail.com'];
        $adaAkunBaru = User::whereIn('email', $emailsAwal)->count() < count($emailsAwal);
        if ($adaAkunBaru && !env('SEED_USER_PASSWORD')) {
            $this->command?->warn('Password seed (UserSeeder.php): ' . $seedPassword . ' — catat dan ganti setelah login pertama.');
        } elseif (!$adaAkunBaru) {
            $this->command?->warn('Akun awal sudah ada; password/role lama tidak diubah oleh seeder.');
        }
        // 1. Superadmin (Sekretariat)
        User::firstOrCreate(
            ['email' => 'sekretariat@smg.go.id'],
            [            'name' => 'Sekretariat Disperin',

            'password' => Hash::make($seedPassword),
            'role' => 'superadmin'
            ]
        );

        // 2. Admin (4 Bidang)
        $bidangs = ['Ilmate', 'AI', 'IAHH', 'IKT'];
        foreach ($bidangs as $bidang) {
            User::firstOrCreate(
                ['email' => strtolower($bidang) . '@smg.go.id'],
                [                'name' => 'Bidang ' . $bidang,

                'password' => Hash::make($seedPassword),
                'role' => 'admin',
                'bidang' => $bidang
                ]
            );
        }

        // 3. Contoh User IKM
        User::firstOrCreate(
            ['email' => 'ikm.budi@gmail.com'],
            [            'name' => 'IKM Maju Jaya (Bpk. Budi)',

            'password' => Hash::make($seedPassword),
            'role' => 'ikm'
            ]
        );
    }
}