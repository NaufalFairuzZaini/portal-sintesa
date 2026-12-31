@echo off
rem Portal SINTESA - penyala layanan lokal (hasil merge + QA)
rem Path relatif terhadap folder file ini, jadi aman dipindah folder.
setlocal
cd /d "%~dp0"

rem --- Preflight: gagal dengan pesan jelas, bukan jendela hilang senyap ---
if not exist .env (
  echo [ERROR] File .env belum ada. Salin dulu:  copy .env.example .env
  echo         lalu isi DB_DATABASE dan kredensial Telegram, lihat README_MERGE.md
  pause
  exit /b 1
)
if not exist vendor\autoload.php (
  echo [ERROR] Folder vendor belum ada. Jalankan dulu:  composer install
  pause
  exit /b 1
)

rem PHP: PATH dulu, fallback lokasi XAMPP
set PHP_CMD=php
where php >nul 2>nul
if errorlevel 1 (
  if exist C:\xampp\php\php.exe (set PHP_CMD=C:\xampp\php\php.exe) else (
    echo [ERROR] php tidak ditemukan di PATH dan C:\xampp\php\php.exe tidak ada.
    echo         Pasang XAMPP atau tambahkan folder php XAMPP ke PATH.
    pause
    exit /b 1
  )
)

rem Python: venv proyek dulu, lalu py launcher, lalu python di PATH
set PY_CMD=
if exist .venv\Scripts\python.exe set PY_CMD=.venv\Scripts\python.exe
if not defined PY_CMD ( where py >nul 2>nul && set PY_CMD=py )
if not defined PY_CMD ( where python >nul 2>nul && set PY_CMD=python )
if not defined PY_CMD (
  echo [ERROR] Python tidak ditemukan. Pasang Python 3.11/3.12 64-bit dari python.org
  echo         ^(centang "Add python.exe to PATH"^), lalu:  pip install -r requirements.txt
  pause
  exit /b 1
)

rem Kredensial Telegram kosong = layanan 8001 dilewati, aplikasi utama tetap jalan
set TG_OK=1
findstr /R /C:"^TELEGRAM_API_ID=[0-9]" .env >nul 2>nul || set TG_OK=0
findstr /R /C:"^TELEGRAM_API_HASH=." .env >nul 2>nul || set TG_OK=0

rem Jendela layanan dibiarkan terbuka (cmd /k) agar error terlihat, bukan /MIN senyap
start "SINTESA OCR Service (8002)" cmd /k "%PY_CMD% -m uvicorn ocr_service:app --host 127.0.0.1 --port 8002"
if %TG_OK%==1 (
  start "SINTESA Telebulk Service (8001)" cmd /k "%PY_CMD% -m uvicorn api_python:app --host 127.0.0.1 --port 8001"
) else (
  echo [PERINGATAN] TELEGRAM_API_ID/TELEGRAM_API_HASH di .env masih kosong,
  echo              layanan Telegram ^(8001^) TIDAK dinyalakan. Fitur lain tetap jalan.
)
start "SINTESA Laravel Server (8000)" cmd /k "%PHP_CMD% artisan serve --host=127.0.0.1 --port=8000"

echo.
echo Layanan dinyalakan di jendela terpisah. Buka http://127.0.0.1:8000
echo OCR: http://127.0.0.1:8002/  ^(cek status tesseract^)
echo Tutup jendela layanan untuk menghentikannya.
timeout /t 5 >nul
endlocal
