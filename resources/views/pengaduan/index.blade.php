@extends('layouts.app')
@section('title', 'Layanan Pengaduan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold m-0"><i class="bi bi-chat-dots-fill text-primary me-2"></i>Layanan Pengaduan IKM</h3>
        <p class="text-muted small m-0">
            @if(auth()->user()->role === 'ikm')
            Pusat bantuan dan komunikasi dua arah dengan Dinas Perindustrian Kota Semarang.
            @else
            Pusat bantuan dan komunikasi dua arah ({{ $sort === 'terbaru' ? 'Diurutkan berdasarkan waktu terbaru' : 'Diurutkan berdasarkan prioritas SAW' }}).
            @endif
        </p>
    </div>

    @if(auth()->user()->role === 'ikm')
    <button class="btn btn-primary fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#tambahPengaduan">
        <i class="bi bi-plus-lg me-1"></i> Buat Tiket Baru
    </button>
    @else
    <!-- Opsi Pengurutan untuk Superadmin & Admin Bidang -->
    <div class="d-flex align-items-center gap-2 bg-white px-3 py-2 rounded-3 shadow-sm border">
        <span class="small text-muted fw-semibold"><i class="bi bi-sort-down me-1"></i> Urutkan:</span>
        <div class="btn-group btn-group-sm" role="group">
            <a href="{{ url('/pengaduan?sort=saw') }}" class="btn {{ $sort !== 'terbaru' ? 'btn-primary fw-bold' : 'btn-outline-secondary' }}">
                <i class="bi bi-trophy me-1"></i> Skor SAW
            </a>
            <a href="{{ url('/pengaduan?sort=terbaru') }}" class="btn {{ $sort === 'terbaru' ? 'btn-primary fw-bold' : 'btn-outline-secondary' }}">
                <i class="bi bi-clock-history me-1"></i> Tanggal & Waktu
            </a>
        </div>
    </div>
    @endif
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover m-0 align-middle">
            <thead class="table-light">
                <tr>
                    @if(auth()->user()->role !== 'ikm')
                    <th class="ps-4">Peringkat & Skor SAW</th>
                    <th>Topik Pengaduan</th>
                    <th>Rincian Penilaian</th>
                    @else
                    <th class="ps-4">Topik Pengaduan</th>
                    @endif
                    <th>Tujuan Bidang</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengaduans as $index => $tiket)
                <tr>
                    @if(auth()->user()->role !== 'ikm')
                    <td class="ps-4">
                        @if($tiket->status === 'Terbuka')
                        @if($sort !== 'terbaru')
                        <span class="badge bg-dark me-1">#{{ $index + 1 }}</span>
                        @endif
                        @if($tiket->skor_saw >= 0.75)
                        <span class="badge bg-danger rounded-pill px-3">Tinggi ({{ number_format($tiket->skor_saw, 3) }})</span>
                        @elseif($tiket->skor_saw >= 0.50)
                        <span class="badge bg-warning text-dark rounded-pill px-3">Sedang ({{ number_format($tiket->skor_saw, 3) }})</span>
                        @else
                        <span class="badge bg-info text-dark rounded-pill px-3">Rendah ({{ number_format($tiket->skor_saw, 3) }})</span>
                        @endif
                        @else
                        <span class="text-muted small">-</span>
                        @endif
                    </td>
                    <td class="fw-bold text-dark">
                        {{ $tiket->judul_pengaduan }}
                        <div class="small fw-normal text-muted">Oleh: {{ $tiket->user->name ?? '-' }}</div>
                    </td>
                    <td>
                        @if($tiket->nilais->count() > 0)
                        <button type="button" class="btn btn-outline-primary rounded-pill px-2 py-0 fw-semibold" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#detailSawModal{{ $tiket->id }}">
                            <i class="bi bi-eye me-1"></i>Rincian
                        </button>
                        @else
                        <span class="text-muted fst-italic" style="font-size: 0.75rem;">Data lama</span>
                        @endif
                    </td>
                    @else
                    <td class="ps-4 fw-bold text-dark">{{ $tiket->judul_pengaduan }}</td>
                    @endif

                    <td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">{{ $tiket->tujuan_bidang }}</span></td>
                    <td>
                        @if($tiket->status === 'Terbuka')
                        <span class="badge bg-success rounded-pill px-3">Terbuka (Aktif)</span>
                        @else
                        <span class="badge bg-secondary rounded-pill px-3">Selesai</span>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $tiket->created_at->format('d M Y - H:i') }}</td>
                    <td class="text-center">
                        <a href="{{ url('/pengaduan/'.$tiket->id) }}" class="btn btn-sm btn-light border text-primary fw-bold shadow-sm">
                            Buka Chat <i class="bi bi-chevron-right small"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ auth()->user()->role !== 'ikm' ? '7' : '5' }}" class="text-center py-5 text-muted">Belum ada riwayat pengaduan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Rincian Nilai Kriteria AHP-SAW per Tiket (Khusus Superadmin & Admin) -->
