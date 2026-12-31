@extends('layouts.app')
@section('title', 'Generator E-Surat')

@section('content')
    <div class="mb-4">
        <h3 class="fw-bold m-0"><i class="bi bi-file-earmark-word text-primary me-2"></i>E-Surat Generator</h3>
        <p class="text-muted small">Pilih template, isi form yang muncul, lalu generate surat otomatis.</p>
    </div>

    <div class="row">
        <!-- KOLOM KIRI (DAFTAR TEMPLATE) -->
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h6 class="fw-bold m-0 text-primary">Template Tersedia</h6>
                    <!-- Tombol Tambah -->
                    <a href="{{ route('template.create') }}" class="btn btn-primary btn-sm rounded-pill px-3">
                        <i class="bi bi-plus-lg"></i> Tambah
                    </a>
                </div>
                
                <div class="template-list">
                    @foreach($templates as $template)
                        <div class="card mb-3 p-3 border-0 shadow-sm rounded-3 bg-light bg-opacity-50" style="cursor: pointer; transition: 0.2s;" onclick="loadForm({{ $template->id }})">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="text-primary border border-primary border-opacity-25 bg-white rounded-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <span class="fw-bold fs-5">W</span>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold m-0 text-dark" style="font-size: 14px;">{{ $template->nama_template }}</h6>
                                        <small class="text-muted" style="font-size: 12px;">Template Otomatis</small>
                                    </div>
                                </div>
                                
                                <!-- === LOGIKA TOMBOL (HAPUS vs EDIT) === -->
                                @if(auth()->check() && auth()->user()->role === 'superadmin')
                                    <!-- Jika SUPERADMIN: Muncul Tombol Hapus (Merah) -->
                                    <form action="{{ route('template.destroy', $template->id) }}" method="POST" onclick="event.stopPropagation();" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger p-0 m-0" title="Hapus Template" onclick="return confirm('Yakin ingin menghapus template ini permanen?')">
                                            <i class="bi bi-trash fs-5"></i>
                                        </button>
                                    </form>
                                @else
                                    <!-- Jika ADMIN BIASA: Muncul Tombol Edit (Biru) yang memanggil Modal -->
                                    <button type="button" class="btn btn-link text-primary p-0 m-0" title="Edit Template" onclick="event.stopPropagation(); openEditModal({{ $template->id }}, '{{ addslashes($template->nama_template) }}');">
                                        <i class="bi bi-pencil-square fs-5"></i>
                                    </button>
                                @endif
                                <!-- ===================================== -->

                            </div>
                        </div>
                    @endforeach

                    @if($templates->isEmpty())
                        <div class="text-center text-muted mt-4">
                            <small>Belum ada template surat.</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN (AREA FORM DINAMIS) -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100" style="min-height: 400px;" id="form-container">
                <!-- Tampilan Default Sebelum Template Diklik -->
                <div class="text-center text-muted my-auto">
                    <h5 class="text-dark mb-4 fw-bold">Pengisian Data Surat</h5>
                    <i class="bi bi-hand-index fs-1 text-secondary"></i>
                    <p class="mt-3">Silakan pilih template di sebelah kiri untuk mulai mengisi data.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT TEMPLATE -->
    <div class="modal fade" id="editTemplateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold text-primary"><i class="bi bi-pencil-square me-2"></i>Edit Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <!-- Form akan diisi action-nya via Javascript -->
                <form id="editTemplateForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nama Template</label>
                            <input type="text" name="nama_template" id="edit_nama_template" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Ganti File Word (.docx)</label>
                            <input type="file" name="file_word" class="form-control" accept=".docx">
                            <small class="text-danger d-block mt-1">*Opsional. Kosongkan jika tidak ingin mengganti isi template file.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0">
                        <button type="button" class="btn btn-secondary px-4 rounded-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 rounded-3">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT UNTUK MERAPIKAN LABEL & MEMUNCULKAN FORM -->
    <script>
        // Fungsi cerdas untuk merapikan teks label
        function formatLabel(text) {
            let spaced = text.replace(/_/g, ' '); 
            return spaced.replace(/\b\w/g, char => char.toUpperCase()); 
        }

        // Fungsi memunculkan form di sebelah kanan
        function loadForm(id) {
            fetch(`/e-surat/get-template/${id}`)
                .then(response => response.json())
                .then(data => {
                    let html = `
                        <h5 class="fw-bold mb-4">Pengisian Data Surat</h5>
                        <form action="{{ route('esurat.generate') }}" method="POST">
                            @csrf
                            <input type="hidden" name="template_id" value="${data.id}">
                            <div class="row g-3">
                    `;
                    
                    if(data.variabel && data.variabel.length > 0) {
                        data.variabel.forEach(v => {
                            let cleanLabel = formatLabel(v); 
                            html += `
                                <div class="col-md-6 mb-2">
                                    <label class="form-label small fw-bold text-dark">${cleanLabel}</label>
                                    <input type="text" name="var_${v}" class="form-control" placeholder="Ketik ${cleanLabel}..." required>
                                </div>
                            `;
                        });
                    } else {
                        html += `<div class="col-12"><div class="alert alert-warning small">Tidak ada variabel format \${...} yang ditemukan dalam dokumen ini.</div></div>`;
                    }

                    html += `
                            </div>
                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-primary px-4 fw-bold rounded-3 py-2">
                                    <i class="bi bi-file-earmark-arrow-down me-2"></i> Generate & Download
                                </button>
                            </div>
                        </form>
                    `;
                    document.getElementById('form-container').innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Gagal memuat form template.');
                });
        }

        // Fungsi memunculkan Modal Edit
        function openEditModal(id, nama_template) {
            // 1. Set URL action form supaya mengarah ke ID yang benar (sesuai rute di web.php)
            let form = document.getElementById('editTemplateForm');
            form.action = "/template-surat/" + id;
            
            // 2. Isi nilai input nama template
            document.getElementById('edit_nama_template').value = nama_template;
            
            // 3. Tampilkan Modal Bootstrap
            let editModal = new bootstrap.Modal(document.getElementById('editTemplateModal'));
            editModal.show();
        }
    </script>
@endsection