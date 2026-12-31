<?php

namespace App\Support;

/**
 * Menentukan executable Python untuk layanan Telegram/OCR.
 * Urutan: .venv proyek (Windows lalu POSIX), lalu "python" di PATH.
 * Ini menyamakan perilaku start_sintesa.bat dan pemanggil PHP agar
 * instalasi ke venv tidak gagal senyap.
 */
class PythonExecutable
{
    public static function command(): string
    {
        $candidates = [
            base_path('.venv/Scripts/python.exe'),
            base_path('.venv/bin/python'),
        ];
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return '"' . $candidate . '"';
            }
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            // Ubuntu/Debian: "python" sering tidak ada, yang ada python3.
            foreach (['/usr/bin/python3', '/usr/local/bin/python3'] as $candidate) {
                if (is_executable($candidate)) {
                    return '"' . $candidate . '"';
                }
            }

            return 'python3';
        }

        return 'python';
    }
}
