@extends('layouts.app')
@section('title', 'Generator E-Surat')

@section('content')
    <div class="mb-4">
        <h3 class="fw-bold m-0"><i class="bi bi-file-earmark-word text-primary me-2"></i>E-Surat Generator</h3>
        <p class="text-muted small">Buat surat resmi otomatis dari template Microsoft Word.</p>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-3">Template Tersedia</h6>
                
                <div class="p-3 border rounded-3 border-primary bg-primary bg-opacity-10 mb-3 d-flex align-items-center gap-3">
                    <i class="bi bi-file-word fs-1 text-primary"></i>
                    <div>
                        <h6 class="fw-bold m-0 text-primary">Undangan IKM</h6>
                        <small class="text-muted">Template standar Disperin</small>
                    </div>
                </div>

                <div class="p-3 border rounded-3 bg-light d-flex align-items-center gap-3 opacity-50">
                    <i class="bi bi-file-word fs-1 text-secondary"></i>
                    <div>
                        <h6 class="fw-bold m-0">Surat Tugas (Segera)</h6>
                        <small class="text-muted">Dalam pengembangan</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4">Isi Data Surat (Undangan IKM)</h5>
                
                <form action="{{ url('/e-surat/generate') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kop: Tanggal Surat</label>
                            <input type="text" name="tanggal_surat" class="form-control" placeholder="Semarang, 14 Mei 2026" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kop: Nomor Surat</label>
                            <input type="text" name="nomor_surat" class="form-control" placeholder="005/123/DISPERIN/2026" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Sifat Surat</label>
                            <input type="text" name="sifat_surat" class="form-control" value="Penting" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Hal (Perihal)</label>
                            <input type="text" name="hal" class="form-control" placeholder="Undangan Sosialisasi SIINas" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Tujuan Surat (Kepada Yth.)</label>
                            <input type="text" name="tujuan_surat" class="form-control" placeholder="Pimpinan Perusahaan IKM se-Kota Semarang" required>
                        </div>

                        <hr class="my-4">
                        <h6 class="fw-bold">Detail Acara</h6>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Hari</label>
                            <input type="text" name="hari" class="form-control" placeholder="Senin" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Tanggal Acara</label>
                            <input type="text" name="tanggal" class="form-control" placeholder="20 Mei 2026" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Waktu</label>
                            <input type="text" name="waktu" class="form-control" placeholder="08.00 WIB - Selesai" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Tempat</label>
                            <input type="text" name="tempat" class="form-control" placeholder="Ruang Rapat Lt. 4, Dinas Perindustrian" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Nama Acara</label>
                            <input type="text" name="acara" class="form-control" placeholder="Pemantauan Kepatuhan SIINas" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Keterangan / Bawaan</label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Membawa stempel perusahaan dan fotokopi NIB" required>
                        </div>
                    </div>
                    
                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                            <i class="bi bi-file-earmark-arrow-down me-2"></i> Generate & Download Word
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection