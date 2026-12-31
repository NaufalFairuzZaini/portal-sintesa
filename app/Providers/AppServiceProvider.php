<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Support\PythonExecutable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isServeCommand = app()->runningInConsole() && in_array('serve', $_SERVER['argv'] ?? [], true);

        if (!app()->runningInConsole() || $isServeCommand) {
            $this->bootOcrBackgroundService();
        }
    }

    /**
     * Menyalakan layanan OCR Python (port 8002) secara otomatis di latar belakang pada Windows.
     */
    private function bootOcrBackgroundService(): void
    {
        // Bisa dimatikan lewat .env: OCR_AUTOSTART=false (mis. bila OCR
        // dijalankan supervisor/start_sintesa.bat secara terpisah).
        if (!filter_var(config('services.ocr.autostart', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            return;
        }

        $check = @fsockopen('127.0.0.1', 8002, $errno, $errstr, 1);
        if (is_resource($check)) {
            fclose($check);
            return;
        }

        $folderProject = base_path();
        $logFile = storage_path('logs/ocr_service.log');
        $runnerBat = storage_path('app/run_ocr_bg.bat');

        $python = PythonExecutable::command();
        $batContent = "@echo off\r\n"
            . "cd /d \"{$folderProject}\"\r\n"
            . "{$python} -m uvicorn ocr_service:app --host 127.0.0.1 --port 8002 > \"{$logFile}\" 2>&1\r\n"
            . "if errorlevel 1 py -m uvicorn ocr_service:app --host 127.0.0.1 --port 8002 >> \"{$logFile}\" 2>&1\r\n";

        file_put_contents($runnerBat, $batContent);
        pclose(popen('start "" /B "' . $runnerBat . '"', 'r'));
    }
}