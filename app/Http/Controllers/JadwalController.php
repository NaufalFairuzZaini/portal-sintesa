<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\Jadwal;
use Illuminate\Support\Facades\DB;
// Wajib tambahkan ini untuk membaca Excel/CSV
use PhpOffice\PhpSpreadsheet\IOFactory; 

class JadwalController extends Controller
{
    public function index()
    {
        $source = Cache::get('jadwal_source', 'none');
        $embedLink = Cache::get('google_sheet_link', '');
        $events = Jadwal::all();

        return view('jadwal', compact('source', 'embedLink', 'events'));
    }

    // OPSI A: SIMPAN LINK GOOGLE SHEET (LIVE EMBED)
    public function simpanLink(Request $request)
    {
        $request->validate(['link' => 'required|url|max:2048']);
        $host = parse_url($request->link, PHP_URL_HOST);
        if (!in_array($host, ['docs.google.com', 'drive.google.com'], true)) {
            return back()->withErrors(['link' => 'Link harus berasal dari Google Sheets (docs.google.com).']);
        }
        
        preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $request->link, $matches);
        $spreadsheetId = $matches[1] ?? null;

        if ($spreadsheetId) {
            $embedLink = "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/htmlembed?widget=true&headers=false";
            
            Cache::forever('google_sheet_link', $embedLink);
            Cache::forever('jadwal_source', 'google'); 
            
            return back()->with('success', 'Link Google Spreadsheet berhasil ditautkan!');
        }

        return back()->withErrors(['link' => 'Format URL Google Spreadsheet tidak valid.']);
    }

    // OPSI B: UPLOAD FILE CSV / XLSX LOKAL
    public function uploadFile(Request $request)
    {
        // 1. Validasi pastikan file adalah csv atau excel
        $request->validate([
            'file_jadwal' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120' 
        ]);

        try {
            $file = $request->file('file_jadwal');
            
            // 2. IOFactory akan otomatis mengenali apakah ini .csv atau .xlsx
            $spreadsheet = IOFactory::load($file->getRealPath());
            
            // 3. Ubah isi sheet yang aktif menjadi array (A = Kolom 1, B = Kolom 2, dst)
            // Parameter true memastikan format tanggal/angka di Excel terbaca sesuai teksnya
            $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
            
            // Kumpulkan baris data dulu; tabel lama hanya diganti bila
            // file benar-benar berisi data (file kosong tidak menghapus jadwal).
            $rows = [];
            $rowIdx = 0;
            
            // 4. Looping data array
            foreach ($sheetData as $row) {
                $rowIdx++;
                
                // Lewati baris 1 (Header judul)
                if ($rowIdx === 1) {
                    continue;
                }

                // Lewati jika seluruh kolom di baris ini kosong
                if (empty(array_filter($row))) {
                    continue;
                }

                // 5. Kumpulkan data sesuai abjad kolom Excel (A sampai G)
                $rows[] = [
                    'tgl_kegiatan'         => $row['A'] ?? '-',
                    'jam'                  => $row['B'] ?? '-',
                    'tgl_booking'          => $row['C'] ?? '-',
                    'tempat_kegiatan'      => $row['D'] ?? '-',
                    'nama_kegiatan'        => $row['E'] ?? '-',
                    'bidang_penyelenggara' => $row['F'] ?? '-',
                    'keterangan'           => $row['G'] ?? '-',
                ];
            }

            if (count($rows) === 0) {
                return back()->withErrors(['file_jadwal' => 'File tidak berisi baris data jadwal; data lama tidak diubah.']);
            }

            DB::transaction(function () use ($rows) {
                Jadwal::query()->delete();
                foreach ($rows as $data) {
                    Jadwal::create($data);
                }
            });

            Cache::forever('jadwal_source', 'file'); // Ubah mode jadi File Lokal

            return back()->with('success', 'File Jadwal (Excel/CSV) berhasil diupload dan diterjemahkan ke website!');
            
        } catch (\Exception $e) {
            return back()->withErrors(['file_jadwal' => 'Gagal membaca file: ' . $e->getMessage()]);
        }
    }
}