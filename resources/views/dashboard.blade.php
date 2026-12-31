@extends('layouts.app')
@section('title', 'Dashboard Sistem Terpadu')

@section('content')
<style>
    .clickable-card {
        text-decoration: none;
        /* Menghilangkan garis bawah link */
        display: block;
        color: inherit;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .clickable-card:hover {
        transform: translateY(-7px);
        /* Animasi naik sedikit saat disentuh mouse */
        box-shadow: 0 15px 25px rgba(0, 0, 0, 0.1) !important;
    }
</style>

<h3 class="mb-4 fw-bold">Dashboard Statistik</h3>

<h6 class="fw-bold mb-3 text-secondary text-uppercase" style="letter-spacing: 1px;">
    <i class="bi bi-chat-dots-fill text-danger me-2"></i>Tiket Pengaduan Terbaru
</h6>
<div class="card border-0 shadow-sm rounded-4 mb-5 overflow-hidden border-start border-4 border-primary">
    <div class="table-responsive">
        <table class="table table-hover m-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Topik Pengaduan</th>
                    <th>Pengirim (IKM)</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengaduans as $tiket)
                <tr>
                    <td class="ps-4 fw-bold text-dark">{{ $tiket->judul_pengaduan }}</td>
                    <td>
                        <div class="small fw-semibold text-primary">{{ $tiket->user->name ?? 'Pengguna Dihapus' }}</div>
                        @if(auth()->user()->role === 'superadmin')
                        <div class="small text-muted" style="font-size: 0.7rem;">Tujuan: Bidang {{ $tiket->tujuan_bidang }}</div>
                        @endif
                    </td>
                    <td>
                        @if($tiket->status === 'Terbuka')
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small">Terbuka (Aktif)</span>
                        @else
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">Selesai</span>
                        @endif
                    </td>
                    <td><small class="text-muted">{{ $tiket->created_at->diffForHumans() }}</small></td>
                    <td class="text-center">
                        <a href="{{ url('/pengaduan/'.$tiket->id) }}" class="btn btn-sm btn-primary fw-bold shadow-sm rounded-pill px-3">
                            Balas Chat <i class="bi bi-reply-fill ms-1"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        <i class="bi bi-emoji-smile fs-4 d-block mb-2 text-success"></i>
                        Luar biasa! Saat ini tidak ada tiket pengaduan untuk Bidang Anda.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(count($pengaduans) > 0)
    <div class="card-footer bg-white border-top-0 text-center py-3">
        <a href="{{ url('/pengaduan') }}" class="text-decoration-none fw-bold small text-primary">Lihat Semua Tiket Pengaduan <i class="bi bi-arrow-right"></i></a>
    </div>
    @endif
</div>

<h6 class="fw-bold mb-3 text-secondary text-uppercase" style="letter-spacing: 1px;">
    <i class="bi bi-telegram text-primary me-2"></i>Modul TeleBulk
</h6>
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <a href="{{ url('/telebulk') }}" class="card p-4 border-0 shadow-sm rounded-4 clickable-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Total Broadcast</small>
                    <h2 class="fw-bold m-0 mt-1">{{ $total_pesan }}</h2>
                </div>
                <div class="fs-1 text-primary opacity-25"><i class="bi bi-send-fill"></i></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ url('/telebulk') }}" class="card p-4 border-0 shadow-sm rounded-4 clickable-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Pesan Sukses</small>
                    <h2 class="fw-bold m-0 mt-1 text-success">{{ $total_sukses }}</h2>
                </div>
                <div class="fs-1 text-success opacity-25"><i class="bi bi-check-circle-fill"></i></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ url('/telebulk') }}" class="card p-4 border-0 shadow-sm rounded-4 clickable-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Pesan Gagal</small>
                    <h2 class="fw-bold m-0 mt-1 text-danger">{{ $total_gagal }}</h2>
                </div>
                <div class="fs-1 text-danger opacity-25"><i class="bi bi-x-circle-fill"></i></div>
            </div>
        </a>
    </div>
</div>

<h6 class="fw-bold mb-3 text-secondary text-uppercase" style="letter-spacing: 1px;">
    <i class="bi bi-box-seam-fill text-primary me-2"></i>Modul Aset Barang
</h6>
<div class="row g-4">
    <div class="col-md-4">
        <a href="{{ url('/aset') }}" class="card p-4 border-0 shadow-sm rounded-4 clickable-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Total Aset Fisik</small>
                    <h2 class="fw-bold m-0 mt-1 text-primary">{{ $total_aset }}</h2>
                </div>
                <div class="fs-1 text-primary opacity-25"><i class="bi bi-boxes"></i></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ url('/aset') }}" class="card p-4 border-0 shadow-sm rounded-4 clickable-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Kondisi Baik</small>
                    <h2 class="fw-bold m-0 mt-1 text-success">{{ $aset_baik }}</h2>
                </div>
                <div class="fs-1 text-success opacity-25"><i class="bi bi-shield-check"></i></div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="{{ url('/aset') }}" class="card p-4 border-0 shadow-sm rounded-4 clickable-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted fw-semibold">Perlu Perbaikan</small>
                    <h2 class="fw-bold m-0 mt-1 text-warning">{{ $aset_rusak }}</h2>
                </div>
                <div class="fs-1 text-warning opacity-25"><i class="bi bi-tools"></i></div>
            </div>
        </a>
    </div>
</div>
@endsection