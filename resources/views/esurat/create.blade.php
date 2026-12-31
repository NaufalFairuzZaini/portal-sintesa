@extends('layouts.app')
@section('title', 'Upload Template Surat')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold mb-1"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload Template Surat Baru</h3>
    <p class="text-muted small">Tambahkan template surat format Word (.docx) agar bisa digunakan oleh semua orang.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-light">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-info-circle me-2"></i>Cara Membuat Template</h5>
            <p class="text-muted small mb-4">Sebelum mengupload, pastikan file Microsoft Word (.docx) Anda sudah diatur menggunakan format variabel otomatis agar sistem bisa membacanya.</p>
            
            <div class="d-flex mb-3">
                <div class="me-3">
                    <span class="badge bg-primary rounded-circle p-2 px-3 fs-6">1</span>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Buka Microsoft Word</h6>
                    <p class="text-muted small">Buka contoh file surat Anda yang sudah rapi (lengkap dengan kop surat, tabel, dan tanda tangan) di MS Word.</p>
                </div>
            </div>

            <div class="d-flex mb-3">
                <div class="me-3">
                    <span class="badge bg-primary rounded-circle p-2 px-3 fs-6">2</span>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Ganti Kata Menjadi Kode Variabel</h6>
                    <p class="text-muted small mb-2">Ganti teks yang akan sering diubah-ubah dengan kode menggunakan tanda kurung kurawal <code>${nama_variabel}</code>. Hindari penggunaan spasi di dalam kurung kurawal.</p>
                    
                    <div class="bg-white p-3 rounded-3 border border-dashed">
                        <span class="fw-bold small text-dark d-block mb-1">Contoh Penulisan di Word:</span>
                        <ul class="small text-muted mb-0 ps-3">
                            <li>Nomor : <b>${nomor_surat}</b></li>
                            <li>Sifat : <b>${sifat_surat}</b></li>
                            <li>Tanggal : <b>${tanggal_surat}</b></li>
                            <li>Hari : <b>${hari}</b></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="d-flex">
                <div class="me-3">
                    <span class="badge bg-primary rounded-circle p-2 px-3 fs-6">3</span>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Simpan dan Upload</h6>
                    <p class="text-muted small mb-0">Simpan file tersebut dalam format <b>.docx</b> (jangan PDF), lalu upload pada form di sebelah kanan.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold mb-3">Form Upload Template</h6>

            @if ($errors->any())
                <div class="alert alert-danger pb-0 small rounded-3">
                    <ul class="mb-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger small rounded-3">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                </div>
            @endif
            <form action="{{ route('template.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Template</label>
                    <input type="text" name="nama_template" class="form-control" placeholder="Cth: Surat Undangan Sosialisasi" required value="{{ old('nama_template') }}">
                    <small class="text-muted" style="font-size: 11px;">Nama ini akan muncul di daftar pilihan surat.</small>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Upload File .docx</label>
                    <input type="file" name="file_word" class="form-control border-primary" accept=".docx" required>
                </div>

                <div class="mt-4 text-end">
                    <a href="{{ route('esurat.index') }}" class="btn btn-light px-4 rounded-pill me-2">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-bold rounded-pill shadow-sm">
                        <i class="bi bi-cloud-upload me-1"></i> Upload Template
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection