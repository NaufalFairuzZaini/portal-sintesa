@extends('layouts.app')
@section('title', 'Pengaturan Kriteria & Bobot AHP')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold m-0"><i class="bi bi-sliders text-primary me-2"></i>Konfigurasi Kriteria & Pembobotan AHP</h3>
    <p class="text-muted small">Atur kriteria penilaian pengaduan IKM dan hitung bobot prioritas menggunakan Analytical Hierarchy Process (AHP).</p>
</div>

@if(session('success'))
    <div class="alert alert-success border-0 shadow-sm rounded-3">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger border-0 shadow-sm rounded-3">{{ session('error') }}</div>
@endif

<div class="row g-4 mb-4">
    <!-- Form Tambah Kriteria -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-1"></i> Tambah Kriteria Baru</h6>
                <form action="{{ route('ahp.kriteria.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kode Kriteria</label>
                        <input type="text" name="kode" class="form-control" placeholder="Contoh: C1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Kriteria</label>
                        <input type="text" name="nama_kriteria" class="form-control" placeholder="Contoh: Tingkat Urgensi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Jenis Atribut (SAW)</label>
                        <select name="atribut" class="form-select" required>
                            <option value="benefit">Benefit (Semakin besar semakin prioritas)</option>
                            <option value="cost">Cost (Semakin kecil semakin prioritas)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Simpan Kriteria</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Kriteria & Bobot Hasil AHP -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-list-check text-primary me-1"></i> Daftar Kriteria & Bobot AHP Aktif</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Kriteria</th>
                                <th>Atribut</th>
                                <th>Bobot AHP</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($kriterias as $k)
                            <tr>
                                <td class="fw-bold">{{ $k->kode }}</td>
                                <td>{{ $k->nama_kriteria }}</td>
                                <td>
                                    <span class="badge {{ $k->atribut === 'benefit' ? 'bg-info text-dark' : 'bg-warning text-dark' }}">
                                        {{ strtoupper($k->atribut) }}
                                    </span>
                                </td>
                                <td class="fw-bold text-primary">{{ number_format($k->bobot_ahp, 4) }} ({{ round($k->bobot_ahp * 100, 1) }}%)</td>
                                <td class="text-center">
                                    <form action="{{ route('ahp.kriteria.destroy', $k->id) }}" method="POST" onsubmit="return confirm('Hapus kriteria ini?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kriteria.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pengaturan Sub-Kriteria (Pilihan Dropdown IKM) -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-ui-checks-grid text-primary me-1"></i> Pilihan Skala Penilaian (Dropdown Form Pengaduan IKM)</h6>
        <form action="{{ route('ahp.sub.store') }}" method="POST" class="row g-2 mb-4">
            @csrf
            <div class="col-md-3">
                <select name="kriteria_id" class="form-select" required>
                    <option value="" disabled selected>-- Pilih Kriteria --</option>
                    @foreach($kriterias as $k)
                        <option value="{{ $k->id }}">{{ $k->kode }} - {{ $k->nama_kriteria }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <input type="text" name="nama_pilihan" class="form-control" placeholder="Keterangan pilihan (Misal: Produksi Berhenti Total)" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="nilai" class="form-control" min="1" max="10" placeholder="Bobot Nilai (1-5)" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100 fw-bold">+ Tambah Opsi</button>
            </div>
        </form>

        <div class="row g-3">
            @foreach($kriterias as $k)
            <div class="col-md-6">
                <div class="border rounded-3 p-3 bg-light">
                    <div class="fw-bold small text-primary mb-2">{{ $k->kode }} - {{ $k->nama_kriteria }}</div>
                    <ul class="list-group list-group-flush small">
                        @forelse($k->subKriterias as $sub)
                        <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-1">
                            <span>{{ $sub->nama_pilihan }} <span class="badge bg-secondary ms-1">Nilai: {{ $sub->nilai }}</span></span>
                            <form action="{{ route('ahp.sub.destroy', $sub->id) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-link text-danger p-0 small"><i class="bi bi-x-circle"></i></button>
                            </form>
                        </li>
                        @empty
                        <li class="text-muted fst-italic">Belum ada opsi pilihan.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Matriks Perbandingan Berpasangan Saaty -->
@if($kriterias->count() >= 2)
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-1"><i class="bi bi-table text-primary me-1"></i> Matriks Perbandingan Berpasangan (Skala Saaty 1 - 9)</h6>
        <p class="text-muted small mb-3">Isi perbandingan tingkat kepentingan baris terhadap kolom (nilai kebalikan di bawah diagonal otomatis dihitung sistem).</p>

        <form action="{{ route('ahp.hitung') }}" method="POST">
            @csrf
            <div class="table-responsive">
                <table class="table table-bordered align-middle text-center small">
                    <thead class="table-light">
                        <tr>
                            <th>Kriteria</th>
                            @foreach($kriterias as $kCol)
                                <th>{{ $kCol->kode }} ({{ $kCol->nama_kriteria }})</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($kriterias as $i => $kRow)
                        <tr>
                            <th class="table-light text-start">{{ $kRow->kode }} ({{ $kRow->nama_kriteria }})</th>
                            @foreach($kriterias as $j => $kCol)
                                <td>
                                    @if($i === $j)
                                        <span class="fw-bold text-muted">1</span>
                                    @elseif($i < $j)
                                        @php
                                            $val = $nilaiMatriks[$kRow->id][$kCol->id] ?? 1;
                                        @endphp
                                        <select name="perbandingan[{{ $kRow->id }}][{{ $kCol->id }}]" class="form-select form-select-sm">
                                            <option value="1" {{ $val == 1 ? 'selected' : '' }}>1 - Sama penting</option>
                                            <option value="2" {{ $val == 2 ? 'selected' : '' }}>2 - Mendekati sedikit lebih penting</option>
                                            <option value="3" {{ $val == 3 ? 'selected' : '' }}>3 - Sedikit lebih penting</option>
                                            <option value="4" {{ $val == 4 ? 'selected' : '' }}>4 - Mendekati lebih penting</option>
                                            <option value="5" {{ $val == 5 ? 'selected' : '' }}>5 - Lebih penting</option>
                                            <option value="6" {{ $val == 6 ? 'selected' : '' }}>6 - Mendekati sangat penting</option>
                                            <option value="7" {{ $val == 7 ? 'selected' : '' }}>7 - Sangat penting</option>
                                            <option value="8" {{ $val == 8 ? 'selected' : '' }}>8 - Mendekati mutlak</option>
                                            <option value="9" {{ $val == 9 ? 'selected' : '' }}>9 - Mutlak lebih penting</option>
                                            <option value="0.5" {{ $val == 0.5 ? 'selected' : '' }}>1/2 (0.5) - Kebalikan 2</option>
                                            <option value="0.3333" {{ round($val, 2) == 0.33 ? 'selected' : '' }}>1/3 (0.33) - Kebalikan 3</option>
                                            <option value="0.2" {{ $val == 0.2 ? 'selected' : '' }}>1/5 (0.2) - Kebalikan 5</option>
                                            <option value="0.1429" {{ round($val, 2) == 0.14 ? 'selected' : '' }}>1/7 (0.14) - Kebalikan 7</option>
                                            <option value="0.1111" {{ round($val, 2) == 0.11 ? 'selected' : '' }}>1/9 (0.11) - Kebalikan 9</option>
                                        </select>
                                    @else
                                        <span class="text-muted fst-italic">Otomatis (1/x)</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary fw-bold px-4 mt-2">
                <i class="bi bi-calculator me-1"></i> Hitung Bobot AHP & Validasi CR
            </button>
        </form>
    </div>
</div>
@endif
@endsection