@if(auth()->user()->role !== 'ikm')
@foreach($pengaduans as $tiket)
@if($tiket->nilais->count() > 0)
<div class="modal fade" id="detailSawModal{{ $tiket->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold mb-1">Rincian Penilaian Prioritas (AHP-SAW)</h5>
                    <p class="small text-muted mb-0">{{ $tiket->judul_pengaduan }} — <strong>{{ $tiket->user->name ?? '-' }}</strong></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle small mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Kriteria Penilaian</th>
                                <th>Atribut</th>
                                <th class="text-center">Bobot AHP (W)</th>
                                <th>Pilihan Kondisi IKM</th>
                                <th class="text-center">Nilai (X)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kriterias as $k)
                            @php
                            $nObj = $tiket->nilais->firstWhere('kriteria_id', $k->id);
                            $nilaiAngka = $nObj ? $nObj->nilai : 0;
                            $subObj = $k->subKriterias->firstWhere('nilai', $nilaiAngka);
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $k->kode }}</td>
                                <td>{{ $k->nama_kriteria }}</td>
                                <td><span class="badge bg-info text-dark">{{ strtoupper($k->atribut) }}</span></td>
                                <td class="text-center fw-semibold">{{ number_format($k->bobot_ahp, 4) }}</td>
                                <td>{{ $subObj ? $subObj->nama_pilihan : '-' }}</td>
                                <td class="text-center fw-bold text-primary">{{ $nilaiAngka }} / 5</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3 border">
                    <span class="small fw-bold text-secondary">Skor Akhir Preferensi SAW (V<sub>i</sub>):</span>
                    <div>
                        <span class="fs-5 fw-bold text-dark me-2">{{ number_format($tiket->skor_saw, 5) }}</span>
                        @if($tiket->skor_saw >= 0.75)
                        <span class="badge bg-danger rounded-pill px-3">Prioritas Tinggi</span>
                        @elseif($tiket->skor_saw >= 0.50)
                        <span class="badge bg-warning text-dark rounded-pill px-3">Prioritas Sedang</span>
                        @else
                        <span class="badge bg-info text-dark rounded-pill px-3">Prioritas Rendah</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endforeach
@endif

<!-- Modal Buat Tiket Baru (Khusus Pelaku IKM) -->
@if(auth()->user()->role === 'ikm')
<div class="modal fade" id="tambahPengaduan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom-0 px-4 pt-4">
                <h5 class="modal-title fw-bold">Tulis Pengaduan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ url('/pengaduan/store') }}" method="POST">
                @csrf
                <div class="modal-body px-4 pb-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Judul/Topik Masalah</label>
                        <input type="text" name="judul_pengaduan" class="form-control" placeholder="Contoh: Kesulitan mendaftar SIINas" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tujuan Bidang</label>
                        <select name="tujuan_bidang" class="form-select" required>
                            <option value="" disabled selected>-- Pilih Bidang Terkait --</option>
                            <option value="Ilmate">Bidang Ilmate</option>
                            <option value="AI">Bidang Agro Industri (AI)</option>
                            <option value="IAHH">Bidang IAHH</option>
                            <option value="IKT">Bidang IKT</option>
                        </select>
                    </div>

                    @foreach($kriterias as $kriteria)
                    @if($kriteria->subKriterias->count() > 0)
                    <div class="mb-3">
                        <label class="form-label small fw-bold">{{ $kriteria->nama_kriteria }}</label>
                        <select name="nilai_kriteria[{{ $kriteria->id }}]" class="form-select" required>
                            <option value="" disabled selected>-- Pilih Kondisi {{ $kriteria->nama_kriteria }} --</option>
                            @foreach($kriteria->subKriterias as $sub)
                            <option value="{{ $sub->nilai }}">{{ $sub->nama_pilihan }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    @endforeach

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Pesan Pertama Anda</label>
                        <textarea name="pesan_pertama" class="form-control" rows="4" placeholder="Jelaskan kendala Anda secara detail..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2"><i class="bi bi-send-fill me-2"></i> Kirim Pengaduan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection