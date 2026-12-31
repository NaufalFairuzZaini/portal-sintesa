@extends('layouts.app')
@section('title', 'Edit Aset')

@section('content')
    <div class="mb-4">
        <a href="{{ url('/aset') }}" class="text-decoration-none text-secondary fw-semibold">
            <i class="bi bi-arrow-left me-2"></i>Batal & Kembali
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4" style="max-width: 800px;">
        <h4 class="fw-bold mb-4">Edit Data Aset</h4>
        
        <form action="{{ url('/aset/'.$aset->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT') <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Kode Aset</label>
                    <input type="text" name="kode_aset" class="form-control" value="{{ $aset->kode_aset }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Kode NPWP</label>
                    <input type="text" name="kode_npwp" class="form-control" value="{{ $aset->kode_npwp }}">
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-bold">Nama Barang</label>
                    <input type="text" name="nama_barang" class="form-control" value="{{ $aset->nama_barang }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Kategori</label>
                    <select name="kategori_barang" class="form-control" required>
                        <option value="Elektronik" {{ $aset->kategori_barang == 'Elektronik' ? 'selected' : '' }}>Elektronik / IT</option>
                        <option value="Furnitur" {{ $aset->kategori_barang == 'Furnitur' ? 'selected' : '' }}>Furnitur / Meubelair</option>
                        <option value="Kendaraan" {{ $aset->kategori_barang == 'Kendaraan' ? 'selected' : '' }}>Kendaraan Dinas</option>
                        <option value="Lainnya" {{ $aset->kategori_barang == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Kondisi</label>
                    <select name="kondisi" class="form-control">
                        <option value="Baik" {{ $aset->kondisi == 'Baik' ? 'selected' : '' }}>Baik</option>
                        <option value="Rusak Ringan" {{ $aset->kondisi == 'Rusak Ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                        <option value="Rusak Berat" {{ $aset->kondisi == 'Rusak Berat' ? 'selected' : '' }}>Rusak Berat</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Jumlah</label>
                    <input type="number" name="jumlah" class="form-control" value="{{ $aset->jumlah }}" min="1">
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-bold">Ganti Foto Aset (Abaikan jika tidak ingin mengganti)</label>
                    <input type="file" name="gambar_aset" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-primary px-4 fw-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
@endsection