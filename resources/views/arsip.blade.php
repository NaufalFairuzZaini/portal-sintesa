@extends('layouts.app')
@section('title', 'Arsip Dokumen Disperin')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
<style>
    .scanner-overlay {
        position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
        background-color: #000; z-index: 9999;
        display: flex; flex-direction: column;
    }
    .scanner-video { width: 100%; height: 100%; object-fit: cover; }
    .shutter-btn {
        width: 70px; height: 70px; border-radius: 50%;
        background-color: rgba(255,255,255,0.3); border: 4px solid white;
        display: flex; justify-content: center; align-items: center; cursor: pointer;
    }
    .shutter-inner { width: 50px; height: 50px; border-radius: 50%; background-color: white; }
    mark.ocr-highlight {
        background-color: #fef08a;
        color: #854d0e;
        padding: 1px 4px;
        border-radius: 4px;
        font-weight: 600;
    }
    .cropper-container-box {
        width: 100%;
        height: 55vh;
        max-height: 460px;
        background-color: #111;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .cropper-container-box img {
        display: block;
        max-width: 100%;
    }

    /* Riwayat arsip: tabel pas lebar panel, aksi selalu terlihat, tanpa geser kanan */
    .arsip-table { table-layout: fixed; width: 100%; }
    .arsip-table th:nth-child(1), .arsip-table td:nth-child(1) { width: 44px; }
    .arsip-table th:nth-child(2), .arsip-table td:nth-child(2) { width: 98px; }
    .arsip-table th:nth-child(4), .arsip-table td:nth-child(4) { width: 196px; }
    .arsip-table td { overflow-wrap: anywhere; word-break: break-word; vertical-align: top; }
    .arsip-table .arsip-filename { overflow-wrap: anywhere; word-break: break-all; }
    .arsip-scroll { max-height: 72vh; overflow-y: auto; overflow-x: hidden; }
    .arsip-scroll thead th { position: sticky; top: 0; z-index: 2; background: #f8f9fa; }
    .arsip-aksi { display: flex; flex-wrap: nowrap; justify-content: center; gap: 3px; }
    .arsip-table td:nth-child(2) { white-space: nowrap; font-size: 11px; }
    .arsip-table td:first-child { text-align: center; font-weight: 700; color: #6c757d; padding-left: 8px !important; }
    .arsip-table .arsip-aksi .btn { padding: 2px 6px !important; }
    nav p.small.text-muted, nav .d-flex p { display: none !important; }
    /* Penyesuaian khusus layar HP Android */
    @media (max-width: 575.98px) {
        #cropDocumentModal .modal-content {
            height: 100dvh;
            border-radius: 0 !important;
        }
        #cropDocumentModal .modal-body {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            overflow: hidden;
        }
        #cropDocumentModal .cropper-container-box {
            flex: 1 1 auto;
            height: auto;
            max-height: none;
        }
        .arsip-filter-group {
            width: 100% !important;
        }
    }
</style>

@php
    $highlightText = function (?string $text, ?string $keyword) {
        $escaped = e($text ?? '');
        $kw = trim((string) $keyword);
        if ($kw === '' || $escaped === '') {
            return $escaped;
        }
        $pattern = '/' . preg_quote(e($kw), '/') . '/i';
        return preg_replace($pattern, '<mark class="ocr-highlight">$0</mark>', $escaped);
    };

    $parseOcrMeta = function ($arsip) {
        $decoded = json_decode($arsip->konfigurasi_ocr ?? '', true);
        if (is_array($decoded)) {
            return [
                'pipeline'   => $decoded['pipeline'] ?? 'OpenCV + Tesseract LSTM',
                'confidence' => $decoded['confidence'] ?? 0,
                'pages'      => $decoded['pages'] ?? 1,
                'words'      => $decoded['words'] ?? ($arsip->isi_teks_ocr ? count(preg_split('/\s+/', trim($arsip->isi_teks_ocr))) : 0),
            ];
        }
        return [
            'pipeline'   => 'OpenCV + Tesseract LSTM',
            'confidence' => 0,
            'pages'      => 1,
            'words'      => $arsip->isi_teks_ocr ? count(preg_split('/\s+/', trim($arsip->isi_teks_ocr))) : 0,
        ];
    };
@endphp

<div class="mb-4">
    <h3 class="fw-bold mb-1"><i class="bi bi-file-earmark-pdf text-primary me-2"></i>Arsip Dokumen Disperin</h3>
    <p class="text-muted small">Kelola arsip berkas dinas melalui pemindaian kamera interaktif ataupun unggah berkas PDF mandiri dengan pengindeksan teks otomatis (OCR).</p>
    
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>
    @endif
</div>

<div class="row g-4">
    <!-- KOLOM KIRI: SCANNER & UPLOAD -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 mb-4">
            <ul class="nav nav-pills nav-fill mb-4 bg-light p-1 rounded-3" id="methodTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-item nav-link active fw-bold small py-2 rounded-3" id="camera-tab" data-bs-toggle="tab" data-bs-target="#camera-panel" type="button" role="tab"><i class="bi bi-camera me-1"></i> Mode Kamera</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-item nav-link fw-bold small py-2 rounded-3" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual-panel" type="button" role="tab"><i class="bi bi-file-earmark-arrow-up me-1"></i> Upload Manual</button>
                </li>
            </ul>

            <div class="tab-content" id="methodTabContent">
                <!-- TAB KAMERA -->
                <div class="tab-pane fade show active" id="camera-panel" role="tabpanel">
                    <div class="text-center py-4 px-3 bg-light rounded-4 border border-primary border-opacity-25 mb-4 shadow-sm">
                        <label for="native-camera-input" class="btn btn-primary rounded-circle shadow-lg mb-3 d-flex justify-content-center align-items-center mx-auto" style="width: 65px; height: 65px; cursor: pointer;" title="Potret Dokumen dengan Kamera HP">
                            <i class="bi bi-camera-fill fs-4"></i>
                        </label>
                        <input type="file" id="native-camera-input" accept="image/*" capture="environment" class="d-none">
                        <h6 class="fw-bold text-dark m-0">Potret Dokumen (Kamera HP)</h6>
                        <p class="text-muted small m-0 mt-1">Autofokus kamera HP + potong tepi (crop) otomatis</p>
                        <div class="mt-2">
                            <button type="button" onclick="openScanner()" class="btn btn-link btn-sm text-decoration-none text-secondary p-0" style="font-size: 11px;">
                                <i class="bi bi-webcam me-1"></i>Atau buka mode kamera web langsung
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                        <h6 class="fw-bold m-0 small text-secondary">Halaman Terpotret (<span id="page-count">0</span>)</h6>
                        <button type="button" onclick="document.getElementById('native-camera-input').click()" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" style="font-size: 12px;">
                            <i class="bi bi-plus-circle me-1"></i>Tambah Halaman
                        </button>
                    </div>
                    <div id="empty-preview" class="text-center py-2 text-muted"><small>Belum ada foto yang diambil.</small></div>
                    <div id="thumbnail-container" class="row g-2 mb-3"></div>

                    <button type="button" onclick="runCameraOcrPreview()" id="btn-cam-ocr" class="btn btn-sm btn-outline-primary w-100 fw-bold py-2 rounded-3 mb-3">
                        <i class="bi bi-cpu me-1"></i> Ekstrak Teks & Metadata (OCR)
                    </button>

                    <div id="cam-ocr-badge" class="alert alert-info py-2 px-3 small d-none mb-3"></div>
                    <div id="cam-duplicate-alert" class="alert alert-warning border-warning py-2 px-3 small d-none mb-3"></div>

                    <input type="hidden" id="cam_isi_teks_ocr">
                    <input type="hidden" id="cam_waktu_proses_detik">
                    <input type="hidden" id="cam_konfigurasi_ocr">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Surat (Otomatis / Manual)</label>
                        <input type="text" id="cam_nomor_surat" class="form-control form-control-sm" placeholder="Contoh: 005/124/2026">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Judul Dokumen (Kamera)</label>
                        <input type="text" id="judul_dokumen" class="form-control form-control-sm" placeholder="Contoh: SK Pengangkatan 2026">
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold m-0">Kategori</label>
                            <span id="cam-auto-cat-badge" class="badge bg-primary bg-opacity-10 text-primary d-none" style="font-size: 10px;">Auto-Kategori OCR</span>
                        </div>
                        <select id="kategori_dokumen" class="form-select form-select-sm">
                            <option value="">-- Pilih Kategori --</option>
                            <option value="Surat Masuk">Surat Masuk</option>
                            <option value="Surat Keluar">Surat Keluar</option>
                            <option value="Laporan">Laporan</option>
                        </select>
                    </div>
                    <div id="cam-preview-box" class="mb-3 d-none">
                        <label class="form-label small fw-bold text-secondary">Pratinjau Teks Terbaca (OCR)</label>
                        <textarea id="cam_teks_mentah" class="form-control form-control-sm bg-light" rows="3" readonly></textarea>
                    </div>

                    <button onclick="generateAndSavePDF()" id="btn-save" class="btn btn-sm btn-success w-100 fw-bold py-2 rounded-3 shadow-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Konversi & Simpan Jadi PDF
                    </button>
                </div>

                <!-- TAB MANUAL UPLOAD -->
                <div class="tab-pane fade" id="manual-panel" role="tabpanel">
                    <form action="{{ route('arsip.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="isi_teks_ocr" id="manual_isi_teks_ocr">
                        <input type="hidden" name="waktu_proses_detik" id="manual_waktu_proses_detik">
                        <input type="hidden" name="konfigurasi_ocr" id="manual_konfigurasi_ocr">

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Pilih File PDF</label>
                            <input type="file" name="dokumen_pdf" id="manual_dokumen_pdf" class="form-control form-control-sm" accept="application/pdf" required>
                            <div class="form-text small" style="font-size: 11px;">Maksimal 25MB. Teks, kategori & cek duplikasi berjalan otomatis saat file dipilih.</div>
                            <div id="manual-ocr-badge" class="alert alert-info py-2 px-3 small d-none mt-2 mb-0"></div>
                            <div id="manual-duplicate-alert" class="alert alert-warning border-warning py-2 px-3 small d-none mt-2 mb-0"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nomor Surat (Otomatis / Manual)</label>
                            <input type="text" name="nomor_surat" id="manual_nomor_surat" class="form-control form-control-sm" placeholder="Contoh: 005/124/2026">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Dokumen</label>
                            <input type="text" name="judul" id="manual_judul" class="form-control form-control-sm" placeholder="Contoh: Laporan Tahunan Bidang AI" required>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold m-0">Kategori</label>
                                <span id="manual-auto-cat-badge" class="badge bg-primary bg-opacity-10 text-primary d-none" style="font-size: 10px;">Auto-Kategori OCR</span>
                            </div>
                            <select name="kategori" id="manual_kategori" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Kategori --</option>
                                <option value="Surat Masuk">Surat Masuk</option>
                                <option value="Surat Keluar">Surat Keluar</option>
                                <option value="Laporan">Laporan</option>
                            </select>
                        </div>
                        <div id="manual-preview-box" class="mb-4 d-none">
                            <label class="form-label small fw-bold text-secondary">Pratinjau Teks Terbaca (OCR)</label>
                            <textarea id="manual_teks_mentah" class="form-control form-control-sm bg-light" rows="3" readonly></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold py-2 rounded-3 shadow-sm">
                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Upload Arsip Mandiri
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: RIWAYAT ARSIP -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h6 class="fw-bold m-0 text-dark"><i class="bi bi-archive text-primary me-2"></i>Riwayat Arsip</h6>
                
                <form action="{{ url('/arsip-dokumen') }}" method="GET" class="d-flex flex-wrap gap-2 arsip-filter-group">
                    <select name="kategori" onchange="this.form.submit()" class="form-select form-select-sm shadow-sm arsip-filter-group" style="width: 150px;">
                        <option value="">Semua Kategori</option>
                        <option value="Surat Masuk" {{ ($kategoriFilter ?? '') === 'Surat Masuk' ? 'selected' : '' }}>Surat Masuk</option>
                        <option value="Surat Keluar" {{ ($kategoriFilter ?? '') === 'Surat Keluar' ? 'selected' : '' }}>Surat Keluar</option>
                        <option value="Laporan" {{ ($kategoriFilter ?? '') === 'Laporan' ? 'selected' : '' }}>Laporan</option>
                    </select>
                    <div class="input-group input-group-sm shadow-sm arsip-filter-group" style="width: 240px;">
                        <input type="text" name="search" class="form-control border-end-0" placeholder="Cari judul, nomor, isi surat..." value="{{ request('search') }}">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                    @if(request('search') || request('kategori'))
                        <a href="{{ route('arsip.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                    @endif
                </form>
            </div>

            <!-- TAMPILAN SUPERADMIN (ACCORDION PER BIDANG) -->
            @if(auth()->check() && auth()->user()->role === 'superadmin')
                <div class="accordion mt-2" id="accordionArsip">
                    @forelse($arsipsGrouped as $bidang => $listArsip)
                        <div class="accordion-item mb-3 border-0 shadow-sm rounded-3 overflow-hidden">
                            <h2 class="accordion-header" id="heading-{{ Str::slug($bidang) }}">
                                <button class="accordion-button {{ (request('search') || request('kategori') || request('page_' . Str::slug($bidang, '_')) || $loop->first) ? '' : 'collapsed' }} fw-bold bg-light py-3" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ Str::slug($bidang) }}">
                                    <i class="bi bi-diagram-3-fill text-primary me-2"></i> {{ $bidang }} 
                                    <span class="badge bg-primary rounded-pill ms-3">{{ $bidangCounts[$bidang] ?? $listArsip->count() }} Berkas</span>
                                </button>
                            </h2>
                            <div id="collapse-{{ Str::slug($bidang) }}" class="accordion-collapse collapse {{ (request('search') || request('kategori') || request('page_' . Str::slug($bidang, '_')) || $loop->first) ? 'show' : '' }}">
                                <div class="accordion-body p-0">
                                    <div class="arsip-scroll">
                                        <table class="table table-borderless table-hover align-middle small m-0 arsip-table">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-3 text-center">No</th>
                                                    <th>Tanggal</th>
                                                    <th>Judul / Isi Terindeks</th>
                                                    <th class="text-center pe-4">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($listArsip as $idx => $arsip)
                                                    @php $meta = $parseOcrMeta($arsip); @endphp
                                                    <tr>
                                                        <td>{{ ($listArsip->firstItem() ?? 1) + $idx }}</td>
                                                        <td class="text-muted">{{ \Carbon\Carbon::parse($arsip->created_at)->format('d M Y') }}</td>
                                                        <td>
                                                            <div class="fw-bold text-dark">{!! $highlightText($arsip->judul, request('search')) !!}</div>
                                                            @if($arsip->nomor_surat)
                                                                <div class="text-secondary" style="font-size: 11px;">No: {!! $highlightText($arsip->nomor_surat, request('search')) !!}</div>
                                                            @endif
                                                            <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 rounded me-1">{{ $arsip->kategori }}</span><small class="text-primary font-monospace arsip-filename" style="font-size: 11px;"><i class="bi bi-filetype-pdf me-1"></i>{{ basename($arsip->file_path) }}</small>
                                                            @if($arsip->isi_teks_ocr)
                                                                <div class="text-muted mt-1" style="font-size: 11px;">
                                                                    <span class="badge bg-success bg-opacity-10 text-success me-1">OCR {{ $arsip->waktu_proses_detik ?? '0.1' }}s</span>
                                                                    @if($meta['confidence'] > 0)
                                                                        <span class="badge bg-info bg-opacity-10 text-info me-1">Akurasi {{ $meta['confidence'] }}%</span>
                                                                    @endif
                                                                    {!! $highlightText(\Illuminate\Support\Str::limit($arsip->isi_teks_ocr, 90), request('search')) !!}
                                                                </div>
                                                            @endif
                                                        </td>
                                                        <td class="pe-3">
                                                            <div class="arsip-aksi">
                                                                <button type="button"
                                                                    onclick="openDetailOcrModal(this)"
                                                                    data-judul="{{ $arsip->judul }}"
                                                                    data-nomor="{{ $arsip->nomor_surat ?? '-' }}"
                                                                    data-kategori="{{ $arsip->kategori }}"
                                                                    data-file="{{ basename($arsip->file_path) }}"
                                                                    data-tanggal="{{ \Carbon\Carbon::parse($arsip->created_at)->format('d M Y, H:i') }}"
                                                                    data-bidang="{{ $bidang }}"
                                                                    data-waktu="{{ $arsip->waktu_proses_detik ?? '0.1' }}"
                                                                    data-pipeline="{{ $meta['pipeline'] }}"
                                                                    data-confidence="{{ $meta['confidence'] }}"
                                                                    data-pages="{{ $meta['pages'] }}"
                                                                    data-words="{{ $meta['words'] }}"
                                                                    data-teks="{{ $arsip->isi_teks_ocr ?? '' }}"
                                                                    class="btn btn-sm btn-outline-info px-2 py-1 rounded-3"
                                                                    title="Rincian Analisis OCR">
                                                                    <i class="bi bi-file-earmark-text-fill"></i>
                                                                </button>
                                                                <a href="{{ route('arsip.preview', $arsip->id) }}" target="_blank" class="btn btn-sm btn-outline-primary px-2 py-1 rounded-3" title="Lihat PDF"><i class="bi bi-eye-fill"></i></a>
                                                                <a href="{{ route('arsip.download', $arsip->id) }}" class="btn btn-sm btn-outline-success px-2 py-1 rounded-3" title="Download File"><i class="bi bi-download"></i></a>
                                                                <button type="button" onclick="openEditModal('{{ $arsip->id }}', '{{ addslashes($arsip->judul) }}', '{{ addslashes($arsip->nomor_surat ?? '') }}', '{{ $arsip->kategori }}')" class="btn btn-sm btn-outline-warning px-2 py-1 rounded-3" title="Edit Data"><i class="bi bi-pencil-square"></i></button>
                                                                <button type="button" onclick="openDeleteModal('{{ route('arsip.destroy', $arsip->id) }}', '{{ addslashes($arsip->judul) }}')" class="btn btn-sm btn-outline-danger px-2 py-1 rounded-3" title="Hapus"><i class="bi bi-trash3-fill"></i></button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 small text-muted border-top">
                                        <span>Menampilkan {{ $listArsip->firstItem() ?? 0 }}-{{ $listArsip->lastItem() ?? 0 }} dari {{ $listArsip->total() }} berkas</span>
                                        {{ $listArsip->withQueryString()->fragment('collapse-' . Str::slug($bidang))->links('pagination::bootstrap-5') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-folder-x fs-2 d-block mb-2 opacity-50"></i>
                            @if(request('search') || request('kategori'))
                                Tidak ada dokumen yang cocok dengan filter pencarian saat ini.
                            @else
                                Belum ada dokumen yang diarsip dari bidang manapun.
                            @endif
                        </div>
                    @endforelse
                </div>

            <!-- TAMPILAN ADMIN BIDANG -->
            @else
                <div class="arsip-scroll">
                    <table class="table table-borderless table-hover align-middle small arsip-table">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">No</th>
                                <th>Tanggal</th>
                                <th>Judul / Isi Terindeks</th>
                                    <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($arsips as $idx => $arsip)
                                @php $meta = $parseOcrMeta($arsip); @endphp
                                <tr>
                                    <td>{{ ($arsips->firstItem() ?? 1) + $idx }}</td>
                                    <td class="text-muted">{{ \Carbon\Carbon::parse($arsip->created_at)->format('d M Y') }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{!! $highlightText($arsip->judul, request('search')) !!}</div>
                                        @if($arsip->nomor_surat)
                                            <div class="text-secondary" style="font-size: 11px;">No: {!! $highlightText($arsip->nomor_surat, request('search')) !!}</div>
                                        @endif
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 rounded me-1">{{ $arsip->kategori }}</span><small class="text-primary font-monospace arsip-filename" style="font-size: 11px;"><i class="bi bi-filetype-pdf me-1"></i>{{ basename($arsip->file_path) }}</small>
                                        @if($arsip->isi_teks_ocr)
                                            <div class="text-muted mt-1" style="font-size: 11px;">
                                                <span class="badge bg-success bg-opacity-10 text-success me-1">OCR {{ $arsip->waktu_proses_detik ?? '0.1' }}s</span>
                                                @if($meta['confidence'] > 0)
                                                    <span class="badge bg-info bg-opacity-10 text-info me-1">Akurasi {{ $meta['confidence'] }}%</span>
                                                @endif
                                                {!! $highlightText(\Illuminate\Support\Str::limit($arsip->isi_teks_ocr, 90), request('search')) !!}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="arsip-aksi">
                                            <button type="button"
                                                onclick="openDetailOcrModal(this)"
                                                data-judul="{{ $arsip->judul }}"
                                                data-nomor="{{ $arsip->nomor_surat ?? '-' }}"
                                                data-kategori="{{ $arsip->kategori }}"
                                                data-file="{{ basename($arsip->file_path) }}"
                                                data-tanggal="{{ \Carbon\Carbon::parse($arsip->created_at)->format('d M Y, H:i') }}"
                                                data-bidang="{{ auth()->user()->name }}"
                                                data-waktu="{{ $arsip->waktu_proses_detik ?? '0.1' }}"
                                                data-pipeline="{{ $meta['pipeline'] }}"
                                                data-confidence="{{ $meta['confidence'] }}"
                                                data-pages="{{ $meta['pages'] }}"
                                                data-words="{{ $meta['words'] }}"
                                                data-teks="{{ $arsip->isi_teks_ocr ?? '' }}"
                                                class="btn btn-sm btn-outline-info px-2 py-1 rounded-3"
                                                title="Rincian Analisis OCR">
                                                <i class="bi bi-file-earmark-text-fill"></i>
                                            </button>
                                            <a href="{{ route('arsip.preview', $arsip->id) }}" target="_blank" class="btn btn-sm btn-outline-primary px-2 py-1 rounded-3" title="Lihat PDF"><i class="bi bi-eye-fill"></i></a>
                                            <a href="{{ route('arsip.download', $arsip->id) }}" class="btn btn-sm btn-outline-success px-2 py-1 rounded-3" title="Download File"><i class="bi bi-download"></i></a>
                                            <button type="button" onclick="openEditModal('{{ $arsip->id }}', '{{ addslashes($arsip->judul) }}', '{{ addslashes($arsip->nomor_surat ?? '') }}', '{{ $arsip->kategori }}')" class="btn btn-sm btn-outline-warning px-2 py-1 rounded-3" title="Edit Data"><i class="bi bi-pencil-square"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="bi bi-folder-x fs-2 d-block mb-2 opacity-50"></i>
                                        @if(request('search') || request('kategori'))
                                            Tidak ada dokumen yang cocok dengan filter pencarian saat ini.
                                        @else
                                            Belum ada dokumen yang diarsip oleh bidang Anda.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 small text-muted">
                    <span>Menampilkan {{ $arsips->firstItem() ?? 0 }}-{{ $arsips->lastItem() ?? 0 }} dari {{ $arsips->total() }} berkas</span>
                    {{ $arsips->withQueryString()->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- MODAL CROP & ROTATE DOKUMEN (FULLSCREEN DI HP ANDROID) -->
<div class="modal fade" id="cropDocumentModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white border-0 px-3 py-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-crop text-primary fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" style="font-size: 14px;">Potong Tepi Dokumen</h6>
                        <small class="text-white-50 d-none d-sm-inline" style="font-size: 11px;">Geser sudut kotak biru agar pas di tepi kertas</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" onclick="closeCropModalKeepPhoto()" title="Tutup & Simpan Tanpa Potong" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-dark">
                <div class="cropper-container-box">
                    <img id="cropper-image" src="" alt="Pratinjau Crop">
                </div>
                <div class="d-flex justify-content-center gap-2 py-2 px-2 bg-dark border-top border-secondary border-opacity-25">
                    <button type="button" onclick="rotateCropImage(-90)" class="btn btn-sm btn-outline-light rounded-pill px-3" style="font-size: 12px;">
                        <i class="bi bi-arrow-counterclockwise"></i> Putar Kiri
                    </button>
                    <button type="button" onclick="rotateCropImage(90)" class="btn btn-sm btn-outline-light rounded-pill px-3" style="font-size: 12px;">
                        <i class="bi bi-arrow-clockwise"></i> Putar Kanan
                    </button>
                    <button type="button" onclick="resetCropImage()" class="btn btn-sm btn-outline-secondary text-white rounded-pill px-3" style="font-size: 12px;">
                        <i class="bi bi-aspect-ratio"></i> Reset
                    </button>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 px-3 py-2 d-flex justify-content-between align-items-center gap-2">
                <button type="button" onclick="discardCropPhoto()" class="btn btn-sm btn-outline-danger fw-semibold rounded-3 px-2 px-sm-3">
                    <i class="bi bi-trash3"></i> Buang
                </button>
                <div class="d-flex gap-2">
                    <button type="button" id="btn-skip-crop" onclick="useUncroppedImage()" class="btn btn-sm btn-outline-secondary fw-semibold rounded-3 px-2 px-sm-3">
                        Tanpa Potong
                    </button>
                    <button type="button" onclick="applyCropImage()" class="btn btn-sm btn-primary fw-bold rounded-3 px-3 px-sm-4">
                        <i class="bi bi-check2-circle me-1"></i> Potong & Gunakan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL RINCIAN ANALISIS & HASIL OCR -->

<div class="modal fade" id="deleteArsipModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header bg-danger text-white rounded-top-4"><h5 class="modal-title fw-bold">Hapus Arsip Dokumen</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <form id="deleteArsipForm" method="POST">
      @csrf @method('DELETE')
      <div class="modal-body">Apakah Anda yakin ingin menghapus arsip <strong id="delete_arsip_judul"></strong> secara permanen dari server?</div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
      <button type="submit" class="btn btn-danger rounded-3 fw-bold">Ya, Hapus</button></div>
    </form>
  </div></div>
</div>
<div class="modal fade" id="detailOcrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 pt-4 pb-3">
                <div>
                    <h6 class="modal-title fw-bold text-dark mb-1">
                        <i class="bi bi-cpu-fill text-primary me-2"></i>Rincian Analisis & Hasil Ekstraksi OCR
                    </h6>
                    <div class="text-muted small" id="detail_ocr_subtitle">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="text-muted" style="font-size: 11px;">Jalur Pemrosesan (Pipeline)</div>
                            <div class="fw-bold text-dark small mt-1" id="detail_ocr_pipeline">-</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="text-muted" style="font-size: 11px;">Kecepatan & Volume</div>
                            <div class="fw-bold text-dark small mt-1" id="detail_ocr_speed">-</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="text-muted" style="font-size: 11px;">Skor Kepercayaan (Confidence)</div>
                            <div class="fw-bold small mt-1" id="detail_ocr_confidence">-</div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered small m-0">
                        <tbody>
                            <tr>
                                <th class="bg-light w-25">Nomor Surat</th>
                                <td id="detail_ocr_nomor">-</td>
                                <th class="bg-light w-25">Kategori</th>
                                <td id="detail_ocr_kategori">-</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Bidang / Pengunggah</th>
                                <td id="detail_ocr_bidang">-</td>
                                <th class="bg-light">Waktu Unggah</th>
                                <td id="detail_ocr_tanggal">-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-secondary">
                        Isi Teks Lengkap Terindeks (<span id="detail_ocr_words">0</span> kata)
                    </span>
                    <button type="button" onclick="copyOcrDetailText()" id="btn-copy-ocr" class="btn btn-sm btn-outline-primary rounded-3 py-1 px-2" style="font-size: 12px;">
                        <i class="bi bi-clipboard me-1"></i> Salin Teks
                    </button>
                </div>
                <div id="detail_ocr_fulltext" class="p-3 bg-light border rounded-3 small" style="max-height: 260px; overflow-y: auto; white-space: pre-wrap; line-height: 1.6;"></div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-2">
                <button type="button" class="btn btn-sm btn-secondary fw-bold rounded-3 px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT ARSIP -->
<div class="modal fade" id="editArsipModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom-0 px-4 pt-4">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Informasi & Berkas Arsip</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editArsipForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body px-4 py-2">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Surat</label>
                        <input type="text" id="edit_nomor_surat" name="nomor_surat" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Judul Dokumen Baru</label>
                        <input type="text" id="edit_judul" name="judul" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kategori</label>
                        <select id="edit_kategori" name="kategori" class="form-select form-select-sm" required>
                            <option value="Surat Masuk">Surat Masuk</option>
                            <option value="Surat Keluar">Surat Keluar</option>
                            <option value="Laporan">Laporan</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-danger"><i class="bi bi-exclamation-circle me-1"></i>Ganti File PDF Lama (Opsional — Re-OCR Otomatis)</label>
                        <input type="file" name="dokumen_pdf" class="form-control form-control-sm" accept="application/pdf">
                        <div class="form-text text-muted small" style="font-size: 10px;">Biarkan kosong jika Anda hanya ingin mengubah nama/judul/kategori tanpa mengganti berkas PDF aslinya.</div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-sm btn-light fw-bold rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold rounded-3 px-3">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- OVERLAY SCANNER WEB CADANGAN -->
<div id="scanner-overlay" class="scanner-overlay d-none">
    <div class="position-absolute p-3 w-100 d-flex justify-content-end" style="z-index: 10001;">
        <button onclick="closeScanner()" class="btn btn-dark bg-opacity-50 rounded-circle text-white shadow" style="width:40px; height:40px;"><i class="bi bi-x-lg"></i></button>
    </div>
    <video id="video-feed" class="scanner-video" autoplay playsinline></video>
    <div class="position-absolute bottom-0 start-0 w-100 p-4 d-flex justify-content-center pb-5" style="background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); z-index: 10001;">
        <div class="shutter-btn" onclick="takeSnapshot()"><div class="shutter-inner"></div></div>
    </div>
</div>

<canvas id="canvas" class="d-none"></canvas>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script>
    let imageQueue = [];
    let videoStream = null;
    let tempImage = null;
    let activeRawOcrText = '';

    // State Cropper
    let cropperInstance = null;
    let cropModalInstance = null;
    let pendingCropImage = null;
    let editingQueueIndex = null;

    const video = document.getElementById('video-feed');
    const canvas = document.getElementById('canvas');
    const ctx = canvas.getContext('2d');
    const scannerOverlay = document.getElementById('scanner-overlay');
    const cropModalEl = document.getElementById('cropDocumentModal');
    const cropperImageEl = document.getElementById('cropper-image');

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '{{ csrf_token() }}';
    }

    if (cropModalEl) {
        cropModalEl.addEventListener('shown.bs.modal', function () {
            if (cropperInstance) {
                cropperInstance.destroy();
            }
            cropperInstance = new Cropper(cropperImageEl, {
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.88,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });
        });

        cropModalEl.addEventListener('hidden.bs.modal', function () {
            if (cropperInstance) {
                cropperInstance.destroy();
                cropperInstance = null;
            }
        });
    }

    function openCropModal(imgDataUrl, queueIndex = null) {
        pendingCropImage = imgDataUrl;
        editingQueueIndex = queueIndex;

        const skipBtn = document.getElementById('btn-skip-crop');
        if (skipBtn) {
            skipBtn.classList.toggle('d-none', queueIndex !== null);
        }

        cropperImageEl.src = imgDataUrl;
        if (!cropModalInstance) {
            cropModalInstance = new bootstrap.Modal(cropModalEl);
        }
        cropModalInstance.show();
    }

    function rotateCropImage(deg) {
        if (cropperInstance) cropperInstance.rotate(deg);
    }

    function resetCropImage() {
        if (cropperInstance) cropperInstance.reset();
    }

    function applyCropImage() {
        if (!cropperInstance) return;
        const croppedCanvas = cropperInstance.getCroppedCanvas({
            maxWidth: 1600,
            maxHeight: 1600,
            fillColor: '#ffffff',
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high'
        });
        const croppedDataUrl = croppedCanvas.toDataURL('image/jpeg', 0.80);

        if (editingQueueIndex !== null) {
            imageQueue[editingQueueIndex] = croppedDataUrl;
        } else {
            imageQueue.push(croppedDataUrl);
        }

        pendingCropImage = null;
        editingQueueIndex = null;
        updateQueueUI();
        cropModalInstance.hide();
    }

    function useUncroppedImage() {
        if (pendingCropImage && editingQueueIndex === null) {
            imageQueue.push(pendingCropImage);
            updateQueueUI();
        }
        pendingCropImage = null;
        editingQueueIndex = null;
        cropModalInstance.hide();
    }

    // Tombol X: tetap simpan foto (tidak membuang jepretan secara tidak sengaja)
    function closeCropModalKeepPhoto() {
        if (pendingCropImage && editingQueueIndex === null) {
            imageQueue.push(pendingCropImage);
            updateQueueUI();
        }
        pendingCropImage = null;
        editingQueueIndex = null;
        if (cropModalInstance) cropModalInstance.hide();
    }

    // Tombol Buang: hapus foto baru atau hapus halaman yang sedang diedit
    function discardCropPhoto() {
        if (editingQueueIndex !== null) {
            imageQueue.splice(editingQueueIndex, 1);
            updateQueueUI();
        }
        pendingCropImage = null;
        editingQueueIndex = null;
        if (cropModalInstance) cropModalInstance.hide();
    }

    function editQueueImageCrop(index) {
        if (imageQueue[index]) {
            openCropModal(imageQueue[index], index);
        }
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function extractFallbackTitle(rawText) {
        const lines = String(rawText || '')
            .split(/\r?\n/)
            .map(l => l.trim())
            .filter(l => l.length >= 6 && l.length <= 120);

        const skipHeader = /^(pemerintah\s+kota|dinas\s+perindustrian|jalan|jl\.|telp|email|website|semarang)/i;
        for (const line of lines) {
            if (!skipHeader.test(line)) {
                return line.replace(/\s+/g, ' ');
            }
        }
        return lines[0] || '';
    }

    // NORMALISASI & KOMPRESI FOTO KAMERA BAWAAN HP KE JPEG DATA URL
    function processNativeCameraFile(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = function (event) {
                const img = new Image();
                img.onload = function () {
                    const MAX_DIM = 1600;
                    let width = img.width;
                    let height = img.height;

                    if (width > MAX_DIM || height > MAX_DIM) {
                        if (width > height) {
                            height = Math.round((height * MAX_DIM) / width);
                            width = MAX_DIM;
                        } else {
                            width = Math.round((width * MAX_DIM) / height);
                            height = MAX_DIM;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;
                    ctx.drawImage(img, 0, 0, width, height);
                    resolve(canvas.toDataURL('image/jpeg', 0.80));
                };
                img.onerror = reject;
                img.src = event.target.result;
            };
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    const nativeCameraInput = document.getElementById('native-camera-input');
    if (nativeCameraInput) {
        nativeCameraInput.addEventListener('change', async function (e) {
            const files = Array.from(e.target.files || []);
            if (files.length === 0) return;

            try {
                if (files.length === 1) {
                    const jpegDataUrl = await processNativeCameraFile(files[0]);
                    openCropModal(jpegDataUrl, null);
                } else {
                    for (const file of files) {
                        const jpegDataUrl = await processNativeCameraFile(file);
                        imageQueue.push(jpegDataUrl);
                    }
                    updateQueueUI();
                }
            } catch (err) {
                alert('Gagal memproses foto dari kamera: ' + err.message);
            } finally {
                e.target.value = '';
            }
        });
    }

    function openDeleteModal(action, judul) {
        document.getElementById('deleteArsipForm').action = action;
        document.getElementById('delete_arsip_judul').innerText = judul;
        new bootstrap.Modal(document.getElementById('deleteArsipModal')).show();
    }

    // MODAL RINCIAN ANALISIS & HASIL OCR
    function openDetailOcrModal(btn) {
        const judul = btn.getAttribute('data-judul') || '-';
        const nomor = btn.getAttribute('data-nomor') || '-';
        const kategori = btn.getAttribute('data-kategori') || '-';
        const file = btn.getAttribute('data-file') || '-';
        const tanggal = btn.getAttribute('data-tanggal') || '-';
        const bidang = btn.getAttribute('data-bidang') || '-';
        const waktu = btn.getAttribute('data-waktu') || '0.1';
        const pipeline = btn.getAttribute('data-pipeline') || 'OpenCV + Tesseract LSTM';
        const conf = parseFloat(btn.getAttribute('data-confidence') || '0');
        const pages = btn.getAttribute('data-pages') || '1';
        const words = btn.getAttribute('data-words') || '0';
        const teks = btn.getAttribute('data-teks') || '';

        activeRawOcrText = teks;

        document.getElementById('detail_ocr_subtitle').innerText = `${judul} (${file})`;
        document.getElementById('detail_ocr_pipeline').innerText = pipeline;
        document.getElementById('detail_ocr_speed').innerText = `${waktu} detik (${pages} halaman)`;
        document.getElementById('detail_ocr_nomor').innerText = nomor;
        document.getElementById('detail_ocr_kategori').innerText = kategori;
        document.getElementById('detail_ocr_bidang').innerText = bidang;
        document.getElementById('detail_ocr_tanggal').innerText = tanggal;
        document.getElementById('detail_ocr_words').innerText = words;

        const confEl = document.getElementById('detail_ocr_confidence');
        if (conf >= 85) {
            confEl.innerHTML = `<span class="text-success">${conf}%</span> <span class="badge bg-success bg-opacity-10 text-success ms-1">Sangat Jelas</span>`;
        } else if (conf >= 60) {
            confEl.innerHTML = `<span class="text-warning">${conf}%</span> <span class="badge bg-warning bg-opacity-10 text-warning ms-1">Cukup Jelas</span>`;
        } else if (conf > 0) {
            confEl.innerHTML = `<span class="text-danger">${conf}%</span> <span class="badge bg-danger bg-opacity-10 text-danger ms-1">Kualitas Scan Rendah</span>`;
        } else {
            confEl.innerHTML = `<span class="text-primary">Terindeks</span> <span class="badge bg-primary bg-opacity-10 text-primary ms-1">Aktif</span>`;
        }

        const fulltextEl = document.getElementById('detail_ocr_fulltext');
        if (!teks.trim()) {
            fulltextEl.innerHTML = '<span class="text-muted fst-italic">(Tidak ada teks terindeks pada berkas ini.)</span>';
        } else {
            let safeHtml = escapeHtml(teks);
            const activeKeyword = @json(trim((string) request('search')));
            if (activeKeyword) {
                const escapedKw = activeKeyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const regex = new RegExp(`(${escapedKw})`, 'gi');
                safeHtml = safeHtml.replace(regex, '<mark class="ocr-highlight">$1</mark>');
            }
            fulltextEl.innerHTML = safeHtml;
        }

        const modal = new bootstrap.Modal(document.getElementById('detailOcrModal'));
        modal.show();
    }

    function copyOcrDetailText() {
        if (!activeRawOcrText) return;
        navigator.clipboard.writeText(activeRawOcrText).then(() => {
            const btn = document.getElementById('btn-copy-ocr');
            btn.innerHTML = `<i class="bi bi-check2 me-1"></i> Tersalin!`;
            btn.classList.replace('btn-outline-primary', 'btn-success');
            setTimeout(() => {
                btn.innerHTML = `<i class="bi bi-clipboard me-1"></i> Salin Teks`;
                btn.classList.replace('btn-success', 'btn-outline-primary');
            }, 2000);
        });
    }

    // FUNGSI MODAL EDIT
    function openEditModal(id, judul, nomorSurat, kategori) {
        document.getElementById('edit_judul').value = judul;
        document.getElementById('edit_nomor_surat').value = nomorSurat;
        document.getElementById('edit_kategori').value = kategori;
        document.getElementById('editArsipForm').action = "{{ url('/arsip-dokumen') }}/" + id;
        
        let editModal = new bootstrap.Modal(document.getElementById('editArsipModal'));
        editModal.show();
    }

    function renderDuplicateWarning(boxEl, dup) {
        if (!dup) {
            boxEl.classList.add('d-none');
            boxEl.innerHTML = '';
            return;
        }
        boxEl.classList.remove('d-none');
        boxEl.innerHTML = `
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terdeteksi Dokumen Serupa (${dup.similarity}% cocok)</div>
            <div>Judul: <strong>${escapeHtml(dup.judul)}</strong> (No: ${escapeHtml(dup.nomor_surat)}) — diarsipkan oleh <strong>${escapeHtml(dup.bidang)}</strong> pada ${escapeHtml(dup.tanggal)}. Pastikan berkas ini bukan unggahan ganda.</div>
        `;
    }

    // OCR OTOMATIS SAAT PILIH FILE DI TAB UPLOAD MANUAL
    document.getElementById('manual_dokumen_pdf').addEventListener('change', async function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const badge = document.getElementById('manual-ocr-badge');
        const dupBox = document.getElementById('manual-duplicate-alert');
        const previewBox = document.getElementById('manual-preview-box');
        const previewArea = document.getElementById('manual_teks_mentah');

        dupBox.classList.add('d-none');
        badge.className = 'alert alert-info py-2 px-3 small mt-2 mb-0';
        badge.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Mengekstraksi teks, kategori & cek duplikasi otomatis...`;

        const formData = new FormData();
        formData.append('files[]', file);

        try {
            const res = await fetch("{{ route('arsip.preview_ocr') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: formData
            });

            const contentType = res.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                badge.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
                badge.textContent = `Respons server bukan JSON (HTTP ${res.status}). Periksa batas upload_max_filesize di PHP/XAMPP.`;
                return;
            }

            const data = await res.json();

            if (!res.ok) {
                badge.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
                badge.textContent = data.message || 'Validasi berkas gagal saat pratinjau OCR.';
                return;
            }

            if (data.status === 'success') {
                document.getElementById('manual_isi_teks_ocr').value = data.teks_terindeks || '';
                document.getElementById('manual_waktu_proses_detik').value = data.waktu_proses_detik || '';
                document.getElementById('manual_konfigurasi_ocr').value = JSON.stringify({
                    pipeline: data.pipeline || 'OpenCV + Tesseract LSTM',
                    confidence: data.confidence_score || 0,
                    pages: data.total_halaman || 1,
                    words: data.jumlah_kata || 0
                });

                const inputNomor = document.getElementById('manual_nomor_surat');
                const inputJudul = document.getElementById('manual_judul');
                const selectKategori = document.getElementById('manual_kategori');

                if (!inputNomor.value && data.saran_metadata && data.saran_metadata.nomor_surat) {
                    inputNomor.value = data.saran_metadata.nomor_surat;
                }
                if (!inputJudul.value) {
                    const autoJudul = (data.saran_metadata && data.saran_metadata.saran_judul)
                        ? data.saran_metadata.saran_judul
                        : extractFallbackTitle(data.teks_mentah);
                    if (autoJudul) inputJudul.value = autoJudul;
                }
                if (!selectKategori.value && data.saran_metadata && data.saran_metadata.saran_kategori) {
                    selectKategori.value = data.saran_metadata.saran_kategori;
                    document.getElementById('manual-auto-cat-badge').classList.remove('d-none');
                }

                renderDuplicateWarning(dupBox, data.duplikat);

                previewArea.value = data.teks_mentah || '(Tidak ada teks terbaca)';
                previewBox.classList.remove('d-none');
                badge.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> OCR selesai (${data.total_halaman} hal, ${data.waktu_proses_detik}s) &bull; Akurasi: <strong>${data.confidence_score}%</strong> (${data.pipeline})`;
            } else {
                badge.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
                badge.textContent = data.message || 'Pratinjau OCR dilewati.';
            }
        } catch (err) {
            badge.className = 'alert alert-warning py-2 px-3 small mt-2 mb-0';
            badge.textContent = 'Gagal terhubung ke pratinjau OCR: ' + err.message;
        }
    });

    // OCR UNTUK HASIL FOTO KAMERA (MODE KAMERA)
    function dataURLtoBlob(dataurl) {
        let arr = dataurl.split(','), mime = arr[0].match(/:(.*?);/)[1],
            bstr = atob(arr[1]), n = bstr.length, u8arr = new Uint8Array(n);
        while (n--) { u8arr[n] = bstr.charCodeAt(n); }
        return new Blob([u8arr], { type: mime });
    }

    async function runCameraOcrPreview() {
        if (imageQueue.length === 0) {
            alert("Ambil minimal 1 foto dokumen terlebih dahulu!");
            return;
        }

        const btnOcr = document.getElementById('btn-cam-ocr');
        const badge = document.getElementById('cam-ocr-badge');
        const dupBox = document.getElementById('cam-duplicate-alert');

        btnOcr.disabled = true;
        dupBox.classList.add('d-none');
        badge.className = 'alert alert-info py-2 px-3 small mb-3';
        badge.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Membaca teks dari ${imageQueue.length} halaman foto...`;

        const formData = new FormData();
        imageQueue.forEach((imgDataUrl, idx) => {
            formData.append('files[]', dataURLtoBlob(imgDataUrl), `scan_hal_${idx + 1}.jpg`);
        });

        try {
            const res = await fetch("{{ route('arsip.preview_ocr') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json'
                },
                body: formData
            });

            const contentType = res.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                badge.className = 'alert alert-warning py-2 px-3 small mb-3';
                badge.textContent = `Respons server bukan JSON (HTTP ${res.status}).`;
                return;
            }

            const data = await res.json();

            if (data.status === 'success') {
                document.getElementById('cam_isi_teks_ocr').value = data.teks_terindeks || '';
                document.getElementById('cam_waktu_proses_detik').value = data.waktu_proses_detik || '';
                document.getElementById('cam_konfigurasi_ocr').value = JSON.stringify({
                    pipeline: data.pipeline || 'OpenCV + Tesseract LSTM',
                    confidence: data.confidence_score || 0,
                    pages: data.total_halaman || 1,
                    words: data.jumlah_kata || 0
                });

                const inputNomor = document.getElementById('cam_nomor_surat');
                const inputJudul = document.getElementById('judul_dokumen');
                const selectKategori = document.getElementById('kategori_dokumen');

                if (!inputNomor.value && data.saran_metadata && data.saran_metadata.nomor_surat) {
                    inputNomor.value = data.saran_metadata.nomor_surat;
                }
                if (!inputJudul.value) {
                    const autoJudul = (data.saran_metadata && data.saran_metadata.saran_judul)
                        ? data.saran_metadata.saran_judul
                        : extractFallbackTitle(data.teks_mentah);
                    if (autoJudul) inputJudul.value = autoJudul;
                }
                if (!selectKategori.value && data.saran_metadata && data.saran_metadata.saran_kategori) {
                    selectKategori.value = data.saran_metadata.saran_kategori;
                    document.getElementById('cam-auto-cat-badge').classList.remove('d-none');
                }

                renderDuplicateWarning(dupBox, data.duplikat);

                document.getElementById('cam_teks_mentah').value = data.teks_mentah || '(Tidak ada teks terbaca)';
                document.getElementById('cam-preview-box').classList.remove('d-none');
                badge.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> OCR selesai (${data.total_halaman} hal, ${data.waktu_proses_detik}s) &bull; Akurasi: <strong>${data.confidence_score}%</strong>`;
            } else {
                badge.className = 'alert alert-warning py-2 px-3 small mb-3';
                badge.textContent = data.message || 'Gagal membaca teks foto.';
            }
        } catch (err) {
            badge.className = 'alert alert-warning py-2 px-3 small mb-3';
            badge.textContent = 'Gagal terhubung ke layanan OCR: ' + err.message;
        } finally {
            btnOcr.disabled = false;
        }
    }

    // FITUR KAMERA WEB CADANGAN
    async function openScanner() {
        try {
            videoStream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                }
            });
            video.srcObject = videoStream;

            const track = videoStream.getVideoTracks()[0];
            if (track && typeof track.getCapabilities === 'function') {
                const caps = track.getCapabilities();
                if (caps.focusMode && caps.focusMode.includes('continuous')) {
                    track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
                }
            }

            scannerOverlay.classList.remove('d-none');
            document.body.style.overflow = 'hidden'; 
        } catch (err) {
            alert("Gagal mengakses kamera web!");
        }
    }

    function closeScanner() {
        if (videoStream) { videoStream.getTracks().forEach(track => track.stop()); videoStream = null; }
        scannerOverlay.classList.add('d-none');
        document.body.style.overflow = 'auto'; 
    }

    function takeSnapshot() {
        if (!videoStream) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        tempImage = canvas.toDataURL('image/jpeg', 0.80);
        closeScanner();
        openCropModal(tempImage, null);
    }

    function updateQueueUI() {
        document.getElementById('page-count').innerText = imageQueue.length;
        let container = document.getElementById('thumbnail-container');
        let emptyPreview = document.getElementById('empty-preview');

        emptyPreview.style.display = imageQueue.length > 0 ? 'none' : 'block';
        container.innerHTML = ""; 
        imageQueue.forEach((imgSrc, index) => {
            container.innerHTML += `
                <div class="col-4">
                    <div class="position-relative shadow-sm border border-secondary rounded-2 p-1 bg-white">
                        <span class="position-absolute top-0 start-0 badge bg-dark m-1" style="font-size:9px;">${index + 1}</span>
                        <img src="${imgSrc}" class="w-100 rounded-1" style="height: 75px; object-fit: cover;">
                        <button type="button" onclick="editQueueImageCrop(${index})" title="Potong / Crop" class="btn btn-primary position-absolute bottom-0 start-0 m-1 rounded-circle d-flex justify-content-center align-items-center" style="width: 24px; height: 24px; padding: 0; font-size: 11px;"><i class="bi bi-crop"></i></button>
                        <button type="button" onclick="removeImage(${index})" title="Hapus" class="btn btn-danger position-absolute top-0 end-0 m-1 rounded-circle d-flex justify-content-center align-items-center" style="width: 22px; height: 22px; padding: 0; font-size: 10px;"><i class="bi bi-x-lg"></i></button>
                    </div>
                </div>`;
        });
    }

    function removeImage(index) { imageQueue.splice(index, 1); updateQueueUI(); }

    // FITUR GENERATE KE PDF & SIMPAN + OCR
    async function generateAndSavePDF() {
        let judul = document.getElementById('judul_dokumen').value;
        let nomorSurat = document.getElementById('cam_nomor_surat').value;
        let kategori = document.getElementById('kategori_dokumen').value;
        let isiTeksOcr = document.getElementById('cam_isi_teks_ocr').value;
        let waktuProses = document.getElementById('cam_waktu_proses_detik').value;
        let konfigurasiOcr = document.getElementById('cam_konfigurasi_ocr').value;

        if(imageQueue.length === 0) { alert("Belum ada dokumen yang di-scan!"); return; }
        if(!judul || !kategori) { alert("Judul dan Kategori wajib diisi!"); return; }
        
        let btn = document.getElementById('btn-save');
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Memproses PDF & OCR...`;
        btn.disabled = true;

        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();

        for (let i = 0; i < imageQueue.length; i++) {
            if (i > 0) pdf.addPage();
            pdf.addImage(imageQueue[i], 'JPEG', 0, 0, pageWidth, pageHeight);
        }

        const csrfToken = getCsrfToken();
        let pdfBlob = pdf.output('blob');
        let formData = new FormData();
        formData.append('dokumen_pdf', pdfBlob, judul.replace(/\s+/g, '_') + '.pdf');
        formData.append('judul', judul);
        formData.append('nomor_surat', nomorSurat);
        formData.append('kategori', kategori);
        formData.append('isi_teks_ocr', isiTeksOcr);
        formData.append('waktu_proses_detik', waktuProses);
        formData.append('konfigurasi_ocr', konfigurasiOcr);
        formData.append('_token', csrfToken); 
        
        try {
            let response = await fetch("{{ route('arsip.store') }}", {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            if(response.ok) {
                alert("Dokumen berhasil diarsipkan dan diindeks dengan OCR!");
                window.location.reload();
            } else if (response.status === 419) {
                alert("Sesi kedaluwarsa (419). Silakan muat ulang halaman lalu coba simpan kembali.");
                btn.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Konversi & Simpan Jadi PDF`;
                btn.disabled = false;
            } else {
                const errData = await response.json().catch(() => ({}));
                alert(errData.message || `Gagal menyimpan dokumen (HTTP ${response.status}).`);
                btn.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Konversi & Simpan Jadi PDF`;
                btn.disabled = false;
            }
        } catch (error) {
            alert("Terjadi kesalahan jaringan: " + error.message);
            btn.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Konversi & Simpan Jadi PDF`;
            btn.disabled = false;
        }
    }
    window.addEventListener('beforeunload', closeScanner);
</script>
@endpush