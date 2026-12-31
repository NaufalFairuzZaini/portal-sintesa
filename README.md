# Portal SINTESA — Dinas Perindustrian Kota Semarang

Sistem Integrasi Tata Kelola Administrasi & Kearsipan Digital (SINTESA):
portal internal Disperin Kota Semarang untuk arsip dokumen digital dengan
OCR, e-surat, jadwal acara, aset barang, pengaduan IKM dengan penilaian
AHP/SAW, RBAC per bidang, PWA, dan broadcast Telegram (Telebulk) dengan
rate limiting token bucket.

Demo live: https://sintesa.rf.gd

## Struktur

- Root repo: aplikasi web Laravel 10 (PHP 8.2–8.5), Blade + Bootstrap 5.
- `layanan-python/`: microservice Python (FastAPI) untuk Telebulk
  (Telethon) dan OCR (Tesseract bahasa Indonesia / teks native PDF),
  dideploy terpisah di Render.

## Menjalankan lokal (ringkas)

1. `composer install`
2. Salin `.env.example` menjadi `.env`, isi konfigurasi database dan
   `SERVICE_TOKEN`, lalu `php artisan key:generate`.
3. `php artisan migrate --seed`
4. `php artisan serve`
5. Layanan Python: `pip install -r layanan-python/requirements.txt`,
   isi variabel lingkungan Telegram dan `SERVICE_TOKEN` yang sama,
   lalu jalankan `uvicorn main:app` dari folder `layanan-python/`.

Panduan instalasi lengkap (XAMPP Windows) dan troubleshooting ada di
[README_MERGE.md](README_MERGE.md).

## Catatan keamanan

Repo ini tidak memuat `.env`, kredensial, sesi Telegram, atau data
unggahan. Semua rahasia diisi lewat variabel lingkungan saat deploy.
