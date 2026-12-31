@extends('layouts.app')
@section('title', 'Tambah Aset Baru')

@section('content')
    <div class="mb-4">
        <a href="{{ url('/aset') }}" class="text-decoration-none text-secondary fw-semibold">
            <i class="bi bi-arrow-left me-2"></i>Kembali ke Daftar Aset
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4" style="max-width: 800px;">
        <h4 class="fw-bold mb-4">Input Data Aset Baru</h4>
        
        <form action="{{ url('/aset/store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Kode Aset (Unik)</label>
                    <input type="text" name="kode_aset" class="form-control" required placeholder="Contoh: INV-2026-001">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Kode NPWP</label>
                    <input type="text" name="kode_npwp" class="form-control" placeholder="Opsional">
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-bold">Nama Barang</label>
                    <input type="text" name="nama_barang" class="form-control" required placeholder="Misal: Printer Epson L3110">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Kategori</label>
                    <select name="kategori_barang" class="form-control" required>
                        <option value="" selected disabled>-- Pilih Kategori --</option>
                        <option value="Elektronik">Elektronik / IT</option>
                        <option value="Furnitur">Furnitur / Meubelair</option>
                        <option value="Kendaraan">Kendaraan Dinas</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Kondisi</label>
                    <select name="kondisi" class="form-control">
                        <option value="Baik">Baik</option>
                        <option value="Rusak Ringan">Rusak Ringan</option>
                        <option value="Rusak Berat">Rusak Berat</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Jumlah</label>
                    <input type="number" name="jumlah" class="form-control" value="1" min="1">
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-bold">Foto Aset</label>
                    <input type="file" name="gambar_aset" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-primary px-4 fw-bold">Simpan Aset</button>
            </div>
        </form>
    </div>
@endsection