<?php

namespace Tests\Feature;

use App\Models\ArsipDokumen;
use App\Models\Aset;
use App\Models\Jadwal;
use App\Models\Kontak;
use App\Models\Kriteria;
use App\Models\Pengaduan;
use App\Models\Riwayat;
use App\Models\SubKriteria;
use App\Models\SuratTemplate;
use App\Models\User;
use App\Services\AhpSawService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Tes smoke/fitur hasil penggabungan tiga versi telebulk:
 * V1 OCR/PWA/template, V2 AHP/SAW/RBAC, V3 token bucket telebulk.
 * Layanan eksternal (Telegram/OCR Python) di-mock, tidak menghubungi
 * layanan sungguhan dan tidak memakai kredensial pengguna.
 */
class MergedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?string $bidang = null): User
    {
        return User::create([
            'name' => 'User ' . $role . ($bidang ? ' ' . $bidang : ''),
            'email' => $role . ($bidang ? '-' . strtolower($bidang) : '') . '-' . uniqid() . '@example.test',
            'password' => Hash::make('password-rahasia'),
            'role' => $role,
            'bidang' => $bidang,
        ]);
    }

    public function test_guest_redirected_and_public_pages_render(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
        // Hasil merge: generate surat tidak lagi publik.
        $this->post('/generate', ['template_id' => 1])->assertRedirect('/login');
    }

    public function test_register_creates_ikm_and_login_redirects_by_role(): void
    {
        $this->post('/register', [
            'name' => 'IKM Baru',
            'email' => 'ikm-baru@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/pengaduan');
        $this->assertDatabaseHas('users', ['email' => 'ikm-baru@example.test', 'role' => 'ikm']);
        $this->post('/logout')->assertRedirect('/login');

        $admin = $this->user('admin', 'AI');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password-rahasia'])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_superadmin_creates_account_with_role_and_bidang_preserved(): void
    {
        $super = $this->user('superadmin');
        $this->actingAs($super)->get('/akun')->assertOk();
        $this->actingAs($super)->post('/akun/store', [
            'name' => 'Admin AI',
            'email' => 'admin-ai@example.test',
            'password' => 'rahasia123',
            'role' => 'admin',
            'bidang' => 'AI',
        ])->assertRedirect();
        // Regresi mass-assignment: role/bidang tidak boleh terbuang.
        $this->assertDatabaseHas('users', [
            'email' => 'admin-ai@example.test', 'role' => 'admin', 'bidang' => 'AI',
        ]);

        $ikm = $this->user('ikm');
        $this->actingAs($ikm)->get('/akun')->assertForbidden();
        $this->actingAs($ikm)->get('/dashboard')->assertRedirect('/pengaduan');
    }

    public function test_ahp_weights_and_saw_scores_match_manual_calculation(): void
    {
        $super = $this->user('superadmin');
        $ikm = $this->user('ikm');

        $c1 = Kriteria::create(['kode' => 'C1', 'nama_kriteria' => 'Urgensi', 'atribut' => 'benefit']);
        $c2 = Kriteria::create(['kode' => 'C2', 'nama_kriteria' => 'Dampak', 'atribut' => 'benefit']);
        foreach ([$c1, $c2] as $k) {
            SubKriteria::create(['kriteria_id' => $k->id, 'nama_pilihan' => 'Tinggi', 'nilai' => 5]);
            SubKriteria::create(['kriteria_id' => $k->id, 'nama_pilihan' => 'Rendah', 'nilai' => 1]);
        }

        // Matriks [[1,3],[1/3,1]] => bobot manual [0.75, 0.25], CR = 0.
        $this->actingAs($super)->post('/ahp/hitung', [
            'perbandingan' => [$c1->id => [$c2->id => 3]],
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEqualsWithDelta(0.75, (float) $c1->fresh()->bobot_ahp, 0.0001);
        $this->assertEqualsWithDelta(0.25, (float) $c2->fresh()->bobot_ahp, 0.0001);
        $this->actingAs($ikm)->get('/ahp')->assertForbidden();

        // Tiket A nilai (5,1) => SAW 0.75*1 + 0.25*0.2 = 0.80
        // Tiket B nilai (1,5) => SAW 0.75*0.2 + 0.25*1 = 0.40
        $this->actingAs($ikm)->post('/pengaduan/store', [
            'judul_pengaduan' => 'Tiket A', 'tujuan_bidang' => 'AI',
            'pesan_pertama' => 'Tolong A',
            'nilai_kriteria' => [$c1->id => 5, $c2->id => 1],
        ])->assertRedirect();
        $this->actingAs($ikm)->post('/pengaduan/store', [
            'judul_pengaduan' => 'Tiket B', 'tujuan_bidang' => 'AI',
            'pesan_pertama' => 'Tolong B',
            'nilai_kriteria' => [$c1->id => 1, $c2->id => 5],
        ])->assertRedirect();

        $a = Pengaduan::where('judul_pengaduan', 'Tiket A')->firstOrFail();
        $b = Pengaduan::where('judul_pengaduan', 'Tiket B')->firstOrFail();
        $this->assertEqualsWithDelta(0.80, (float) $a->skor_saw, 0.0001);
        $this->assertEqualsWithDelta(0.40, (float) $b->skor_saw, 0.0001);

        // Urutan SAW: A di atas B pada daftar admin bidang terkait.
        $admin = $this->user('admin', 'AI');
        $this->actingAs($admin)->get('/pengaduan?sort=saw')
            ->assertOk()->assertSeeInOrder(['Tiket A', 'Tiket B']);

        // Otorisasi chat: IKM lain & admin bidang lain tidak boleh ikut campur.
        $ikmLain = $this->user('ikm');
        $this->actingAs($ikmLain)->get('/pengaduan/' . $a->id)->assertForbidden();
        $this->actingAs($ikmLain)->post('/pengaduan/' . $a->id . '/balas', ['pesan' => 'nyelonong'])
            ->assertForbidden();
        $adminLain = $this->user('admin', 'IKT');
        $this->actingAs($adminLain)->put('/pengaduan/' . $a->id . '/selesai')->assertForbidden();

        // Balas + selesai oleh admin bidang terkait, skor dihitung ulang.
        $this->actingAs($admin)->post('/pengaduan/' . $a->id . '/balas', ['pesan' => 'Siap diproses'])
            ->assertRedirect();
        $this->actingAs($admin)->put('/pengaduan/' . $a->id . '/selesai')->assertRedirect();
        $this->assertSame('Selesai', $a->fresh()->status);
    }

    public function test_arsip_ocr_fields_search_preview_download_and_ownership(): void
    {
        Storage::fake('public');
        $owner = $this->user('admin', 'AI');
        $other = $this->user('admin', 'IKT');

        $this->actingAs($owner)->post('/arsip-dokumen/store', [
            'dokumen_pdf' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n% isi pdf uji\n"),
            'judul' => 'Surat Undangan Rapat',
            'nomor_surat' => '001/UND/2026',
            'kategori' => 'Undangan',
            'isi_teks_ocr' => 'isi dokumen tentang rapat koordinasi industri kecil',
            'waktu_proses_detik' => 1.25,
            'konfigurasi_ocr' => '{"pipeline":"test"}',
        ])->assertRedirect(route('arsip.index'));

        $arsip = ArsipDokumen::firstOrFail();
        $this->assertSame($owner->id, (int) $arsip->user_id);
        Storage::disk('public')->assertExists($arsip->file_path);

        // Pencarian teks OCR (fallback LIKE di SQLite).
        $this->actingAs($owner)->get('/arsip-dokumen?search=koordinasi')
            ->assertOk()->assertSee('Surat Undangan Rapat');
        $this->actingAs($owner)->get('/arsip-dokumen/' . $arsip->id . '/preview')->assertOk();
        $this->actingAs($owner)->get('/arsip-dokumen/' . $arsip->id . '/download')->assertOk();

        // Pengguna lain tidak boleh preview/download/update/hapus.
        $this->actingAs($other)->get('/arsip-dokumen/' . $arsip->id . '/preview')->assertForbidden();
        $this->actingAs($other)->get('/arsip-dokumen/' . $arsip->id . '/download')->assertForbidden();
        $this->actingAs($other)->delete('/arsip-dokumen/' . $arsip->id)->assertForbidden();

        $this->actingAs($owner)->put('/arsip-dokumen/' . $arsip->id, [
            'judul' => 'Surat Undangan Rapat (Revisi)',
            'nomor_surat' => '001/UND/2026',
            'kategori' => 'Undangan',
        ])->assertRedirect(route('arsip.index'));
        $this->assertSame('Surat Undangan Rapat (Revisi)', $arsip->fresh()->judul);

        $this->actingAs($owner)->delete('/arsip-dokumen/' . $arsip->id)
            ->assertRedirect(route('arsip.index'));
        $this->assertDatabaseMissing('arsip_dokumens', ['id' => $arsip->id]);
    }

    public function test_aset_crud_and_jadwal_csv_upload(): void
    {
        Storage::fake('public');
        $admin = $this->user('admin', 'AI');

        $this->actingAs($admin)->post('/aset/store', [
            'kode_aset' => 'AST-001', 'nama_barang' => 'Laptop',
            'kategori_barang' => 'Elektronik', 'jumlah' => 2, 'kondisi' => 'Baik',
        ])->assertRedirect('/aset');
        $aset = Aset::firstOrFail();
        $this->actingAs($admin)->get('/aset')->assertOk()->assertSee('Laptop');
        $this->actingAs($admin)->put('/aset/' . $aset->id, [
            'kode_aset' => 'AST-001', 'nama_barang' => 'Laptop Kerja',
            'kategori_barang' => 'Elektronik', 'jumlah' => 3, 'kondisi' => 'Baik',
        ])->assertRedirect('/aset');
        $this->assertSame('Laptop Kerja', $aset->fresh()->nama_barang);
        $this->actingAs($admin)->delete('/aset/' . $aset->id)->assertRedirect('/aset');
        $this->assertDatabaseMissing('asets', ['id' => $aset->id]);

        $csv = "Tanggal,Jam,Booking,Tempat,Kegiatan,Bidang,Keterangan\n"
            . "2026-12-20,09:00,2026-12-18,Aula,Rapat Koordinasi,AI,Rutin\n";
        $this->actingAs($admin)->post('/jadwal-acara/upload-file', [
            'file_jadwal' => UploadedFile::fake()->createWithContent('jadwal.csv', $csv),
        ])->assertRedirect();
        $this->assertDatabaseHas('jadwals', ['nama_kegiatan' => 'Rapat Koordinasi']);
        $this->actingAs($admin)->get('/jadwal-acara')->assertOk();
    }

    public function test_template_surat_upload_get_generate_update_destroy(): void
    {
        $super = $this->user('superadmin');
        $admin = $this->user('admin', 'AI');
        $docx = storage_path('app/public/templates/undangan_ikm.docx');
        $this->assertFileExists($docx);

        $upload = new UploadedFile($docx, 'undangan_ikm.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
        $this->actingAs($super)->post('/e-surat/store', [
            'nama_template' => 'Undangan IKM', 'file_word' => $upload,
        ])->assertRedirect(route('esurat.index'));

        $template = SuratTemplate::firstOrFail();
        $this->actingAs($super)->get('/e-surat/get-template/' . $template->id)
            ->assertOk()->assertJsonPath('nama_template', 'Undangan IKM');
        $this->actingAs($super)->post('/generate', ['template_id' => $template->id])->assertOk();
        $this->actingAs($super)->put('/template-surat/' . $template->id, [
            'nama_template' => 'Undangan IKM Baru',
        ])->assertRedirect();
        $this->assertSame('Undangan IKM Baru', $template->fresh()->nama_template);

        // Hapus hanya superadmin.
        $this->actingAs($admin)->delete('/e-surat/' . $template->id)->assertRedirect();
        $this->assertDatabaseHas('surat_templates', ['id' => $template->id]);
        $this->actingAs($super)->delete('/e-surat/' . $template->id)->assertRedirect();
        $this->assertDatabaseMissing('surat_templates', ['id' => $template->id]);
    }

    public function test_telebulk_token_bucket_kirim_arsip_and_kontak_with_mock_python(): void
    {
        $admin = $this->user('admin', 'AI');
        Http::fake([
            '127.0.0.1:8001/api-kirim/' => Http::response([
                'status' => 'sukses',
                'pesan' => 'Terkirim',
                'rincian' => [[
                    'nomor' => '6281200000000', 'status' => 'Sukses',
                    'waktu_tunggu' => 2.5, 'durasi_kirim' => 0.75,
                ]],
            ], 200),
        ]);

        // Belum terhubung Telegram -> ditolak sebelum memanggil Python.
        $this->actingAs($admin)->postJson('/telebulk/kirim', [
            'target' => '6281200000000', 'pesan' => 'Halo',
        ])->assertForbidden();

        $this->actingAs($admin)
            ->withSession(['tg_status' => 'authenticated'])
            ->postJson('/telebulk/kirim', [
                'target' => '6281200000000', 'pesan' => 'Halo IKM',
                'mode' => 'token_bucket', 'capacity' => 3, 'refill_rate' => 0.2,
            ])->assertOk();

        $this->assertDatabaseHas('riwayats', [
            'target' => '6281200000000', 'status' => 'Sukses',
            'metode' => 'token_bucket', 'kapasitas_bucket' => 3,
        ]);
        $riwayat = Riwayat::firstOrFail();
        $this->assertEqualsWithDelta(2.5, (float) $riwayat->waktu_tunggu, 0.001);
        $this->assertEqualsWithDelta(0.75, (float) $riwayat->durasi_kirim, 0.001);
        $this->assertDatabaseHas('kontaks', ['nomor' => '6281200000000']);

        $this->actingAs($admin)->getJson('/telebulk/arsip')
            ->assertOk()->assertJsonPath('0.metode', 'token_bucket')
            ->assertJsonPath('0.waktu_tunggu', 2.5);

        // CRUD kontak.
        $this->actingAs($admin)->post(route('telebulk.kontak.store'), [
            'nomor' => '081299999999', 'nama' => 'Budi',
        ])->assertRedirect();
        $this->assertDatabaseHas('kontaks', ['nomor' => '6281299999999', 'nama' => 'Budi']);
        $this->actingAs($admin)->post(route('telebulk.kontak.update'), [
            'nomor' => '6281299999999', 'nama' => 'Budi Santoso',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('telebulk.kontak.delete'), [
            'nomor' => '6281299999999',
        ])->assertRedirect();
        $this->assertDatabaseMissing('kontaks', ['nomor' => '6281299999999']);
        $this->actingAs($admin)->get('/telebulk')->assertOk();
    }

    public function test_telebulk_kirim_when_python_service_down_records_failure(): void
    {
        $admin = $this->user('admin', 'AI');
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->actingAs($admin)
            ->withSession(['tg_status' => 'authenticated'])
            ->postJson('/telebulk/kirim', [
                'target' => '6281200000000', 'pesan' => 'Halo',
                'mode' => 'fixed_delay', 'capacity' => 3, 'refill_rate' => 0.2,
            ])->assertStatus(500);
        $this->assertDatabaseHas('riwayats', ['metode' => 'fixed_delay']);
        $this->assertStringStartsWith('Gagal', Riwayat::firstOrFail()->status);
    }

    public function test_pwa_assets_exist_and_manifest_is_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('SINTESA', $manifest['short_name']);
        $this->assertNotEmpty($manifest['icons']);
        foreach (['sw.js', 'pwa-icon-192.png', 'pwa-icon-512.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }
        [$w192] = getimagesize(public_path('pwa-icon-192.png'));
        [$w512] = getimagesize(public_path('pwa-icon-512.png'));
        $this->assertSame(192, $w192);
        $this->assertSame(512, $w512);
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('manifest.json', $layout);
        $this->assertStringContainsString('/ahp', $layout);
    }
}
