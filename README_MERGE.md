# Portal SINTESA (telebulk) — Panduan Terima-Beres

Proyek ini gabungan tiga versi telebulk dalam satu codebase:

| Asal | Fitur yang dibawa |
|------|-------------------|
| Versi 1 | OCR arsip dokumen (upload/kamera, preview OCR, indeks teks, pencarian full-text MySQL + fallback LIKE, deteksi duplikat, preview/download), PWA (manifest, service worker, ikon, menu Install Aplikasi), edit template surat |
| Versi 2 | AHP/SAW (kriteria, sub-kriteria, matriks perbandingan, bobot + uji konsistensi CR, skor SAW & urutan prioritas pengaduan, penilaian kriteria oleh IKM), registrasi IKM, RBAC superadmin/admin bidang/IKM |
| Versi 3 | Rate limiting broadcast Telegram 3 mode (`token_bucket`, `fixed_delay`, `no_limit`), metrik per pesan di `riwayats` tampil di arsip log |

Fitur bersama: login/register IKM, dashboard, kelola akun, pengaduan + chat,
aset barang, e-surat/template surat, jadwal acara (Google Sheet / upload
CSV-XLSX), kontak & broadcast Telegram.

Paket ini **tidak** berisi `vendor/`, `.env`, file sesi Telegram
(`*.session`), log, cache, atau data unggahan. Itu normal — `vendor` dibuat
`composer install`, `.env` kamu buat dari `.env.example` (langkah di bawah).

---

## Syarat (pasang dulu, sekali saja)

1. **XAMPP terbaru dengan PHP 8.2–8.5** (paket terkunci di `composer.lock`
   butuh PHP ≥ 8.2; PHP 8.1 akan gagal `composer install`).
   Yang dipakai dari XAMPP hanya **PHP + MariaDB**; Apache tidak diperlukan
   karena server dijalankan `php artisan serve`.
   Ekstensi PHP yang wajib aktif: `ctype, dom, fileinfo, filter, gd, hash,
   iconv, json, libxml, mbstring, openssl, pcre, session, simplexml,
   tokenizer, xml, xmlreader, xmlwriter, zip, zlib, pdo_mysql`.
   Di XAMPP yang paling sering belum aktif adalah **`zip`** (memblokir
   `composer install`). Cek dengan `php -m`; aktifkan di `C:\xampp\php\php.ini`
   dengan menghapus `;` di depan `extension=zip` (dan `extension=gd` bila perlu),
   lalu restart.
2. **Composer** — https://getcomposer.org/download/ (installer Windows).
3. **Python 3.11 atau 3.12, 64-bit** — https://www.python.org/downloads/
   Centang **"Add python.exe to PATH"** saat install.
4. **Tesseract OCR + bahasa Indonesia** (hanya untuk OCR gambar/scan; PDF
   digital tetap jalan tanpa ini):
   https://github.com/UB-Mannheim/tesseract/wiki — saat install pilih
   bahasa **Indonesian**. Cek: `tesseract --list-langs` harus memuat `ind`.

## Instalasi (ikuti urut, jangan dilompati)

