<?php

namespace App\Http\Controllers;

use App\Models\ArsipDokumen;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Support\PythonExecutable;
use App\Support\PythonServices;

class ArsipDokumenController extends Controller
{
    private function ocrEndpoint(): string
    {
        return PythonServices::ocrBase() . '/extract';
    }


    /** Rapikan teks OCR untuk ditampilkan (kapital & baris dipertahankan). */
    private function beautifyOcrText(?string $text): string
    {
        if (!$text) return '';
        $lines = [];
        foreach (preg_split("/\r?\n/", $text) as $raw) {
            $s = trim($raw);
            if ($s === '') continue;
            $s = preg_replace('/([a-z])([A-Z])/', '$1 $2', $s);
            $s = preg_replace('/([A-Za-z])(\d)/', '$1 $2', $s);
            $s = preg_replace('/(\d)([A-Za-z])/', '$1 $2', $s);
            $s = preg_replace('/\s*([,;])\s*/', '$1 ', $s);
            $s = preg_replace('/\s*:\s*/', ': ', $s);
            $s = preg_replace('/\.(?=[A-Za-z])/', '. ', $s);
            $s = preg_replace('/\s+/', ' ', trim($s));
            $s = preg_replace('/\s+([,.;:])/', '$1', $s);
            $lines[] = $s;
        }
        $out = implode("\n", $lines);
        return preg_replace_callback('/(^|[.!?]\s+)([a-z])/', fn ($m) => $m[1] . strtoupper($m[2]), $out);
    }

