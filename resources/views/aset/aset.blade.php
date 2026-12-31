@extends('layouts.app')

@section('title', 'Manajemen Aset Barang')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold m-0">Modul Aset Barang</h3>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-4"><i class="bi bi-plus-circle text-primary me-2"></i>Tambah Aset Baru</h5>
                
                <form action="{{ url('/aset/store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Kode Aset (Unik)</label>
                        <input type="text" name="kode_aset" class="form-control" required placeholder="Contoh: INV-2026-001">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Kode NPWP</label>
                        <input type="text" name="kode_npwp" class="form-control" placeholder="Opsional">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Nama Barang</label>
                        <input type="text" name="nama_barang" class="form-control" required placeholder="Misal: Printer Epson L3110">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Kategori</label>
                        <select name="kategori_barang" class="form-select border-0 bg-light" required>
                            <option value="" selected disabled>-- Pilih Kategori --</option>
                            <option value="Elektronik">Elektronik / IT</option>
                            <option value="Furnitur">Furnitur / Meubelair</option>
                            <option value="Kendaraan">Kendaraan Dinas</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-secondary">Foto Aset</label>
                        <input type="file" name="gambar_aset" class="form-control" accept="image/*">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Simpan Aset</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-0 overflow-hidden">
                <div class="card-header bg-white py-3">
                    <i class="bi bi-table text-primary me-2"></i> Daftar Aset Terdaftar
                </div>
                <div class="table-responsive" style="max-height: 600px;">
                    <table class="table table-hover m-0 align-middle">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th class="ps-4">Gambar</th>
                                <th>Informasi Barang</th>
                                <th>Kategori</th>
                                <th>Kondisi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($asets as $aset)
                            <tr>
                                <td class="ps-4">
                                    @if($aset->gambar_aset)
                                        <img src="{{ asset('storage/' . $aset->gambar_aset) }}" alt="Aset" style="width: 55px; height: 55px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                                    @else
                                        <div style="width: 55px; height: 55px; background: #f8f9fa; border-radius: 8px; display:flex; align-items:center; justify-content:center; border: 1px dashed #ccc;">
                                            <i class="bi bi-image text-muted fs-4"></i>
                                        </div>
                                    @endif
                                </td>
                                
                                <td>
                                    <div class="fw-bold text-dark">{{ $aset->nama_barang }}</div>
                                    <div class="small text-muted"><i class="bi bi-upc-scan me-1"></i>{{ $aset->kode_aset }}</div>
                                    @if($aset->kode_npwp)
                                        <div class="small text-primary" style="font-size: 0.75rem;">NPWP: {{ $aset->kode_npwp }}</div>
                                    @endif
                                </td>
                                
                                <td>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1">{{ $aset->kategori_barang }}</span>
                                </td>
                                
                                <td>
                                    @if($aset->kondisi == 'Baik')
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><i class="bi bi-check-circle me-1"></i>{{ $aset->kondisi }}</span>
                                    @else
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">{{ $aset->kondisi }}</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-box-seam fs-1 d-block mb-2 opacity-50"></i>
                                    Belum ada data aset yang ditambahkan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setTimeout(function() {
            let alertElement = document.querySelector('.alert');
            if(alertElement) {
                let bsAlert = new bootstrap.Alert(alertElement);
                bsAlert.close();
            }
        }, 4000); // Alert akan hilang dalam 4 detik
    </script>
    @endpush
@endsection