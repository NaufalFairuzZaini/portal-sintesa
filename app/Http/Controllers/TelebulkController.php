<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Models\Riwayat;
use App\Models\Kontak;
use App\Support\PythonExecutable;
use App\Support\PythonServices;

class TelebulkController extends Controller
{
    /**
     * Persistensi sesi Telegram untuk Render gratis (filesystem ephemeral).
     *
     * Session string diambil dari layanan Render setelah login OTP,
     * disimpan TERENKRIPSI (APP_KEY) di storage Laravel (InfinityFree),
     * dan dikirim kembali ke Render saat tombol Hidupkan ditekan setelah
     * service restart/spin-down. String tidak pernah ditampilkan ke
     * browser dan hanya bergerak lewat HTTPS + X-Service-Token.
     */
    private const SESSION_STRING_FILE = 'private/telegram-session.enc';

    private function simpanSessionStringDariRender(): void
    {
        try {
            $response = PythonServices::http(30)
                ->get(PythonServices::telebulkBase() . '/login/session-string');
            $string = $response->json('session_string');
            if ($response->successful() && is_string($string) && $string !== '') {
                Storage::disk('local')->put(
                    self::SESSION_STRING_FILE,
                    Crypt::encryptString($string)
                );
            }
        } catch (\Exception $e) {
            // Gagal menyimpan bukan kegagalan login; pengguna masih bisa
            // memasang TELEGRAM_SESSION_STRING manual di dashboard Render.
        }
    }

    private function pulihkanSessionKeRender(): bool
    {
        if (!Storage::disk('local')->exists(self::SESSION_STRING_FILE)) {
            return false;
        }
        try {
            $string = Crypt::decryptString(
                Storage::disk('local')->get(self::SESSION_STRING_FILE)
            );
            $response = PythonServices::http((int) config('services.telegram.wake_timeout', 90))
                ->asForm()
                ->post(PythonServices::telebulkBase() . '/login/restore-session', [
                    'session_string' => $string,
                ]);

            return $response->successful()
                && $response->json('status') === 'authenticated';
        } catch (\Exception $e) {
            return false;
        }
    }

    // ========================================================
    // FUNGSI INTI: Melepas Kuncian SQLite Secara Paksa & Aman
    // ========================================================
    private function bunuhMesin()
    {
        if (PythonServices::telebulkIsExternal()) {
            // Render: JANGAN mematikan proses (filesystem ephemeral, sesi
            // file akan hilang dan service restart). Cukup putuskan koneksi
            // Telethon; endpoint login di proses yang sama tetap bisa jalan.
            try {
                PythonServices::http(20)->post(PythonServices::telebulkBase() . '/api-disconnect/');
            } catch (\Exception $e) {
            }

            return;
        }

        // 1. Coba matikan lewat API secara lembut
        try {
            PythonServices::http(2)->post(PythonServices::telebulkBase() . '/api-stop/');
        } catch (\Exception $e) {
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            // Linux (systemd): api-stop membuat proses exit 0 dan unit
            // Restart=on-failure tidak menyalakannya lagi. Tunggu port
            // benar-benar tertutup agar file sesi tidak terkunci saat
            // login.py (OTP) membuka sesi yang sama.
            for ($i = 0; $i < 20; $i++) {
                $check = @fsockopen('127.0.0.1', 8001, $errno, $errstr, 1);
                if (!is_resource($check)) {
                    break;
                }
                fclose($check);
                usleep(250000);
            }
            sleep(1);

            return;
        }
        // 2. Bunuh paksa proses Windows yang masih menahan Port 8001 (Mencegah Zombie Process)
        exec("netstat -ano | findstr :8001 | findstr LISTENING", $output);
        foreach ($output as $line) {
            $parts = preg_split('/\s+/', trim($line));
            $pid = end($parts);
            if (is_numeric($pid)) {
                exec("taskkill /F /PID " . escapeshellarg($pid) . " 2> NUL");
            }
        }
        sleep(1); // Beri jeda 1 detik agar sistem operasi melepas file session sepenuhnya
    }

