@extends('layouts.app')
@section('title', 'Arsip Dokumen Disperin')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1"><i class="bi bi-file-earmark-pdf text-primary me-2"></i>Arsip Dokumen Disperin</h3>
    <p class="text-muted small">Scan berkas menggunakan kamera, himpun, lalu jadikan satu file PDF otomatis.</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-camera text-primary me-2"></i>Scanner Kamera</h6>

            <div id="camera-standby" class="bg-light border border-dashed rounded-3 p-5 text-center mb-3">
                <i class="bi bi-camera-video-off fs-1 text-secondary mb-2 d-block"></i>
                <p class="text-muted small mb-4">Kamera dinonaktifkan untuk menghemat memori.</p>
                <button type="button" onclick="startCamera()" class="btn btn-dark fw-bold px-4 rounded-pill shadow-sm">
                    <i class="bi bi-webcam me-1"></i> Nyalakan Kamera
                </button>
            </div>

            <div id="camera-active" class="d-none mb-3">
                <div class="position-relative">
                    <video id="video-feed" autoplay playsinline class="w-100 rounded-3 bg-dark" style="min-height: 250px; object-fit: cover;"></video>
                    <button type="button" onclick="stopCamera()" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 rounded-circle shadow" title="Matikan Kamera" style="width: 30px; height: 30px; padding: 0;">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <button type="button" onclick="takeSnapshot()" class="btn btn-dark w-100 fw-bold py-2 mt-2 rounded-3 shadow-sm">
                    <i class="bi bi-camera-fill me-1"></i> Ambil Foto Lembar Ini
                </button>
            </div>

            <canvas id="canvas" class="d-none"></canvas>

            <hr class="my-4">

            <div class="mb-3">
                <label class="form-label small fw-bold">Judul Dokumen</label>
                <input type="text" id="judul_dokumen" class="form-control" placeholder="Contoh: SK Pengangkatan 2026">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold">Kategori</label>
                <select id="kategori_dokumen" class="form-select">
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Surat Masuk">Surat Masuk</option>
                    <option value="Surat Keluar">Surat Keluar</option>
                    <option value="Laporan">Laporan</option>
                </select>
            </div>

            <button onclick="generateAndSavePDF()" id="btn-save" class="btn btn-primary w-100 fw-bold py-2 rounded-pill shadow-sm">
                <i class="bi bi-cloud-upload me-1"></i> Simpan Jadi PDF
            </button>
        </div>
    </div>

    <div class="col-lg-7">
        
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold m-0"><i class="bi bi-images text-success me-2"></i>Pratinjau Halaman (<span id="page-count">0</span> Lembar)</h6>
                <span class="badge bg-light text-dark border small">Urutan menentukan halaman PDF</span>
            </div>
            <div id="thumbnail-container" class="row g-3">
                <div class="col-12 text-center py-5 text-muted" id="empty-preview">
                    <i class="bi bi-images me-1 fs-3 d-block mb-2 text-secondary opacity-50"></i>
                    <small>Belum ada foto yang diambil.</small>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-archive text-primary me-2"></i>Riwayat Arsip Dokumen</h6>
            <div class="table-responsive">
                <table class="table table-borderless table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($arsips ?? [] as $arsip)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($arsip->created_at)->format('d M Y') }}</td>
                                <td class="fw-bold">{{ $arsip->judul }}</td>
                                <td><span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 rounded">{{ $arsip->kategori }}</span></td>
                                <td>
                                    <a href="{{ asset('storage/' . $arsip->file_path) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="bi bi-eye"></i> Lihat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada dokumen yang diarsip.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
    let imageQueue = [];
    let videoStream = null; // Menyimpan status jalur kamera

    const video = document.getElementById('video-feed');
    const canvas = document.getElementById('canvas');
    const ctx = canvas.getContext('2d');

    // ==========================================
    // 1. FUNGSI NYALAKAN KAMERA
    // ==========================================
    async function startCamera() {
        try {
            // Minta izin dan buka kamera (diutamakan kamera belakang jika di HP)
            videoStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' }
            });
            video.srcObject = videoStream;

            // Tukar tampilan antarmuka
            document.getElementById('camera-standby').classList.add('d-none');
            document.getElementById('camera-active').classList.remove('d-none');
        } catch (err) {
            alert("Gagal mengakses kamera! Pastikan browser Anda mengizinkan akses kamera.");
            console.error(err);
        }
    }

    // ==========================================
    // 2. FUNGSI MATIKAN KAMERA
    // ==========================================
    function stopCamera() {
        if (videoStream) {
            // Hentikan semua jalur transmisi kamera
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }
        // Kembalikan antarmuka ke mode Standby
        document.getElementById('camera-active').classList.add('d-none');
        document.getElementById('camera-standby').classList.remove('d-none');
    }

    // ==========================================
    // 3. FUNGSI MENJEPRET FOTO
    // ==========================================
    function takeSnapshot() {
        if (!videoStream) return;

        // Atur kanvas agar resolusinya sama tajam dengan kamera
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;

        // Cetak gambar dari video ke kanvas
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        // Ubah kanvas menjadi data gambar (Base64)
        let imageData = canvas.toDataURL('image/jpeg', 0.8);

        // Masukkan ke array dan perbarui pratinjau
        imageQueue.push(imageData);
        updatePreviewUI();
    }

    // ==========================================
    // 4. FUNGSI UPDATE PRATINJAU
    // ==========================================
    function updatePreviewUI() {
        document.getElementById('page-count').innerText = imageQueue.length;
        let container = document.getElementById('thumbnail-container');

        if (imageQueue.length > 0) {
            document.getElementById('empty-preview').style.display = 'none';
        }

        container.innerHTML = ""; 
        imageQueue.forEach((imgSrc, index) => {
            container.innerHTML += `
                <div class="col-md-3 col-6">
                    <div class="card border border-secondary p-1 position-relative shadow-sm">
                        <span class="position-absolute top-0 start-0 badge bg-dark m-1">${index + 1}</span>
                        <img src="${imgSrc}" class="card-img-top rounded-2" style="height: 120px; object-fit: cover;">
                        <button onclick="removeImage(${index})" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 rounded-circle" style="width: 26px; height: 26px; padding: 0;">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
            `;
        });
    }

    function removeImage(index) {
        imageQueue.splice(index, 1);
        updatePreviewUI();
        if (imageQueue.length === 0) {
            document.getElementById('empty-preview').style.display = 'block';
        }
    }

    // ==========================================
    // 5. PROSES BIKIN PDF & UPLOAD
    // ==========================================
    async function generateAndSavePDF() {
        let judul = document.getElementById('judul_dokumen').value;
        let kategori = document.getElementById('kategori_dokumen').value;

        if(imageQueue.length === 0) {
            alert("Silakan ambil minimal 1 foto dokumen terlebih dahulu!");
            return;
        }
        if(!judul || !kategori) {
            alert("Judul dan Kategori wajib diisi!");
            return;
        }
        
        let btn = document.getElementById('btn-save');
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Memproses PDF...`;
        btn.disabled = true;

        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();

        for (let i = 0; i < imageQueue.length; i++) {
            if (i > 0) pdf.addPage();
            pdf.addImage(imageQueue[i], 'JPEG', 0, 0, pageWidth, pageHeight);
        }

        let pdfBlob = pdf.output('blob');
        let formData = new FormData();
        formData.append('dokumen_pdf', pdfBlob, judul.replace(/\s+/g, '_') + '.pdf');
        formData.append('judul', judul);
        formData.append('kategori', kategori);
        formData.append('_token', '{{ csrf_token() }}'); 
        
        try {
            let response = await fetch("{{ route('arsip.store') }}", {
                method: 'POST',
                body: formData
            });

            if(response.ok) {
                alert("Dokumen berhasil diarsipkan!");
                stopCamera(); // Pastikan kamera dimatikan setelah sukses
                window.location.reload(); 
            } else {
                alert("Gagal menyimpan dokumen ke server.");
                btn.innerHTML = `<i class="bi bi-cloud-upload me-1"></i> Simpan Jadi PDF`;
                btn.disabled = false;
            }
        } catch (error) {
            console.error(error);
            alert("Terjadi kesalahan jaringan.");
            btn.innerHTML = `<i class="bi bi-cloud-upload me-1"></i> Simpan Jadi PDF`;
            btn.disabled = false;
        }
    }

    // Pastikan memori kamera dibersihkan (dimatikan) secara otomatis 
    // jika user tiba-tiba berpindah ke halaman/menu lain.
    window.addEventListener('beforeunload', stopCamera);
</script>
@endpush