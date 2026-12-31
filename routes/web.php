<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TelebulkController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\EsuratController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\ArsipDokumenController;
use App\Http\Controllers\TemplateSuratController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\AhpController;

// Halaman utama
Route::get('/', function () {
    return redirect('/login');
});

// Rute Login & Logout
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout']);

// Rute Registrasi IKM (Tanpa Login)
Route::get('/register', [AuthController::class, 'registerView'])->name('register');
Route::post('/register', [AuthController::class, 'registerStore'])->middleware('throttle:5,1');

// === RUTE YANG DILINDUNGI (HARUS LOGIN) ===
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Modul Pengaturan Kriteria & Bobot AHP (V2, khusus superadmin dicek di controller)
    Route::prefix('ahp')->group(function () {
        Route::get('/', [AhpController::class, 'index'])->name('ahp.index');
        Route::post('/kriteria', [AhpController::class, 'storeKriteria'])->name('ahp.kriteria.store');
        Route::delete('/kriteria/{id}', [AhpController::class, 'destroyKriteria'])->name('ahp.kriteria.destroy');
        Route::post('/sub-kriteria', [AhpController::class, 'storeSubKriteria'])->name('ahp.sub.store');
        Route::delete('/sub-kriteria/{id}', [AhpController::class, 'destroySubKriteria'])->name('ahp.sub.destroy');
        Route::post('/hitung', [AhpController::class, 'prosesPerbandingan'])->name('ahp.hitung');
    });

    // Modul Pengaduan (Sistem Chat + penilaian AHP/SAW V2)
    Route::prefix('pengaduan')->group(function () {
        Route::get('/', [PengaduanController::class, 'index']);
        Route::post('/store', [PengaduanController::class, 'store']);
        Route::get('/{id}', [PengaduanController::class, 'show']);
        Route::post('/{id}/balas', [PengaduanController::class, 'balas']);
        Route::put('/{id}/selesai', [PengaduanController::class, 'selesai']);
    });

    // Modul internal dinas: khusus staf (superadmin/admin), bukan IKM.
    Route::middleware('staff')->group(function () {

    // Modul TeleBulk Pro (rate limit token bucket V3)
    Route::prefix('telebulk')->group(function () {
        Route::get('/', [TelebulkController::class, 'index']);
        Route::post('/kontak/update', [TelebulkController::class, 'updateKontak'])->name('telebulk.kontak.update');
        Route::post('/kontak/store', [TelebulkController::class, 'storeKontak'])->name('telebulk.kontak.store');
        Route::post('/kontak/delete', [TelebulkController::class, 'deleteKontak'])->name('telebulk.kontak.delete');
        Route::post('/start-mesin', [TelebulkController::class, 'startMesin'])->name('telebulk.start');
        Route::post('/stop-mesin', [TelebulkController::class, 'stopMesin'])->name('telebulk.stop');
        Route::post('/kirim', [TelebulkController::class, 'kirim']);
        Route::get('/arsip', [TelebulkController::class, 'arsip']);
        Route::post('/auth/phone', [TelebulkController::class, 'sendPhone']);
        Route::post('/auth/otp', [TelebulkController::class, 'verifyOtp']);
        Route::post('/auth/logout', [TelebulkController::class, 'logout']);
    });

    // Modul Aset Barang
    Route::prefix('aset')->group(function () {
        Route::get('/', [AsetController::class, 'index']);
        Route::get('/create', [AsetController::class, 'create']);
        Route::post('/store', [AsetController::class, 'store']);
        Route::get('/{id}/edit', [AsetController::class, 'edit']);
        Route::put('/{id}', [AsetController::class, 'update']);
        Route::delete('/{id}', [AsetController::class, 'destroy']);
    });

    // Modul E-Surat
    Route::prefix('e-surat')->group(function () {
        Route::get('/', [EsuratController::class, 'index']);
        Route::post('/generate', [EsuratController::class, 'generate']);
        Route::get('/e-surat', [TemplateSuratController::class, 'index'])->name('esurat.index');
    });

    // Manajemen Template Surat (edit template V1)
    // Catatan merge: route get-template/generate/update sebelumnya publik dan
    // nama template.destroy terdaftar dua kali; sekarang semua di dalam auth.
    Route::get('/e-surat/', [TemplateSuratController::class, 'index'])->name('template.index');
    Route::get('/e-surat/create', [TemplateSuratController::class, 'create'])->name('template.create');
    Route::post('/e-surat/store', [TemplateSuratController::class, 'store'])->name('template.store');
    Route::delete('/e-surat/{id}', [TemplateSuratController::class, 'destroy'])->name('template.destroy');
    Route::get('/e-surat/get-template/{id}', [TemplateSuratController::class, 'getTemplate']);
    Route::post('/generate', [TemplateSuratController::class, 'generate'])->name('esurat.generate');
    Route::put('/template-surat/{id}', [TemplateSuratController::class, 'update'])->name('template.update');

    }); // akhir grup staff (telebulk/aset/e-surat/template)

    // Rute Tabel Akun (Khusus Superadmin)
    Route::prefix('akun')->group(function () {
        Route::get('/', [AkunController::class, 'index']);
        Route::post('/store', [AkunController::class, 'store']);
        Route::put('/{id}', [AkunController::class, 'update']);
        Route::delete('/{id}', [AkunController::class, 'destroy']);
    });

    Route::middleware('staff')->group(function () {

    // Modul Arsip Dokumen + OCR (V1)
    Route::prefix('arsip-dokumen')->group(function () {
        Route::get('/', [ArsipDokumenController::class, 'index'])->name('arsip.index');
        Route::post('/preview-ocr', [ArsipDokumenController::class, 'previewOcr'])->name('arsip.preview_ocr');
        Route::post('/store', [ArsipDokumenController::class, 'store'])->name('arsip.store');
        Route::put('/{id}', [ArsipDokumenController::class, 'update'])->name('arsip.update');
        Route::delete('/{id}', [ArsipDokumenController::class, 'destroy'])->name('arsip.destroy');
        Route::get('/{id}/download', [ArsipDokumenController::class, 'download'])->name('arsip.download');
        Route::get('/{id}/preview', [ArsipDokumenController::class, 'preview'])->name('arsip.preview');
    });

    // Jadwal Acara
    Route::get('/jadwal-acara', [JadwalController::class, 'index'])->name('jadwal.index');
    Route::post('/jadwal-acara/simpan-link', [JadwalController::class, 'simpanLink'])->name('jadwal.simpan.link');
    Route::post('/jadwal-acara/upload-file', [JadwalController::class, 'uploadFile'])->name('jadwal.upload.file');

    }); // akhir grup staff (arsip/jadwal)
});
