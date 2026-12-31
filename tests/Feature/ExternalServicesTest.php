<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PythonServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Split hosting InfinityFree + Render: URL layanan Python dari .env,
 * OTP lewat HTTP (exec mati di shared hosting), token bersama terkirim.
 * Semua HTTP di-mock; tidak ada layanan eksternal yang dihubungi.
 */
class ExternalServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.telegram.service_url' => 'https://sintesa-bot.onrender.com/telebulk',
            'services.ocr.service_url' => 'https://sintesa-bot.onrender.com/ocr',
            'services.telegram.service_token' => 'token-uji-rahasia',
        ]);
        $this->admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin-uji@example.test',
            'password' => Hash::make('password-rahasia'),
            'role' => 'superadmin',
        ]);
    }

    public function test_service_url_fallback_and_external_detection(): void
    {
        $this->assertTrue(PythonServices::telebulkIsExternal());
        $this->assertTrue(PythonServices::ocrIsExternal());
        config([
            'services.telegram.service_url' => 'http://127.0.0.1:8001',
            'services.ocr.service_url' => 'http://127.0.0.1:8002/',
        ]);
        $this->assertFalse(PythonServices::telebulkIsExternal());
        $this->assertSame('http://127.0.0.1:8002', PythonServices::ocrBase());
    }

    public function test_telebulk_status_and_start_use_external_url_with_token(): void
    {
        Http::fake([
            'sintesa-bot.onrender.com/telebulk/api-status/' => Http::response(
                ['status' => 'authenticated', 'phone' => '628123456789'], 200
            ),
        ]);

        $this->actingAs($this->admin)->get('/telebulk')->assertOk();
        $this->actingAs($this->admin)->post('/telebulk/start-mesin')
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) =>
            $request->url() === 'https://sintesa-bot.onrender.com/telebulk/api-status/'
            && $request->hasHeader('X-Service-Token', 'token-uji-rahasia'));
    }

    public function test_otp_flow_goes_over_http_not_exec(): void
    {
        Http::fake([
            'sintesa-bot.onrender.com/telebulk/login/send-code' => Http::response(
                ['status' => 'CODE_SENT', 'phone_code_hash' => 'hash-uji'], 200
            ),
            'sintesa-bot.onrender.com/telebulk/login/verify-code' => Http::response(
                ['status' => 'LOGIN_SUCCESS'], 200
            ),
            'sintesa-bot.onrender.com/telebulk/login/session-string' => Http::response(
                ['status' => 'ok', 'session_string' => 'string-sesi-uji'], 200
            ),
        ]);
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->post('/telebulk/auth/phone', ['phone' => '8123456789'])
            ->assertSessionHas('success')
            ->assertSessionHas('tg_hash', 'hash-uji');

        $this->actingAs($this->admin)
            ->withSession(['tg_phone' => '8123456789', 'tg_hash' => 'hash-uji'])
            ->post('/telebulk/auth/otp', ['otp' => '12345', 'password_2fa' => 'rahasia-2fa'])
            ->assertSessionHas('success');

        // Session string tersimpan terenkripsi, bukan teks polos.
        Storage::disk('local')->assertExists('private/telegram-session.enc');
        $tersimpan = Storage::disk('local')->get('private/telegram-session.enc');
        $this->assertStringNotContainsString('string-sesi-uji', $tersimpan);
        $this->assertSame('string-sesi-uji', Crypt::decryptString($tersimpan));

        Http::assertSent(fn ($request) =>
            str_ends_with($request->url(), '/login/verify-code')
            && $request['password_2fa'] === 'rahasia-2fa'
            && $request->hasHeader('X-Service-Token', 'token-uji-rahasia'));
    }

    public function test_start_restores_session_string_after_render_restart(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(
            'private/telegram-session.enc',
            Crypt::encryptString('string-sesi-uji')
        );
        Http::fake([
            'sintesa-bot.onrender.com/telebulk/api-status/' => Http::response(
                ['status' => 'unauthenticated'], 200
            ),
            'sintesa-bot.onrender.com/telebulk/login/restore-session' => Http::response(
                ['status' => 'authenticated', 'phone' => '628123456789'], 200
            ),
        ]);

        $this->actingAs($this->admin)->post('/telebulk/start-mesin')
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) =>
            str_ends_with($request->url(), '/login/restore-session')
            && $request['session_string'] === 'string-sesi-uji'
            && $request->hasHeader('X-Service-Token', 'token-uji-rahasia'));
    }

    public function test_ocr_preview_uses_external_url_with_token(): void
    {
        Http::fake([
            'sintesa-bot.onrender.com/ocr/extract' => Http::response([
                'teks_terindeks' => 'surat undangan rapat koordinasi',
                'confidence_score' => 95.0,
            ], 200),
            'sintesa-bot.onrender.com/ocr/' => Http::response(['status' => 'online'], 200),
        ]);

        $file = UploadedFile::fake()->createWithContent('dokumen.pdf', "%PDF-1.4\nisi dokumen uji\n");
        $this->actingAs($this->admin)
            ->postJson('/arsip-dokumen/preview-ocr', ['files' => [$file]])
            ->assertOk()
            ->assertJsonPath('teks_terindeks', 'surat undangan rapat koordinasi');

        Http::assertSent(fn ($request) =>
            $request->url() === 'https://sintesa-bot.onrender.com/ocr/extract'
            && $request->hasHeader('X-Service-Token', 'token-uji-rahasia'));
    }
}
