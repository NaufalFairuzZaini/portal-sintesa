@extends('layouts.app')
@section('title', 'Jadwal Acara Pro')

@section('content')
    <div class="mb-4">
        <h3 class="fw-bold mb-1"><i class="bi bi-calendar3 text-primary me-2"></i>Sistem Pengelola Jadwal</h3>
        <p class="text-muted small">Kelola tampilan agenda acara dinas melalui integrasi Google Sheets ataupun upload file mandiri (.csv / .xlsx).</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 rounded-3 shadow-sm mb-4"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 rounded-3 shadow-sm mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}</div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-link-45deg text-primary me-1"></i> Opsi A: Tautkan Google Spreadsheet</h6>
                <form action="{{ route('jadwal.simpan.link') }}" method="POST">
                    @csrf
                    <div class="input-group">
                        <input type="url" name="link" class="form-control form-control-sm bg-light" placeholder="Paste link Google Sheet publik di sini..." required>
                        <button type="submit" class="btn btn-sm btn-primary px-3 fw-bold">Tampilkan Layar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-file-earmark-excel text-success me-1"></i> Opsi B: Upload File Jadwal Lokal (.csv / .xlsx)</h6>
                <form action="{{ route('jadwal.upload.file') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="input-group">
                        <input type="file" name="file_jadwal" class="form-control form-control-sm bg-light" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" required>
                        <button type="submit" class="btn btn-sm btn-dark px-3 fw-bold">Upload Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($source === 'google')
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white" style="height: 65vh;">
            <iframe src="{{ $embedLink }}" width="100%" height="100%" frameborder="0" style="border: none;" allowfullscreen></iframe>
        </div>
    @elseif($source === 'file')
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="table-responsive">
                <table class="table table-hover table-bordered m-0 align-middle">
                    <thead class="table-dark text-center align-middle" style="font-size: 0.85rem; font-weight: 600; letter-spacing: 0.5px;">
                        <tr>
                            <th class="py-3 px-2">Tgl Kegiatan</th>
                            <th class="py-3 px-2">Jam</th>
                            <th class="py-3 px-2">Tgl Booking</th>
                            <th class="py-3 px-2">Tempat Kegiatan</th>
                            <th class="py-3 px-2">Nama Kegiatan</th>
                            <th class="py-3 px-2">Bidang Penyelenggara</th>
                            <th class="py-3 px-2">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody style="font-size: 0.85rem;">
                        @foreach($events as $event)
                            <tr>
                                <td class="px-3 text-center fw-bold text-dark" style="white-space: nowrap;">{{ $event->tgl_kegiatan }}</td>
                                <td class="px-3 text-center text-danger fw-bold font-monospace" style="white-space: nowrap;">{{ $event->jam }}</td>
                                <td class="px-3 text-center text-muted" style="white-space: nowrap;">{{ $event->tgl_booking }}</td>
                                <td class="px-3 fw-semibold text-secondary"><i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $event->tempat_kegiatan }}</td>
                                <td class="px-3 fw-bold text-dark">{{ $event->nama_kegiatan }}</td>
                                <td class="px-3 text-center text-primary fw-medium">{{ $event->bidang_penyelenggara }}</td>
                                <td class="px-3 text-muted small">{{ $event->keterangan }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
            <i class="bi bi-calendar-x text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
            <h5 class="mt-3 fw-bold text-secondary">Jadwal Belum Diatur</h5>
            <p class="text-muted small">Gunakan opsi di atas untuk menautkan link Google Sheets atau mengunggah file Excel (.xlsx) / CSV lokal.</p>
        </div>
    @endif
@endsection