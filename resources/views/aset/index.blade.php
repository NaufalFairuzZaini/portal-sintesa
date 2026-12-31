@extends('layouts.app')
@section('title', 'Manajemen Aset')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold m-0">Daftar Aset Barang</h3>
        <a href="{{ url('/aset/create') }}" class="btn btn-primary fw-bold">
            <i class="bi bi-plus-lg me-2"></i>Tambah Aset
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover m-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Gambar</th>
                        <th>Informasi Barang</th>
                        <th>Kategori</th>
                        <th>Kondisi</th>
                        <th class="text-center">Aksi</th>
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
                        <td><span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1">{{ $aset->kategori_barang }}</span></td>
                        <td>
                            @if($aset->kondisi == 'Baik')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">{{ $aset->kondisi }}</span>
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">{{ $aset->kondisi }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group shadow-sm">
                                <a href="{{ url('/aset/'.$aset->id.'/edit') }}" class="btn btn-sm btn-light border text-primary" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form action="{{ url('/aset/'.$aset->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus aset ini secara permanen?');" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada data aset.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection