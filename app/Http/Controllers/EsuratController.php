<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpWord\TemplateProcessor;
use App\Models\SuratTemplate; // Tambahkan ini

class EsuratController extends Controller
{
    // 1. Menampilkan halaman form E-Surat
    public function index()
{
    $templates = SuratTemplate::all(); // Ambil semua template
    return view('esurat.index', compact('templates')); // Kirim ke view
}

    // 2. Memproses data dan meng-generate file .docx
    public function generate(Request $request)
    {
        // Validasi input dasar
        $request->validate([
            'nomor_surat' => 'required|string|max:255',
            'tujuan_surat' => 'required|string|max:255',
            'hari' => 'required|string|max:255',
            'tanggal_surat' => 'nullable|string|max:255',
            'sifat_surat' => 'nullable|string|max:255',
            'hal' => 'nullable|string|max:255',
            'tanggal' => 'nullable|string|max:255',
            'waktu' => 'nullable|string|max:255',
            'tempat' => 'nullable|string|max:255',
            'acara' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        // Lokasi file template (pastikan file ada di storage/app/templates/)
        $templatePath = storage_path('app/public/templates/undangan_ikm.docx');
        if (!file_exists($templatePath)) {
            return back()->with('error', 'File template undangan_ikm.docx tidak ditemukan di storage/app/public/templates/.');
        }
        
        // Inisialisasi PhpWord TemplateProcessor
        $templateProcessor = new TemplateProcessor($templatePath);

        // Mengganti variabel ${...} di dalam Word dengan data dari form
        $templateProcessor->setValue('tanggal_surat', $request->tanggal_surat);
        $templateProcessor->setValue('nomor_surat', $request->nomor_surat);
        $templateProcessor->setValue('sifat_surat', $request->sifat_surat);
        $templateProcessor->setValue('hal', $request->hal);
        $templateProcessor->setValue('tujuan_surat', $request->tujuan_surat);
        $templateProcessor->setValue('hari', $request->hari);
        $templateProcessor->setValue('tanggal', $request->tanggal);
        $templateProcessor->setValue('waktu', $request->waktu);
        $templateProcessor->setValue('tempat', $request->tempat);
        $templateProcessor->setValue('acara', $request->acara);
        $templateProcessor->setValue('keterangan', $request->keterangan);

        // Tentukan nama file output (Misal: Surat_Undangan_20260514.docx)
        $fileName = 'Surat_Undangan_' . date('Ymd_His') . '.docx';
        
        // Simpan file sementara di folder public
        $tempPath = storage_path('app/public/' . $fileName);
        $templateProcessor->saveAs($tempPath);

        // Perintahkan browser untuk otomatis men-download file tersebut
        return response()->download($tempPath)->deleteFileAfterSend(true);
    }
}