    /**
     * Mengecek status layanan OCR Python (port 8002) dan otomatis menyalakannya
     * di latar belakang melalui skrip batch Windows jika belum aktif.
     */
    private function ensureOcrServiceRunning(bool $waitUntilReady = true): bool
    {
        if (PythonServices::ocrIsExternal()) {
            // Render: tidak ada proses lokal untuk dinyalakan. Request
            // health ini sekaligus membangunkan service yang tidur;
            // timeout longgar untuk cold start (~1 menit).
            try {
                $response = PythonServices::http($waitUntilReady ? 90 : 10)
                    ->get(PythonServices::ocrBase() . '/');
                return $response->successful();
            } catch (\Exception $e) {
                return false;
            }
        }

        $connection = @fsockopen('127.0.0.1', 8002, $errno, $errstr, 1);
        if (is_resource($connection)) {
            fclose($connection);
            return true;
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $folderProject = base_path();
            $logFile = storage_path('logs/ocr_service.log');
            $python = PythonExecutable::command();
            $batContent = "@echo off\r\ncd /d \"{$folderProject}\"\r\n{$python} -m uvicorn ocr_service:app --host 127.0.0.1 --port 8002 > \"{$logFile}\" 2>&1\r\n";
            $runnerBat = storage_path('app/run_ocr_bg.bat');
            file_put_contents($runnerBat, $batContent);
            pclose(popen('start "" /B "' . $runnerBat . '"', 'r'));
        }

        if (!$waitUntilReady) {
            return false;
        }

        for ($i = 0; $i < 20; $i++) {
            usleep(500000);
            $check = @fsockopen('127.0.0.1', 8002, $errno, $errstr, 1);
            if (is_resource($check)) {
                fclose($check);
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa kemiripan isi teks OCR dengan dokumen arsip yang sudah ada
     * untuk mencegah pengunggahan arsip ganda (Duplicate Content Detection).
     */
    private function findDuplicateDocument(string $normalizedText, ?int $excludeId = null): ?array
    {
        $clean = trim(mb_strtolower($normalizedText));
        if (mb_strlen($clean) < 30) {
            return null;
        }

        $queryTokens = array_values(array_unique(array_filter(
            preg_split('/\s+/', $clean),
            fn($w) => mb_strlen($w) >= 3
        )));
        $queryTokens = array_slice($queryTokens, 0, 300);

        if (count($queryTokens) < 5) {
            return null;
        }

        $querySet = array_flip($queryTokens);
        $queryCount = count($querySet);

        $candidatesQuery = ArsipDokumen::with('user')
            ->whereNotNull('isi_teks_ocr')
            ->where('isi_teks_ocr', '!=', '');

        if ($excludeId !== null) {
            $candidatesQuery->where('id', '!=', $excludeId);
        }

        $bestMatch = null;
        $bestScore = 0.0;

        foreach ($candidatesQuery->get() as $doc) {
            $docClean = trim(mb_strtolower($doc->isi_teks_ocr));
            $docTokens = array_values(array_unique(array_filter(
                preg_split('/\s+/', $docClean),
                fn($w) => mb_strlen($w) >= 3
            )));
            $docTokens = array_slice($docTokens, 0, 300);

            if (count($docTokens) < 5) {
                continue;
            }

            $intersection = 0;
            foreach ($docTokens as $token) {
                if (isset($querySet[$token])) {
                    $intersection++;
                }
            }

            $union = $queryCount + count($docTokens) - $intersection;
            $jaccard = $union > 0 ? ($intersection / $union) : 0.0;

            if ($jaccard > $bestScore) {
                $bestScore = $jaccard;
                $bestMatch = $doc;
            }
        }

        if ($bestMatch && $bestScore >= 0.75) {
            return [
                'id'          => $bestMatch->id,
                'judul'       => $bestMatch->judul,
                'nomor_surat' => $bestMatch->nomor_surat ?? '-',
                'bidang'      => $bestMatch->user ? $bestMatch->user->name : 'Arsip Lama / Tanpa Bidang',
                'tanggal'     => Carbon::parse($bestMatch->created_at)->format('d M Y'),
                'similarity'  => round($bestScore * 100, 1),
            ];
        }

        return null;
    }

    /**
     * Tampilan Utama Riwayat & Form Arsip beserta Filter Kategori & Pencarian Full-Text OCR
     */
    public function index(Request $request)
    {
        $this->ensureOcrServiceRunning(false);

        $search = trim($request->input('search', ''));
        $kategoriFilter = trim($request->input('kategori', ''));
        $user = auth()->user();

        $query = ArsipDokumen::with('user');

        if ($kategoriFilter !== '') {
            $query->where('kategori', $kategoriFilter);
        }

        if ($search !== '') {
            if (mb_strlen($search) >= 3 && \Illuminate\Support\Facades\DB::getDriverName() === 'mysql') {
                $query->where(function ($q) use ($search) {
                    $q->whereRaw(
                        'MATCH(judul, nomor_surat, isi_teks_ocr) AGAINST(? IN NATURAL LANGUAGE MODE)',
                        [$search]
                    )
                    ->orWhere('judul', 'LIKE', "%{$search}%")
                    ->orWhere('nomor_surat', 'LIKE', "%{$search}%")
                    ->orWhere('kategori', 'LIKE', "%{$search}%")
                    ->orWhere('isi_teks_ocr', 'LIKE', "%{$search}%");
                })->orderByRaw(
                    'MATCH(judul, nomor_surat, isi_teks_ocr) AGAINST(? IN NATURAL LANGUAGE MODE) DESC',
                    [$search]
                );
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'LIKE', "%{$search}%")
                      ->orWhere('nomor_surat', 'LIKE', "%{$search}%")
                      ->orWhere('kategori', 'LIKE', "%{$search}%")
                      ->orWhere('isi_teks_ocr', 'LIKE', "%{$search}%");
                });
            }
        }

        // Pagination 15/halaman: riwayat ribuan berkas tidak dimuat sekaligus
        // dan pengguna tidak perlu scroll jauh untuk mencari/melihat preview.
        if ($user->role === 'superadmin') {
            // Pagination sendiri-sendiri per bidang: tiap accordion punya
            // halaman 1,2,3 sendiri (param page_<slug-bidang>), jadi pindah
            // halaman Sekretariat tidak menggeser/menutup bidang lain.
            $bidangList = (clone $query)->select('id', 'user_id')->get()
                ->groupBy(fn ($item) => $item->user ? $item->user->name : 'Arsip Lama / Tanpa Bidang');
            $bidangCounts = $bidangList->map->count();
            $arsipsGrouped = collect();
            foreach ($bidangList as $bidang => $items) {
                $userId = $items->first()->user_id;
                $pageName = 'page_' . \Illuminate\Support\Str::slug($bidang, '_');
                $arsipsGrouped[$bidang] = (clone $query)
                    ->when($userId, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->whereNull('user_id'))
                    ->latest()->paginate(15, ['*'], $pageName);
            }
            return view('arsip', compact('arsipsGrouped', 'bidangCounts', 'search', 'kategoriFilter'));
        } else {
            $arsips = $query->where('user_id', $user->id)->latest()->paginate(15);
            return view('arsip', compact('arsips', 'search', 'kategoriFilter'));
        }
    }

    /**
     * Endpoint AJAX untuk mengekstrak teks OCR, saran metadata, & cek duplikasi sebelum upload
     */
    public function previewOcr(Request $request)
    {
        session()->save();

        $request->validate([
            'files'   => 'required|array|min:1',
            'files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:25600',
        ]);

        if (!$this->ensureOcrServiceRunning(true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Layanan OCR belum aktif/terjangkau. Cek OCR_SERVICE_URL dan status layanan OCR (cold start Render bisa ~1 menit, coba lagi).'
            ], 200);
        }

