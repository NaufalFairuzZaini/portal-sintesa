<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kriteria;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * QA/QC tambahan: kasus negatif & RBAC yang sebelumnya lolos.
 * Layanan eksternal tidak dihubungi.
 */
class QaQcTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?string $bidang = null): User
    {
        return User::create([
            'name' => 'User ' . $role,
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => Hash::make('password-rahasia'),
            'role' => $role,
            'bidang' => $bidang,
        ]);
    }

    public function test_ikm_cannot_open_staff_modules(): void
    {
        $ikm = $this->user('ikm');
        foreach (['/telebulk', '/aset', '/aset/create', '/e-surat', '/e-surat/create',
                  '/arsip-dokumen', '/jadwal-acara'] as $url) {
            $this->actingAs($ikm)->get($url)->assertForbidden();
        }
        // Modul milik IKM tetap terbuka.
        $this->actingAs($ikm)->get('/pengaduan')->assertOk();

        $admin = $this->user('admin', 'AI');
        foreach (['/telebulk', '/aset', '/e-surat', '/arsip-dokumen', '/jadwal-acara'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_login_wrong_password_and_empty_validation(): void
    {
        $user = $this->user('admin', 'AI');
        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
        $this->post('/register', [
            'name' => '', 'email' => 'bukan-email',
            'password' => '123', 'password_confirmation' => '456',
        ])->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_akun_rejects_invalid_role_and_self_delete(): void
    {
        $super = $this->user('superadmin');
        $this->actingAs($super)->post('/akun/store', [
            'name' => 'X', 'email' => 'x@example.test',
            'password' => 'rahasia123', 'role' => 'hacker',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);

        // Admin tanpa bidang ditolak.
        $this->actingAs($super)->post('/akun/store', [
            'name' => 'Y', 'email' => 'y@example.test',
            'password' => 'rahasia123', 'role' => 'admin',
        ])->assertSessionHasErrors('bidang');

        $this->actingAs($super)->delete('/akun/' . $super->id)
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $super->id]);
    }

    public function test_aset_rejects_invalid_jumlah_and_kondisi(): void
    {
        $admin = $this->user('admin', 'AI');
        $this->actingAs($admin)->post('/aset/store', [
            'kode_aset' => 'AST-QA-1', 'nama_barang' => 'Meja',
            'kategori_barang' => 'Furnitur', 'jumlah' => -5, 'kondisi' => 'Hancur',
        ])->assertSessionHasErrors(['jumlah', 'kondisi']);
        $this->assertDatabaseMissing('asets', ['kode_aset' => 'AST-QA-1']);
    }

    public function test_pengaduan_rules(): void
    {
        $ikm = $this->user('ikm');
        $admin = $this->user('admin', 'AI');

        // Staf tidak membuat tiket; bidang tujuan harus sah.
        $this->actingAs($admin)->post('/pengaduan/store', [
            'judul_pengaduan' => 'X', 'tujuan_bidang' => 'AI', 'pesan_pertama' => 'halo',
        ])->assertForbidden();
        $this->actingAs($ikm)->post('/pengaduan/store', [
            'judul_pengaduan' => 'X', 'tujuan_bidang' => 'BidangNgawur', 'pesan_pertama' => 'halo',
        ])->assertSessionHasErrors('tujuan_bidang');

        $this->actingAs($ikm)->post('/pengaduan/store', [
            'judul_pengaduan' => 'Tiket QA', 'tujuan_bidang' => 'AI', 'pesan_pertama' => 'halo',
        ])->assertRedirect();
        $tiket = Pengaduan::firstOrFail();

        // IKM tidak bisa menutup tiketnya sendiri; staf bidang lain juga tidak.
        $this->actingAs($ikm)->put('/pengaduan/' . $tiket->id . '/selesai')->assertForbidden();
        $adminLain = $this->user('admin', 'IKT');
        $this->actingAs($adminLain)->put('/pengaduan/' . $tiket->id . '/selesai')->assertForbidden();

        // Chat dua arah, lalu staf menutup, lalu balasan ditolak.
        $this->actingAs($admin)->post('/pengaduan/' . $tiket->id . '/balas', ['pesan' => 'siap'])
            ->assertRedirect();
        $this->actingAs($admin)->put('/pengaduan/' . $tiket->id . '/selesai')->assertRedirect();
        $this->assertSame('Selesai', $tiket->fresh()->status);
        $this->actingAs($ikm)->post('/pengaduan/' . $tiket->id . '/balas', ['pesan' => 'lagi'])
            ->assertSessionHas('error');
    }

    public function test_ahp_rejects_out_of_scale_comparison(): void
    {
        $super = $this->user('superadmin');
        $c1 = Kriteria::create(['kode' => 'C1', 'nama_kriteria' => 'A', 'atribut' => 'benefit']);
        $c2 = Kriteria::create(['kode' => 'C2', 'nama_kriteria' => 'B', 'atribut' => 'benefit']);
        $this->actingAs($super)->post('/ahp/hitung', [
            'perbandingan' => [$c1->id => [$c2->id => 99]],
        ])->assertSessionHasErrors();
        $this->actingAs($super)->post('/ahp/hitung', [
            'perbandingan' => [$c1->id => [$c2->id => 'abc']],
        ])->assertSessionHasErrors();
    }

    public function test_jadwal_empty_file_does_not_wipe_existing(): void
    {
        $admin = $this->user('admin', 'AI');
        Jadwal::create([
            'tgl_kegiatan' => '2026-12-20', 'jam' => '09:00', 'tgl_booking' => '-',
            'tempat_kegiatan' => 'Aula', 'nama_kegiatan' => 'Rapat',
            'bidang_penyelenggara' => 'AI', 'keterangan' => '-',
        ]);
        $csv = UploadedFile::fake()->createWithContent('jadwal.csv', "Tanggal,Jam,Booking,Tempat,Kegiatan,Bidang,Keterangan\n");
        $this->actingAs($admin)->post('/jadwal-acara/upload-file', ['file_jadwal' => $csv])
            ->assertSessionHasErrors('file_jadwal');
        $this->assertSame(1, Jadwal::count());

        // Link non-Google ditolak.
        $this->actingAs($admin)->post('/jadwal-acara/simpan-link', [
            'link' => 'https://example.com/spreadsheets/d/abc123',
        ])->assertSessionHasErrors('link');
    }

    public function test_esurat_and_telebulk_validation(): void
    {
        $admin = $this->user('admin', 'AI');
        $this->actingAs($admin)->post('/e-surat/generate', [])
            ->assertSessionHasErrors(['nomor_surat', 'tujuan_surat', 'hari']);
        $this->actingAs($admin)->post('/generate', ['template_id' => 99999])
            ->assertSessionHasErrors('template_id');
        $this->actingAs($admin)->post('/telebulk/kontak/store', [
            'nomor' => 'bukan-nomor', 'nama' => 'X',
        ])->assertSessionHasErrors('nomor');
        $this->actingAs($admin)->post('/telebulk/kontak/store', [
            'nomor' => '081234567890', 'nama' => 'Kontak QA',
        ])->assertRedirect();
        $this->assertDatabaseHas('kontaks', ['nomor' => '6281234567890']);
    }
}
