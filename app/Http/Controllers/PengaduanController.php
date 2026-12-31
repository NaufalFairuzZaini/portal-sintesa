<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pengaduan;
use App\Models\PengaduanChat;
use App\Models\PengaduanNilai;
use App\Models\Kriteria;
use App\Services\AhpSawService;
use Illuminate\Support\Facades\Auth;

class PengaduanController extends Controller
{
    // 1. Tampilkan Daftar Tiket Pengaduan (Mendukung Sort by Skor SAW atau Tanggal)
    public function index(Request $request)
    {
        $user = Auth::user();
        $sort = $request->query('sort', 'saw'); // Default urutan: 'saw'
        
        // Ambil kriteria beserta sub-kriterianya untuk form dropdown IKM & header rincian
        $kriterias = Kriteria::with('subKriterias')->orderBy('id')->get();

        // Eager load relasi user dan nilais.kriteria agar rincian C1-C4 langsung tersedia
        $query = Pengaduan::with(['user', 'nilais.kriteria']);

        if ($user->role === 'ikm') {
            $pengaduans = $query->where('ikm_id', $user->id)->latest()->get();
        } else {
            if ($user->role === 'admin') {
                $query->where('tujuan_bidang', $user->bidang);
            }

            if ($sort === 'terbaru') {
                // Urutkan murni berdasarkan tanggal/waktu terbaru
                $pengaduans = $query->latest()->get();
            } else {
                // Default: Tiket 'Terbuka' di atas urut skor_saw tertinggi, lalu 'Selesai' di bawah
                $pengaduans = $query->orderByRaw("CASE WHEN status = 'Terbuka' THEN 0 ELSE 1 END")
                    ->orderByDesc('skor_saw')
                    ->latest()
                    ->get();
            }
        }

        return view('pengaduan.index', compact('pengaduans', 'kriterias', 'sort'));
    }

    // 2. IKM Membuat Tiket Pengaduan Baru + Penilaian Kriteria SAW
    public function store(Request $request, AhpSawService $ahpSawService)
    {
        if (Auth::user()->role !== 'ikm') {
            abort(403, 'Akses Ditolak! Tiket pengaduan hanya dibuat oleh akun IKM.');
        }
        $request->validate([
            'judul_pengaduan' => 'required|string|max:255',
            'tujuan_bidang'   => 'required|in:Ilmate,AI,IAHH,IKT',
            'pesan_pertama'   => 'required|string|max:10000',
            'nilai_kriteria'  => 'nullable|array',
            'nilai_kriteria.*' => 'integer|min:1|max:10',
        ]);

        $pengaduan = Pengaduan::create([
            'ikm_id'          => Auth::id(),
            'judul_pengaduan' => $request->judul_pengaduan,
            'tujuan_bidang'   => $request->tujuan_bidang,
            'status'          => 'Terbuka',
            'skor_saw'        => 0,
        ]);

        if ($request->has('nilai_kriteria')) {
            $kriteriaValid = array_map('intval', Kriteria::pluck('id')->all());
            foreach ($request->nilai_kriteria as $kriteriaId => $nilai) {
                if (!in_array((int) $kriteriaId, $kriteriaValid, true)) {
                    continue;
                }
                PengaduanNilai::create([
                    'pengaduan_id' => $pengaduan->id,
                    'kriteria_id'  => $kriteriaId,
                    'nilai'        => (int) $nilai,
                ]);
            }
        }

        PengaduanChat::create([
            'pengaduan_id' => $pengaduan->id,
            'sender_id'    => Auth::id(),
            'pesan'        => $request->pesan_pertama,
        ]);

        $ahpSawService->hitungSaw();

        return redirect('/pengaduan/' . $pengaduan->id)->with('success', 'Pengaduan berhasil dibuat dan diprioritaskan oleh sistem!');
    }

    // 3. Masuk ke Ruang Obrolan (Chat Room)
    public function show($id)
    {
        $pengaduan = Pengaduan::with('nilais.kriteria')->findOrFail($id);
        
        $this->authorizePengaduan($pengaduan);

        $chats = PengaduanChat::where('pengaduan_id', $id)->oldest()->get();
        
        return view('pengaduan.chat', compact('pengaduan', 'chats'));
    }

    // 4. Mengirim Pesan Obrolan & File
    public function balas(Request $request, $id)
    {
        $pengaduan = Pengaduan::findOrFail($id);
        $this->authorizePengaduan($pengaduan);
        if ($pengaduan->status === 'Selesai') {
            return back()->with('error', 'Tiket sudah ditutup, tidak dapat dibalas lagi. Buat tiket baru bila perlu.');
        }
        $request->validate([
            'pesan'         => 'nullable|string|max:10000',
            'file_lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if (!$request->pesan && !$request->file('file_lampiran')) {
            return back();
        }

        $filePath = null;
        if ($request->hasFile('file_lampiran')) {
            $filePath = $request->file('file_lampiran')->store('chat_files', 'public');
        }

        PengaduanChat::create([
            'pengaduan_id' => $id,
            'sender_id'    => Auth::id(),
            'pesan'        => $request->pesan,
            'file_path'    => $filePath,
        ]);

        return back();
    }

    // 5. Tandai Tiket Selesai & Hitung Ulang Pembagi SAW Tiket Aktif
    public function selesai($id, AhpSawService $ahpSawService)
    {
        $pengaduan = Pengaduan::findOrFail($id);
        $this->authorizePengaduan($pengaduan);
        if (Auth::user()->role === 'ikm') {
            abort(403, 'Akses Ditolak! Tiket hanya dapat ditutup oleh staf dinas.');
        }
        $pengaduan->update(['status' => 'Selesai']);

        $ahpSawService->hitungSaw();

        return back()->with('success', 'Sesi layanan pengaduan telah ditutup.');
    }

    // Otorisasi tiket: IKM hanya tiketnya sendiri, admin hanya bidangnya,
    // superadmin semua. (Hasil merge: sebelumnya balas/selesai tanpa cek.)
    private function authorizePengaduan(Pengaduan $pengaduan): void
    {
        $user = Auth::user();
        if ($user->role === 'ikm' && (int) $pengaduan->ikm_id !== (int) $user->id) {
            abort(403, 'Akses Ditolak! Ini bukan pengaduan Anda.');
        }
        if ($user->role === 'admin' && $user->bidang !== $pengaduan->tujuan_bidang) {
            abort(403, 'Akses Ditolak! Ini bukan pengaduan untuk bidang Anda.');
        }
    }
}