        try {
            $http = PythonServices::http(PythonServices::ocrIsExternal() ? 120 : 25)->asMultipart();
            $http = $http->attach('max_pages', '3');

            foreach ($request->file('files') as $file) {
                $http = $http->attach(
                    'files',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName()
                );
            }

            $response = $http->post($this->ocrEndpoint());

            if ($response->failed()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Pratinjau OCR dilewati (dokumen akan diproses saat disimpan).'
                ], 200);
            }

            $payload = $response->json();
            $payload['duplikat'] = $this->findDuplicateDocument($payload['teks_terindeks'] ?? '');

            return response()->json($payload);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pratinjau OCR dilewati: ' . $e->getMessage()
            ], 200);
        }
    }

    /**
     * Menyimpan dokumen baru (Mendukung Mode Kamera AJAX & Upload File Manual + OCR)
     */
    public function store(Request $request)
    {
        $request->validate([
            'dokumen_pdf'        => 'required|file|mimes:pdf|max:25600',
            'judul'              => 'required|string|max:255',
            'nomor_surat'        => 'nullable|string|max:100',
            'kategori'           => 'required|string',
            'isi_teks_ocr'       => 'nullable|string',
            'waktu_proses_detik' => 'nullable|numeric',
            'konfigurasi_ocr'    => 'nullable|string',
        ]);

        try {
            $judul = $request->input('judul');
            $nomorSurat = $request->input('nomor_surat');
            $kategori = $request->input('kategori');

            $cleanJudul = preg_replace('/[^A-Za-z0-9_\-]/', '_', $judul);
            $fileName = $cleanJudul . '_' . time() . '.pdf';

            $file = $request->file('dokumen_pdf');
            $path = $file->storeAs('arsip_dokumen', $fileName, 'public');

            $teksTerindeks = $request->input('isi_teks_ocr');
            $waktuProses = $request->input('waktu_proses_detik');
            $konfigurasiOcr = $request->input('konfigurasi_ocr');

            if (empty($teksTerindeks) && $this->ensureOcrServiceRunning(true)) {
                try {
                    $ocrRes = PythonServices::http((int) config('services.ocr.timeout', 180))
                        ->asMultipart()
                        ->attach('max_pages', '0')
                        ->attach('files', file_get_contents($file->getRealPath()), $fileName)
                        ->post($this->ocrEndpoint());

                    if ($ocrRes->successful()) {
                        $data = $ocrRes->json();
                        $teksTerindeks = $data['teks_terindeks'] ?? '';
                        $waktuProses = $data['waktu_proses_detik'] ?? null;
                        $konfigurasiOcr = json_encode([
                            'pipeline'   => $data['pipeline'] ?? 'OpenCV + Tesseract LSTM',
                            'confidence' => $data['confidence_score'] ?? 0,
                            'pages'      => $data['total_halaman'] ?? 1,
                            'words'      => $data['jumlah_kata'] ?? 0,
                        ]);

                        if (empty($nomorSurat) && !empty($data['saran_metadata']['nomor_surat'])) {
                            $nomorSurat = $data['saran_metadata']['nomor_surat'];
                        }
                    }
                } catch (\Throwable $e) {
                    $teksTerindeks = '';
                }
            }

            if (empty($konfigurasiOcr)) {
                $konfigurasiOcr = json_encode([
                    'pipeline'   => 'OpenCV + Tesseract LSTM',
                    'confidence' => 0,
                    'pages'      => 1,
                    'words'      => $teksTerindeks ? count(preg_split('/\s+/', trim($teksTerindeks))) : 0,
                ]);
            }

            ArsipDokumen::create([
                'judul'              => $judul,
                'nomor_surat'        => $nomorSurat,
                'kategori'           => $kategori,
                'file_path'          => $path,
                'isi_teks_ocr'       => $this->beautifyOcrText($teksTerindeks),
                'konfigurasi_ocr'    => $konfigurasiOcr,
                'waktu_proses_detik' => $waktuProses,
                'user_id'            => auth()->id(),
            ]);

            $ocrBerhasil = !empty(trim((string) $teksTerindeks));
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'ocr_indexed' => $ocrBerhasil,
                    'message' => $ocrBerhasil
                        ? 'Dokumen berhasil diarsipkan dan diindeks OCR!'
                        : 'Dokumen tersimpan, tetapi teks OCR kosong (layanan OCR/Tesseract bermasalah). Cek storage/logs/ocr_service.log.'
                ]);
            }

            return redirect()->route('arsip.index')
                ->with($ocrBerhasil ? 'success' : 'error', $ocrBerhasil
                    ? 'File PDF berhasil diunggah dan diindeks teksnya dengan OCR!'
                    : 'File PDF tersimpan, tetapi teks OCR kosong (layanan OCR/Tesseract bermasalah). Cek storage/logs/ocr_service.log.');

        } catch (Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return redirect()->route('arsip.index')
                ->with('error', 'Gagal mengarsipkan file: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui Data Judul, Nomor Surat, Kategori, atau Mengganti File PDF Lama (Re-OCR)
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'judul'       => 'required|string|max:255',
            'nomor_surat' => 'nullable|string|max:100',
            'kategori'    => 'required|string',
            'dokumen_pdf' => 'nullable|file|mimes:pdf|max:25600',
        ]);

        try {
            $arsip = ArsipDokumen::findOrFail($id);
            $this->authorizeArsip($arsip);
            $arsip->judul = $request->input('judul');
            $arsip->nomor_surat = $request->input('nomor_surat');
            $arsip->kategori = $request->input('kategori');

            if ($request->hasFile('dokumen_pdf')) {
                if (!empty($arsip->file_path) && Storage::disk('public')->exists($arsip->file_path)) {
                    Storage::disk('public')->delete($arsip->file_path);
                }

                $cleanJudul = preg_replace('/[^A-Za-z0-9_\-]/', '_', $arsip->judul);
                $fileName = $cleanJudul . '_updated_' . time() . '.pdf';
                $file = $request->file('dokumen_pdf');

                $fileContents = file_get_contents($file->getRealPath());
                $arsip->file_path = $file->storeAs('arsip_dokumen', $fileName, 'public');

                if ($this->ensureOcrServiceRunning(true)) {
                    try {
                        $ocrRes = PythonServices::http((int) config('services.ocr.timeout', 180))
                            ->asMultipart()
                            ->attach('max_pages', '0')
                            ->attach('files', $fileContents, $fileName)
                            ->post($this->ocrEndpoint());

                        if ($ocrRes->successful()) {
                            $data = $ocrRes->json();
                            $arsip->isi_teks_ocr = $this->beautifyOcrText($data['teks_terindeks'] ?? '');
                            $arsip->waktu_proses_detik = $data['waktu_proses_detik'] ?? null;
                            $arsip->konfigurasi_ocr = json_encode([
                                'pipeline'   => $data['pipeline'] ?? 'OpenCV + Tesseract LSTM',
                                'confidence' => $data['confidence_score'] ?? 0,
                                'pages'      => $data['total_halaman'] ?? 1,
                                'words'      => $data['jumlah_kata'] ?? 0,
                            ]);
                        }
                    } catch (\Throwable $e) {
                        // Lewati jika layanan OCR gagal merespons
                    }
                }
            }

            $arsip->save();
            return redirect()->route('arsip.index')
                ->with('success', 'Data arsip dokumen berhasil diperbarui!');

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (Exception $e) {
            return redirect()->route('arsip.index')
                ->with('error', 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus Permanen Dokumen dari Sistem
     */
    public function destroy($id)
    {
        try {
            $arsip = ArsipDokumen::findOrFail($id);
            $this->authorizeArsip($arsip);

            if (!empty($arsip->file_path) && Storage::disk('public')->exists($arsip->file_path)) {
                Storage::disk('public')->delete($arsip->file_path);
            }

            $arsip->delete();
            return redirect()->route('arsip.index')
                ->with('success', 'Dokumen arsip berhasil dihapus permanen dari sistem!');

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (Exception $e) {
            return redirect()->route('arsip.index')
                ->with('error', 'Gagal menghapus dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan Pratinjau File PDF Langsung di Browser (Inline)
     */
    public function preview($id)
    {
        $arsip = ArsipDokumen::findOrFail($id);
        $this->authorizeArsip($arsip);
        $path = Storage::disk('public')->path($arsip->file_path);

        if (!file_exists($path) || filesize($path) === 0) {
            return back()->with('error', 'Berkas PDF tidak ditemukan atau kosong.');
        }

        return response()->file($path, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }

    /**
     * Mengunduh File PDF Dokumen Arsip
     */
    public function download($id)
    {
        $arsip = ArsipDokumen::findOrFail($id);
        $this->authorizeArsip($arsip);
        $path = Storage::disk('public')->path($arsip->file_path);

        if (file_exists($path)) {
            return response()->download($path);
        }

        return back()->with('error', 'File tidak ditemukan.');
    }

    // Otorisasi arsip: superadmin semua, pengguna lain hanya dokumennya
    // sendiri (konsisten dengan index). Hasil merge: sebelumnya
    // update/destroy/preview/download tanpa cek kepemilikan.
    private function authorizeArsip(ArsipDokumen $arsip): void
    {
        $user = auth()->user();
        if ($user->role !== 'superadmin' && (int) $arsip->user_id !== (int) $user->id) {
            abort(403, 'Akses Ditolak! Ini bukan dokumen arsip Anda.');
        }
    }
}