1. Ekstrak zip ke `C:\xampp\htdocs\` — hasilnya folder
   `C:\xampp\htdocs\telebulk` (jangan sampai jadi `htdocs\telebulk\telebulk`).
2. Nyalakan **MySQL** di XAMPP Control Panel. Database-nya bisa dibuat
   dengan **salah satu** dari dua jalur (jangan keduanya):
   - **Jalur A — migrate + seed** (langkah 6): buat database kosong bernama
     **`telebulk`** dulu. Lewat phpMyAdmin (http://localhost/phpmyadmin):
     tab *Databases* → nama `telebulk`, collation `utf8mb4_unicode_ci` →
     *Create*. Atau lewat terminal:
     `C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE telebulk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`
   - **Jalur B — import SQL** (tanpa migrate/seed): di phpMyAdmin buka tab
     *Import*, pilih file `database\telebulk-merged.sql` dari paket ini,
     lalu *Go*. Database `telebulk` dibuat otomatis oleh file itu,
     lengkap dengan 17 tabel, catatan 21 migration, akun awal, dan data
     contoh AHP/SAW, IKM, aset, serta pengaduan. Import hanya ke
     database baru/kosong — import ulang menimpa tabel yang ada.
3. Buka **Command Prompt** (cmd), masuk folder proyek:
   ```
   cd /d C:\xampp\htdocs\telebulk
   ```
   Semua perintah berikutnya dijalankan dari folder ini.
4. Install dependensi PHP:
   ```
   composer install
   ```
   Bila `composer`/`php` tidak dikenali, tambahkan `C:\xampp\php` ke PATH
   Windows, atau panggil langsung `C:\xampp\php\php.exe`.
5. Buat file konfigurasi:
   ```
   copy .env.example .env
   ```
   Buka `.env` dengan Notepad, periksa/isi:
   - `DB_DATABASE=telebulk`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong
     untuk XAMPP bawaan; isi bila root MySQL kamu berpassword).
   - `TELEGRAM_API_ID` dan `TELEGRAM_API_HASH` dari https://my.telegram.org
     — **hanya wajib untuk fitur Telebulk**. Boleh dikosongkan dulu; aplikasi
     utama tetap jalan dan layanan Telegram dilewati dengan peringatan.
     **Jangan** memakai kredensial lama yang pernah tertulis di source versi
     lama — buat/ganti (rotasi) karena sudah tersebar di tiga paket zip lama.
   - `SEED_USER_PASSWORD` / `SEED_IKM_PASSWORD` sudah terisi password contoh
     (lihat tabel akun di bawah). Ganti setelah login pertama.
6. Generate key dan tautan storage; buat tabel + akun awal **sesuai jalur
   yang dipilih di langkah 2**:
   ```
   php artisan key:generate
   php artisan storage:link
   ```
   Jalur A (migrate + seed) tambahkan:
   ```
   php artisan migrate
   php artisan db:seed
   ```
   Jalur B (import SQL) **lewati** `migrate` dan `db:seed` — tabel, akun
   awal, dan data contoh sudah ada dari hasil import. Menjalankan keduanya
   dobel tidak perlu; `php artisan migrate` setelah import memang akan
   menjawab "Nothing to migrate" karena 21 migration sudah tercatat.
7. Install dependensi Python:
   ```
   pip install -r requirements.txt
   ```
   (Boleh juga pakai venv: `python -m venv .venv`, lalu
   `.venv\Scripts\activate` dan `pip install -r requirements.txt`.
   `start_sintesa.bat` dan Laravel otomatis memakai `.venv` bila ada.)
8. Jalankan semuanya:
   ```
   start_sintesa.bat
   ```
   Ini menyalakan Laravel (8000), OCR (8002), dan Telebulk (8001, hanya bila
   kredensial Telegram terisi) di jendela terpisah yang **tetap terbuka**
   agar error terlihat. Buka **http://127.0.0.1:8000** lalu login.
   Cek OCR: buka http://127.0.0.1:8002/ — harus `tesseract: ok` dan
   `bahasa_ind: true`.
   Manual (3 terminal terpisah) juga bisa:
   ```
   php artisan serve --host=127.0.0.1 --port=8000
   python -m uvicorn ocr_service:app --host 127.0.0.1 --port 8002
   python -m uvicorn api_python:app --host 127.0.0.1 --port 8001
   ```
9. Hubungkan akun Telegram lewat menu **Telebulk** (alur OTP membuat file
   sesi baru di mesin ini). Jika akun Telegram memakai verifikasi dua langkah (2FA), isi kolom password 2FA di bawah OTP; jangan nonaktifkan 2FA.

### Akun login awal (hasil `db:seed` atau import SQL)

Password semuanya **`sintesa12345`** (dari `SEED_USER_PASSWORD` di `.env`):

| Email | Role |
|-------|------|
| `sekretariat@smg.go.id` | superadmin |
| `ilmate@smg.go.id` | admin bidang Ilmate |
| `ai@smg.go.id` | admin bidang AI |
| `iahh@smg.go.id` | admin bidang IAHH |
| `ikt@smg.go.id` | admin bidang IKT |
| `ikm.budi@gmail.com` | IKM contoh |

**Wajib ganti password setelah login pertama** (menu Akun untuk superadmin),
lalu kosongkan `SEED_USER_PASSWORD`/`SEED_IKM_PASSWORD` di `.env`.
Catatan: menjalankan `db:seed` ulang **tidak** mengubah password akun yang
sudah ada.

### Data contoh (opsional)

```
php artisan db:seed --class=AhpSawDummySeeder
php artisan db:seed --class=IkmSeeder
php artisan db:seed --class=AsetSeeder
php artisan db:seed --class=PengaduanSeeder
```

Bila memakai Jalur B (import SQL), data contoh di atas **sudah termasuk**
di dalam file SQL, jadi tidak perlu dijalankan lagi.

Seeder aman dijalankan ulang (tidak menggandakan baris), tetapi password/role
akun lama tidak diperbarui, dan sebagian data dummy ditimpa nilai contoh.
Jangan jalankan di produksi tanpa perlu.

### Database lama dari salah satu versi?

Migrasi dirancang hanya menjalankan migration yang belum tercatat, **dengan
syarat tabel `migrations` di database lama utuh**. Backup dulu, pertahankan
`APP_KEY` lama, dan bila database hasil impor dump tanpa catatan migration
yang lengkap, `php artisan migrate` bisa gagal "table already exists" —
dalam kasus itu pakai database kosong baru (langkah 2) adalah jalan teraman.

## Troubleshooting

| Gejala | Penyebab & obat |
|--------|-----------------|
| `composer install` gagal "requires php >=8.2" | PHP XAMPP terlalu lama. Upgrade XAMPP ke PHP 8.2+. |
| `composer install` gagal ekstensi `zip`/`gd` | Aktifkan `extension=zip` (dan `gd`) di `C:\xampp\php\php.ini`, restart. |
| Error 1049 *Unknown database* | Database `telebulk` belum dibuat (langkah 2) atau `DB_DATABASE` di `.env` beda nama. |
| Error 1045 *Access denied* | `DB_USERNAME`/`DB_PASSWORD` di `.env` tidak cocok dengan MySQL. |
| Error 2002 *Connection refused* | MySQL di XAMPP belum dinyalakan. |
| Halaman error "No application encryption key" | `php artisan key:generate` belum dijalankan. |
| Gambar/upload tidak tampil | `php artisan storage:link` belum dijalankan. |
| `php`/`python` tidak dikenali | PATH belum berisi `C:\xampp\php` / Python. `start_sintesa.bat` sudah fallback ke `C:\xampp\php\php.exe` dan `py`, tetapi terminal manual butuh PATH. |
| Jendela Telebulk (8001) error kredensial | `TELEGRAM_API_ID/HASH` di `.env` kosong/salah. Fitur lain tetap jalan. |
| OCR teks kosong / http://127.0.0.1:8002/ status `degraded` | Tesseract belum terpasang atau bahasa `ind` belum ada. Pasang ulang Tesseract dengan bahasa Indonesian, atau set `TESSERACT_CMD` di `.env`. Cek `storage/logs/ocr_service.log`. |
| Port 8000/8001/8002 sudah dipakai | Layanan lama masih jalan. Tutup jendelanya, atau hentikan prosesnya, lalu jalankan ulang `start_sintesa.bat`. |
| Login akun awal gagal | Jalur A: pastikan `php artisan db:seed` sudah jalan **setelah** `migrate`, dan password di `.env` saat seeding adalah `sintesa12345`. Jalur B: pastikan import `telebulk-merged.sql` selesai tanpa error. Seed ulang tidak mengganti password lama. |

Keamanan: layanan Python hanya bind `127.0.0.1` dan tidak punya autentikasi
sendiri — jangan pernah mengekspos port 8001/8002 ke jaringan. Jangan commit
`.env`, `*.session`, atau dump SQL lain (sudah diabaikan `.gitignore`;
`database/telebulk-merged.sql` adalah satu-satunya pengecualian karena
isinya hanya skema + data contoh).
`OCR_AUTOSTART=false` adalah bawaan paket ini karena OCR dinyalakan
`start_sintesa.bat`; set `true` hanya bila kamu menjalankan Laravel tanpa
`.bat` dan ingin OCR menyala otomatis di Windows.

## Pengujian (QA/QC verifikasi independen)

Dites ulang dari zip final di direktori bersih (bukan folder sumber):

- `composer install` dari lock: sukses (PHP 8.3; lock mensyaratkan PHP 8.2–8.5).
- Instalasi segar SQLite **dan MariaDB 10.11 sungguhan**: `key:generate`,
  `migrate`/`migrate:fresh` 21/21 migration sukses, `db:seed`,
  `storage:link`; index FULLTEXT OCR terbentuk di MariaDB.
- File `database/telebulk-merged.sql` diimpor ke MariaDB kosong yang baru
  (database dihapus total dulu): 17 tabel terbentuk, 21 migration
  tercatat (`php artisan migrate` menjawab "Nothing to migrate"), login
  akun awal + halaman dashboard/AHP/pengaduan/telebulk terbuka.
- PHPUnit: **20 tes, 172 assertion, semua lulus** — auth/RBAC (termasuk IKM
  ditolak dari modul staf), akun, AHP/SAW (bobot & skor terverifikasi manual),
  pengaduan + chat + penilaian, arsip OCR (mock), aset, e-surat/template,
  jadwal CSV, telebulk token bucket + kontak (mock), PWA, dan kasus negatif
  (validasi kosong, role salah, nilai di luar skala, file jadwal kosong).
- Smoke test HTTP dengan akun hasil seed: login, dashboard, akun, AHP,
  pengaduan, arsip, aset, e-surat, jadwal, telebulk, manifest/sw — semua 200
  untuk staf; IKM hanya pengaduan.
- Python: `py_compile` 3 script lolos; `pip install -r requirements.txt`
  bersih di venv; OCR sungguhan (Tesseract 5.3.4 + `ind`) membaca teks gambar
  dengan confidence 95,8; tanpa Tesseract layanan melaporkan `degraded` dan
  `/extract` gambar menjawab 503 berpesan jelas (PDF digital tetap jalan);
  tanpa kredensial Telegram, `api_python.py`/`login.py` berhenti dengan pesan
  manusiawi, bukan traceback.

Batas pengujian: pengiriman Telegram sungguhan tidak diuji (butuh
kredensial/sesi pengguna); kontraknya diuji dengan mock. Windows/XAMPP
sungguhan tidak tersedia di mesin verifikasi — perilaku `.bat`/PATH/ekstensi
php.ini diverifikasi statis, jadi cek `php -v`, `php -m`, `where php`,
`where python` di mesin target bila ada yang macet. `composer audit`
menunjukkan advisory pada paket Laravel 10 yang sudah EOL; `composer install`
dari lock tetap jalan, tetapi untuk pemakaian jangka panjang rencanakan
upgrade Laravel dan jangan ekspos aplikasi ini ke internet publik apa adanya.


## Deploy split gratis: InfinityFree + Render

Arsitektur yang sudah terbukti untuk aplikasi ini: Laravel+MySQL di
InfinityFree, mesin Python (Telebulk + OCR) sebagai satu service Render.
URL layanan diatur lewat `.env` (`TELEBULK_SERVICE_URL`,
`OCR_SERVICE_URL`, `SERVICE_TOKEN` yang sama di kedua sisi); bawaan
lokal tetap `http://127.0.0.1:8001` dan `http://127.0.0.1:8002`.
OTP Telegram di mode eksternal berjalan lewat HTTP ke Render karena
`exec` dimatikan di shared hosting. Panduan lengkap, paket upload
InfinityFree, dan paket Render ada di folder `deploy/`
(`README_DEPLOY.md`).