    public function index()
    {
        $tg_status = session('tg_status', 'unauthenticated');
        $tg_phone = session('tg_phone', '');
        $external = PythonServices::telebulkIsExternal();
        // Lokal: cek port cepat. Eksternal (Render): request HTTP-nya
        // sendiri yang membangunkan service yang tidur (cold start).
        $connection = $external ? true : @fsockopen('127.0.0.1', 8001, $errno, $errstr, 1);

        if ($connection) {
            $mesin_aktif = true;
            if (is_resource($connection)) {
                fclose($connection);
            }

            try {
                $response = PythonServices::http($external ? 25 : 3)
                    ->get(PythonServices::telebulkBase() . '/api-status/');
                if ($response->failed()) {
                    $mesin_aktif = false;
                }
                $data = $response->json();

                if (isset($data['status'])) {
                    if ($data['status'] === 'authenticated') {
                        $tg_status = 'authenticated';
                        if (isset($data['phone'])) {
                            $tg_phone = $data['phone'];
                        }
                        session(['tg_status' => 'authenticated', 'tg_phone' => $tg_phone]);
                    } elseif ($data['status'] === 'unauthenticated') {
                        if ($tg_status === 'authenticated') {
                            session()->forget(['tg_status', 'tg_phone', 'tg_hash']);
                            $tg_status = 'unauthenticated';
                        }
                    }
                }
            } catch (\Exception $e) {
            }
        } else {
            $mesin_aktif = false;
        }

        $kontaks = Kontak::latest()->get();
        return view('telebulk', compact('tg_status', 'tg_phone', 'kontaks', 'mesin_aktif'));
    }

    // Minta OTP via Background Script (Mesin FastAPI bisa dalam kondisi Mati)
    public function sendPhone(Request $request)
    {
        $request->validate(['phone' => 'required|numeric']);
        $phone = $request->phone;

        if (PythonServices::telebulkIsExternal()) {
            // InfinityFree: exec/shell_exec biasanya dimatikan, jadi OTP
            // diminta lewat HTTP ke layanan Render. Timeout longgar untuk
            // cold start service gratis yang tidur.
            try {
                $response = PythonServices::http((int) config('services.telegram.wake_timeout', 90))
                    ->asForm()
                    ->post(PythonServices::telebulkBase() . '/login/send-code', ['phone' => $phone]);
                $data = $response->json() ?? [];
            } catch (\Exception $e) {
                return back()->withErrors(['phone' => 'Layanan Telegram eksternal tidak terjangkau. Cek TELEBULK_SERVICE_URL dan status service Render, lalu coba lagi (cold start bisa ~1 menit).']);
            }
            if (($data['status'] ?? '') === 'CODE_SENT') {
                session(['tg_status' => 'waiting_code', 'tg_phone' => $phone, 'tg_hash' => $data['phone_code_hash'] ?? '']);
                return back()->with('success', 'Kode OTP telah dikirim ke Telegram Anda!');
            }
            if (($data['status'] ?? '') === 'ALREADY_LOGGED_IN') {
                $this->simpanSessionStringDariRender();
                session(['tg_status' => 'authenticated', 'tg_phone' => $phone]);
                return back()->with('success', 'Nomor ini sudah terhubung!');
            }
            return back()->withErrors(['phone' => 'Gagal meminta OTP. ' . ($data['pesan'] ?? 'Cek log service Render.')]);
        }

        // PASTIKAN MESIN MATI AGAR FILE SQLITE TIDAK TERKUNCI!
        $this->bunuhMesin();

        $script = base_path('login.py');
        $command = PythonExecutable::command() . ' ' . escapeshellarg($script) . ' send_code ' . escapeshellarg($phone) . ' 2>&1';
        $output = trim((string) shell_exec($command));

        if (str_contains($output, 'CODE_SENT')) {
            $parts = explode('|', $output);
            $hash = $parts[1] ?? '';
            session(['tg_status' => 'waiting_code', 'tg_phone' => $phone, 'tg_hash' => $hash]);
            return back()->with('success', 'Kode OTP telah dikirim ke Telegram Anda!');
        } elseif (str_contains($output, 'ALREADY_LOGGED_IN')) {
            session(['tg_status' => 'authenticated', 'tg_phone' => $phone]);
            return back()->with('success', 'Nomor ini sudah terhubung!');
        } else {
            $pesan = $output !== '' ? $output : 'Tidak ada keluaran dari login.py. Pastikan Python + dependensi terpasang dan TELEGRAM_API_ID/TELEGRAM_API_HASH terisi di .env.';
            return back()->withErrors(['phone' => 'Gagal meminta OTP. Log: ' . $pesan]);
        }
    }

    // Verifikasi OTP via Background Script
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric',
            'password_2fa' => 'nullable|string|max:255',
        ]);
        $phone = session('tg_phone');
        $hash = session('tg_hash');
        if (!$phone || !$hash) {
            return back()->withErrors(['otp' => 'Sesi OTP tidak ditemukan. Minta kode OTP terlebih dahulu.']);
        }

        if (PythonServices::telebulkIsExternal()) {
            try {
                $response = PythonServices::http((int) config('services.telegram.wake_timeout', 90))
                    ->asForm()
                    ->post(PythonServices::telebulkBase() . '/login/verify-code', [
                        'phone' => $phone,
                        'otp' => $request->otp,
                        'phone_code_hash' => $hash,
                        'password_2fa' => (string) $request->input('password_2fa', ''),
                    ]);
                $data = $response->json() ?? [];
            } catch (\Exception $e) {
                return back()->withErrors(['otp' => 'Layanan Telegram eksternal tidak terjangkau. Coba lagi; cold start Render bisa ~1 menit.']);
            }
            $status = $data['status'] ?? '';
            if ($status === 'LOGIN_SUCCESS' || $status === 'ALREADY_LOGGED_IN') {
                $this->simpanSessionStringDariRender();
                session(['tg_status' => 'authenticated']);
                return back()->with('success', 'Berhasil terhubung ke akun Telegram secara sah! Klik Hidupkan untuk menyalakan mesin broadcast.');
            }
            if ($status === '2FA_WRONG') {
                return back()->withErrors(['otp' => 'Password verifikasi dua langkah (2FA) salah. Minta kode OTP baru, lalu isi OTP dan password 2FA yang benar.']);
            }
            if ($status === '2FA_REQUIRED') {
                return back()->withErrors(['otp' => 'Akun Telegram ini memakai verifikasi dua langkah (2FA). Minta kode OTP baru, lalu isi kolom password 2FA di bawah OTP. Jangan nonaktifkan 2FA.']);
            }
            return back()->withErrors(['otp' => 'Verifikasi Gagal: ' . ($data['pesan'] ?? 'Cek log service Render.')]);
        }

        $script = base_path('login.py');
        $command = PythonExecutable::command() . ' ' . escapeshellarg($script) . ' verify_code ' . escapeshellarg($phone) . ' ' . escapeshellarg($request->otp) . ' ' . escapeshellarg($hash) . ' 2>&1';
        // Password 2FA diteruskan lewat environment, bukan argumen command
        // line, agar tidak tampil di daftar proses. Selalu dibersihkan lagi.
        putenv('TELEGRAM_2FA_PASSWORD=' . (string) $request->input('password_2fa', ''));
        try {
            $output = trim((string) shell_exec($command));
        } finally {
            putenv('TELEGRAM_2FA_PASSWORD');
        }

        if (str_contains($output, 'LOGIN_SUCCESS') || str_contains($output, 'ALREADY_LOGGED_IN')) {
            session(['tg_status' => 'authenticated']);
            return back()->with('success', 'Berhasil terhubung ke akun Telegram secara sah! Klik Hidupkan untuk menyalakan mesin broadcast.');
        } elseif (str_contains($output, '2FA_WRONG')) {
            return back()->withErrors(['otp' => 'Password verifikasi dua langkah (2FA) salah. Minta kode OTP baru, lalu isi OTP dan password 2FA yang benar.']);
        } elseif (str_contains($output, '2FA_REQUIRED')) {
            return back()->withErrors(['otp' => 'Akun Telegram ini memakai verifikasi dua langkah (2FA). Minta kode OTP baru, lalu isi kolom password 2FA di bawah OTP. Jangan nonaktifkan 2FA.']);
        } else {
            $pesan = $output !== '' ? $output : 'Tidak ada keluaran dari login.py. Cek Python/dependensi dan kredensial Telegram di .env.';
            return back()->withErrors(['otp' => 'Verifikasi Gagal: ' . $pesan]);
        }
    }

    // Logout Aman Tanpa Error Zombie Process
    public function logout()
    {
        // 1. Hentikan mesin secara paksa agar melepaskan kunci file
        $this->bunuhMesin();

        // 2. Hapus file sesi secara permanen
        $sessionFile = base_path('sesi_bot_saya.session');
        if (File::exists($sessionFile)) {
            File::delete($sessionFile);
        }

        session()->forget(['tg_status', 'tg_phone', 'tg_hash']);
        if (PythonServices::telebulkIsExternal()) {
            Storage::disk('local')->delete(self::SESSION_STRING_FILE);
            return back()->with('success', 'Koneksi Telegram diputus dan simpanan sesi terenkripsi dihapus. Bila TELEGRAM_SESSION_STRING juga terpasang manual di Render, hapus variabel itu di dashboard Render agar sesi benar-benar tidak bisa dipakai lagi.');
        }
        return back()->with('success', 'Sesi Telegram berhasil diputus bersih tanpa kendala.');
    }

    // Proses Kirim Pesan Bulk dengan Algoritma Token Bucket
    public function kirim(Request $request)
    {
        if (session('tg_status') !== 'authenticated') {
            return response()->json(['status' => 'Gagal! Anda harus menghubungkan Telegram terlebih dahulu.'], 403);
        }

        $validated = $request->validate([
            'target'      => 'required|string|max:10000',
            'pesan'       => 'nullable|string|max:10000',
            'mode'        => 'nullable|in:token_bucket,fixed_delay,no_limit',
            'capacity'    => 'nullable|integer|min:1|max:100',
            'refill_rate' => 'nullable|numeric|min:0.01|max:10',
            'file'        => 'nullable|file|max:20480',
        ]);

        $target     = $validated['target'];
        $pesan      = $validated['pesan'] ?? '';
        $mode       = $validated['mode'] ?? 'token_bucket';
        $capacity   = (int) ($validated['capacity'] ?? 3);
        $refillRate = (float) ($validated['refill_rate'] ?? 0.2);

        try {
            $httpClient = PythonServices::http(3600)->asMultipart();
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $httpClient->attach('file', file_get_contents($file), $file->getClientOriginalName());
            }

            $response = $httpClient->post(PythonServices::telebulkBase() . '/api-kirim/', [
                'target'      => $target,
                'pesan'       => $pesan,
                'mode'        => $mode,
                'capacity'    => $capacity,
                'refill_rate' => $refillRate,
            ]);

            $hasil = $response->json();

            // KONDISI 1: PYTHON BERHASIL MEMPROSES
            if (isset($hasil['status']) && ($hasil['status'] === 'sukses' || $hasil['status'] === 'selesai')) {
                $pesanDetail = $hasil['pesan'];

                if (isset($hasil['rincian'])) {
                    $pesanDetail .= "<br><small class='text-muted'>Metode: <b>{$mode}</b> | Bucket (b): <b>{$capacity}</b> | Rate (r): <b>{$refillRate}/dtk</b></small>";
                    foreach ($hasil['rincian'] as $laporan) {
                        Riwayat::create([
                            'target'           => $laporan['nomor'],
                            'pesan'            => $pesan,
                            'status'           => $laporan['status'],
                            'metode'           => $mode,
                            'kapasitas_bucket' => $mode === 'token_bucket' ? $capacity : null,
                            'refill_rate'      => $mode !== 'no_limit' ? $refillRate : 0,
                            'waktu_tunggu'     => $laporan['waktu_tunggu'] ?? 0,
                            'durasi_kirim'     => $laporan['durasi_kirim'] ?? 0,
                        ]);

                        if ($laporan['status'] === 'Sukses') {
                            Kontak::firstOrCreate(['nomor' => $laporan['nomor']]);
                        }
                    }
                } else {
                    Riwayat::create([
                        'target'           => $target,
                        'pesan'            => $pesan,
                        'status'           => 'Sukses',
                        'metode'           => $mode,
                        'kapasitas_bucket' => $mode === 'token_bucket' ? $capacity : null,
                        'refill_rate'      => $mode !== 'no_limit' ? $refillRate : 0,
                    ]);
                }

                return response()->json(['status' => $pesanDetail]);
            }
            // KONDISI 2: PYTHON MENOLAK/ERROR DARI DALAM
            else {
                $alasanGagal = 'Gagal (Sistem Python): ' . ($hasil['pesan'] ?? 'Terjadi kesalahan sistem.');

                Riwayat::create([
                    'target'           => $target,
                    'pesan'            => $pesan,
                    'status'           => $alasanGagal,
                    'metode'           => $mode,
                    'kapasitas_bucket' => $capacity,
                    'refill_rate'      => $refillRate,
                ]);

                return response()->json(['status' => $alasanGagal], 500);
            }
        }
        // KONDISI 3: SERVER PYTHON MATI TOTAL
        catch (\Exception $e) {
            $alasanMati = 'Gagal (Koneksi Terputus): Pastikan Mesin Broadcast sudah dihidupkan.';

            Riwayat::create([
                'target'           => $target,
                'pesan'            => $pesan,
                'status'           => $alasanMati,
                'metode'           => $mode,
                'kapasitas_bucket' => $capacity,
                'refill_rate'      => $refillRate,
            ]);

            return response()->json(['status' => $alasanMati], 500);
        }
    }

    // Mengambil Data Arsip Log beserta Metrik Token Bucket
    public function arsip()
    {
        $logs = Riwayat::latest()->get()->map(function ($item) {
            return [
                'created_at'       => $item->created_at->toIso8601String(),
                'target'           => $item->target,
                'pesan'            => $item->pesan,
                'status'           => $item->status,
                'metode'           => $item->metode ?? 'token_bucket',
                'kapasitas_bucket' => $item->kapasitas_bucket,
                'refill_rate'      => $item->refill_rate,
                'waktu_tunggu'     => $item->waktu_tunggu ?? 0,
                'durasi_kirim'     => $item->durasi_kirim ?? 0,
            ];
        });
        return response()->json($logs);
    }

    // Menyalakan Server Python
    public function startMesin()
    {
        if (PythonServices::telebulkIsExternal()) {
            // Render: "menghidupkan" = membangunkan service yang tidur dan
            // memastikan endpoint status menjawab. Kredensial Telegram ada
            // di environment Render, bukan di .env Laravel ini.
            try {
                $response = PythonServices::http((int) config('services.telegram.wake_timeout', 90))
                    ->get(PythonServices::telebulkBase() . '/api-status/');
                if ($response->successful()) {
                    if ($response->json('status') !== 'authenticated'
                        && $this->pulihkanSessionKeRender()) {
                        session(['tg_status' => 'authenticated']);
                        return back()->with('success', 'Mesin Broadcast telah dihidupkan dan sesi Telegram dipulihkan otomatis!');
                    }
                    return back()->with('success', 'Mesin Broadcast telah dihidupkan!');
                }
                return back()->with('error', 'Layanan Telegram eksternal menjawab HTTP ' . $response->status() . '. Cek SERVICE_TOKEN dan log service Render.');
            } catch (\Exception $e) {
                return back()->with('error', 'Layanan Telegram eksternal tidak terjangkau. Cek TELEBULK_SERVICE_URL dan status service Render (cold start bisa ~1 menit, coba lagi).');
            }
        }

        if (!config('services.telegram.api_id') || !config('services.telegram.api_hash')) {
            return back()->with('error', 'TELEGRAM_API_ID dan TELEGRAM_API_HASH belum diisi di .env, mesin Telegram tidak dapat dinyalakan.');
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            // Linux: mesin dijalankan systemd (sintesa-telegram.service).
            // Bila sudah menyala, selesai. Bila belum, minta systemd
            // menyalakannya lewat sudoers terbatas yang dipasang installer
            // deploy; PHP tidak menjalankan uvicorn sendiri di produksi.
            $check = @fsockopen('127.0.0.1', 8001, $errno, $errstr, 1);
            if (is_resource($check)) {
                fclose($check);

                return back()->with('success', 'Mesin Broadcast telah dihidupkan!');
            }
            exec('sudo -n /usr/bin/systemctl start sintesa-telegram.service 2>&1', $output, $exitCode);
            for ($i = 0; $i < 20; $i++) {
                usleep(500000);
                $check = @fsockopen('127.0.0.1', 8001, $errno, $errstr, 1);
                if (is_resource($check)) {
                    fclose($check);

                    return back()->with('success', 'Mesin Broadcast telah dihidupkan!');
                }
            }

            return back()->with('error', 'Mesin Broadcast gagal menyala. Cek: sudo systemctl status sintesa-telegram dan journalctl -u sintesa-telegram -n 50.');
        }

        $folderProject = base_path();
        $logFile = storage_path('logs/telebulk_service.log');
        $python = PythonExecutable::command();
        $command = 'start /B cmd /c "cd /d ' . escapeshellarg($folderProject) . ' && ' . $python . ' -m uvicorn api_python:app --host 127.0.0.1 --port 8001 > ' . escapeshellarg($logFile) . ' 2>&1"';
        pclose(popen($command, "r"));
        // Verifikasi port benar-benar terbuka sebelum mengklaim sukses.
        for ($i = 0; $i < 10; $i++) {
            usleep(500000);
            $check = @fsockopen('127.0.0.1', 8001, $errno, $errstr, 1);
            if (is_resource($check)) {
                fclose($check);
                return back()->with('success', 'Mesin Broadcast telah dihidupkan!');
            }
        }
        return back()->with('error', 'Mesin Broadcast gagal menyala. Cek storage/logs/telebulk_service.log.');
    }

    // Mematikan Server Menggunakan Helper
    public function stopMesin()
    {
        $this->bunuhMesin();
        return back()->with('success', 'Mesin Broadcast dimatikan secara aman!');
    }

    public function updateKontak(Request $request)
    {
        $request->validate(['nomor' => 'required|string|max:20|regex:/^\+?[0-9]+$/', 'nama' => 'nullable|string|max:255']);
        $kontak = Kontak::where('nomor', $request->nomor)->first();
        if ($kontak) {
            $kontak->update(['nama' => $request->nama]);
            return back()->with('success', 'Nama kontak berhasil diperbarui!');
        }
        return back()->withErrors(['kontak' => 'Kontak tidak ditemukan.']);
    }

    public function storeKontak(Request $request)
    {
        $request->validate(['nomor' => 'required|string|max:20|regex:/^\+?[0-9]+$/', 'nama' => 'nullable|string|max:255']);
        $nomor = $request->nomor;
        if (str_starts_with($nomor, '0')) {
            $nomor = '62' . substr($nomor, 1);
        }
        Kontak::firstOrCreate(['nomor' => $nomor], ['nama' => $request->nama]);
        return back()->with('success', 'Kontak baru berhasil ditambahkan!');
    }

    public function deleteKontak(Request $request)
    {
        $request->validate(['nomor' => 'required|string|max:20|regex:/^\+?[0-9]+$/']);
        Kontak::where('nomor', $request->nomor)->delete();
        return back()->with('success', 'Kontak berhasil dihapus!');
    }
}