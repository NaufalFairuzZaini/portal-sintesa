<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SuratTemplate;
use PhpOffice\PhpWord\TemplateProcessor;
use Illuminate\Support\Facades\Storage;
use Exception;

class TemplateSuratController extends Controller
{
    /**
     * Halaman Utama: Menampilkan daftar template dan form pengisian data
     */
    public function index()
    {
        $templates = SuratTemplate::latest()->get();
        return view('esurat.index', compact('templates'));
    }

    /**
     * Halaman Tambah Template: Menampilkan panduan dan form upload
     */
    public function create()
    {
        return view('esurat.create');
    }

    /**
     * Proses Menyimpan Template & Scan Otomatis Variabel ${...}
     */
    public function store(Request $request)
    {
        // 1. Validasi Inputan
        $request->validate([
            'nama_template' => 'required|string|max:255',
            'file_word' => 'required|mimes:docx|max:5120',
        ], [
            'file_word.mimes' => 'Format file harus berupa .docx (Microsoft Word).',
            'file_word.max' => 'Ukuran file tidak boleh lebih dari 5MB.',
        ]);

        try {
            // 2. Simpan file Word ke folder storage
            $path = $request->file('file_word')->store('templates');

            // 3. Inisialisasi PhpWord untuk membaca file
            $templateProcessor = new TemplateProcessor(storage_path('app/' . $path));
            
            // Mengambil semua variabel berformat ${...}
            $variables = $templateProcessor->getVariables(); 

            // 4. Simpan ke database
            SuratTemplate::create([
                'nama_template' => $request->nama_template,
                'file_path' => $path,
                'variabel' => json_encode($variables),
                
                // INI OBATNYA: Mengisi kolom content lama dengan teks kosong 
                // agar database tidak error 'doesn't have a default value'
                'content' => '' 
            ]);

            return redirect()->route('esurat.index')->with('success', 'Template surat berhasil diupload dan discan otomatis!');

        } catch (Exception $e) {
            // Jika error, hapus file yang terlanjur terupload
            if (isset($path) && Storage::exists($path)) {
                Storage::delete($path);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal membaca variabel dokumen: ' . $e->getMessage());
        }
    }

    /**
     * API Endpoint (AJAX): Mengambil data satu template
     */
    public function getTemplate($id)
    {
        try {
            $template = SuratTemplate::findOrFail($id);
            // Ubah JSON string kembali menjadi array
            $template->variabel = json_decode($template->variabel); 

            return response()->json($template);
        } catch (Exception $e) {
            return response()->json(['error' => 'Template tidak ditemukan.'], 404);
        }
    }

    /**
     * Proses Utama: Generate file Word (.docx)
     */
    public function generate(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:surat_templates,id'
        ]);

        try {
            $templateData = SuratTemplate::findOrFail($request->template_id);
            $originPath = storage_path('app/' . $templateData->file_path);

            if (!file_exists($originPath)) {
                return redirect()->back()->with('error', 'File template asli tidak ditemukan di server.');
            }

            // Buka file dokumen Word asli memakai PhpWord
            $templateProcessor = new TemplateProcessor($originPath);
            $variables = json_decode($templateData->variabel);

            // Timpa setiap kode ${...} dengan isian form
            if (is_array($variables)) {
                foreach ($variables as $var) {
                    $inputValue = $request->input('var_' . $var, ''); 
                    $templateProcessor->setValue($var, $inputValue);
                }
            }

            // Buat nama file baru dan simpan sementara
            $cleanName = str_replace([' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $templateData->nama_template);
            $fileName = 'Surat_' . $cleanName . '_' . time() . '.docx';
            $tempPath = storage_path('app/' . $fileName);
            $templateProcessor->saveAs($tempPath);

            // Download file dan otomatis hapus dari server
            return response()->download($tempPath, $fileName)->deleteFileAfterSend(true);

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Gagal membuat dokumen surat: ' . $e->getMessage());
        }
    }

    /**
     * Proses Update Template (Ganti Nama / Ganti File Word)
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_template' => 'required|string|max:255',
            'file_word' => 'nullable|mimes:docx|max:5120',
        ], [
            'file_word.mimes' => 'Format file harus berupa .docx (Microsoft Word).',
            'file_word.max' => 'Ukuran file tidak boleh lebih dari 5MB.',
        ]);

        try {
            // Ambil data template lama
            $template = SuratTemplate::findOrFail($id);
            $template->nama_template = $request->nama_template;

            // Jika user mengupload file Word yang baru, kita proses filenya
            if ($request->hasFile('file_word')) {
                
                // 1. Hapus file Word yang lama dari server (jika ada)
                if (!empty($template->file_path) && Storage::exists($template->file_path)) {
                    Storage::delete($template->file_path);
                }

                // 2. Simpan file Word yang baru
                $path = $request->file('file_word')->store('templates');
                $template->file_path = $path;

                // 3. Scan ulang variabel ${...} dari dokumen yang baru
                $templateProcessor = new TemplateProcessor(storage_path('app/' . $path));
                $variables = $templateProcessor->getVariables(); 
                $template->variabel = json_encode($variables);
            }

            // Simpan perubahan nama dan/atau file ke database
            $template->save();
            
            return redirect()->back()->with('success', 'Data template surat berhasil diperbarui!');

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui template: ' . $e->getMessage());
        }
    }

    /**
     * Proses Menghapus Template (Database & File Fisik)
     */
    public function destroy($id)
    {
        // 1. Proteksi Backend: Cek apakah yang login adalah superadmin
        if (auth()->user()->role !== 'superadmin') {
            return redirect()->back()->with('error', 'Akses Ditolak! Hanya Superadmin yang berhak menghapus template surat.');
        }

        // 2. Jika superadmin, jalankan proses hapus
        try {
            $template = SuratTemplate::findOrFail($id);
            
            // Hapus file fisik template (Word/PDF) dari storage jika ada
            if (!empty($template->file_path) && Storage::disk('public')->exists($template->file_path)) {
                Storage::disk('public')->delete($template->file_path);
            } elseif (!empty($template->file_path) && Storage::exists($template->file_path)) {
                Storage::delete($template->file_path); // Fallback antisipasi beda disk
            }
            
            $template->delete();
            return redirect()->back()->with('success', 'Template surat berhasil dihapus permanen!');
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus template: ' . $e->getMessage());
        }
    }
}