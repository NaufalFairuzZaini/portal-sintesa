@extends('layouts.app')
@section('title', 'Disperin Telegram ')

@section('content')
    <h3 class="mb-4 fw-bold"><i class="bi bi-telegram text-primary me-2"></i>Modul Broadcast Telegram</h3>
    
    <div class="d-flex justify-content-between align-items-center p-3 mb-4 bg-white border rounded-3 shadow-sm">
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted fw-semibold" style="letter-spacing: 0.5px; font-size: 0.9rem;">
                STATUS MESIN
            </span>
            
            @if($mesin_aktif)
                <span class="badge rounded-pill bg-success bg-opacity-10 text-success border border-success px-3 py-2 fw-normal">
                    <span style="font-size: 10px; margin-right: 4px;">🟢</span> Berjalan
                </span>
            @else
                <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger border border-danger px-3 py-2 fw-normal">
                    <span style="font-size: 10px; margin-right: 4px;">🔴</span> Berhenti
                </span>
            @endif
        </div>

        <div>
            @if($mesin_aktif)
                <form action="{{ route('telebulk.stop') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-4" onclick="return confirm('Matikan mesin broadcast?')">
                        Matikan
                    </button>
                </form>
            @else
                <form action="{{ route('telebulk.start') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-dark rounded-pill px-4 shadow-sm">
                        Hidupkan
                    </button>
                </form>
            @endif
        </div>
    </div>
    
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm border-0 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm border-0 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('tg_status', 'unauthenticated') === 'unauthenticated')
        <div class="row">
            <div class="col-lg-5 mx-auto mt-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                    <div style="width: 70px; height: 70px; background: #e2f0ff; color: #3390ec; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; font-size: 2rem;">
                        <i class="bi bi-telephone-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Hubungkan Telegram</h5>
                    <p class="text-muted small mb-4">Masukkan nomor HP Telegram Anda untuk mulai menggunakan server bot broadcast.</p>
                    
                    <form action="{{ url('/telebulk/auth/phone') }}" method="POST">
                        @csrf
                        <div class="input-group mb-4">
                            <span class="input-group-text bg-light border-end-0 fw-bold text-muted">+62</span>
                            <input type="number" name="phone" class="form-control border-start-0" placeholder="8123456..." required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 rounded-pill shadow-sm">Kirim Kode Login</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if(session('tg_status') === 'waiting_code')
        <div class="row">
            <div class="col-lg-5 mx-auto mt-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                    <div style="width: 70px; height: 70px; background: #fff5e5; color: #ff9800; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; font-size: 2rem;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Verifikasi OTP</h5>
                    <p class="text-muted small mb-4">Kode telah dikirimkan ke aplikasi Telegram Anda (Nomor: {{ session('tg_phone') }}).</p>
                    
                    <form action="{{ url('/telebulk/auth/otp') }}" method="POST">
                        @csrf
                        <input type="number" name="otp" class="form-control text-center fw-bold fs-4 py-2 bg-light border-0 mb-3" placeholder="•••••" required autofocus style="letter-spacing: 5px;">
                        <input type="password" name="password_2fa" class="form-control text-center bg-light border-0 mb-4" placeholder="Password 2FA (kosongkan jika tidak pakai)" autocomplete="current-password">
                        
                        <div class="d-flex gap-2">
                            <button type="button" onclick="document.getElementById('logoutForm').submit();" class="btn btn-light border w-50 fw-bold py-2 rounded-pill">Batal</button>
                            <button type="submit" class="btn btn-primary w-50 fw-bold py-2 rounded-pill shadow-sm">Verifikasi</button>
                        </div>
                    </form>
                    <form id="logoutForm" action="{{ url('/telebulk/auth/logout') }}" method="POST" class="d-none">@csrf</form>
                </div>
            </div>
        </div>
    @endif

    @if(session('tg_status') === 'authenticated')
        <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 d-flex flex-row justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <div style="width: 45px; height: 45px; background: #e2f0ff; color: #3390ec; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                    <i class="bi bi-robot"></i>
                </div>
                <div>
                    <div class="fw-bold m-0 text-success" style="font-size: 0.9rem;"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Status: Terhubung</div>
                    <div class="text-muted small">Sender: +62{{ session('tg_phone') }}</div>
                </div>
            </div>
            <form action="{{ url('/telebulk/auth/logout') }}" method="POST" onsubmit="return confirm('Yakin ingin logout Telegram?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm fw-bold rounded-pill px-3 shadow-sm">Putus Sesi</button>
            </form>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 20px;">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small text-secondary mb-0">Nomor Tujuan</label>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 shadow-sm" style="font-size: 12px; height: 26px;" data-bs-toggle="modal" data-bs-target="#modalKontak">
                                <i class="bi bi-person-lines-fill me-1"></i>Buku Kontak
                            </button>
                        </div>
                        <textarea class="form-control bg-light" id="target" rows="4" placeholder="Contoh: 62812xxx, 62813xxx"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Isi Pesan</label>
                        <textarea class="form-control" id="pesan" rows="3" placeholder="Ketik pesan broadcast..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary"><i class="bi bi-paperclip me-1"></i>Lampirkan File (Opsional)</label>
                        <input class="form-control bg-light" type="file" id="file_lampiran" name="file_lampiran">
                        <small class="text-muted" style="font-size: 11px;">Bisa berupa gambar (JPG/PNG), dokumen (PDF/Word), dll.</small>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded-3 border">
                        <label class="form-label fw-bold small text-dark mb-2">
                            <i class="bi bi-sliders me-1 text-primary"></i>Konfigurasi Rate Limiting
                        </label>
                        <div class="mb-2">
                            <label class="form-label small text-secondary mb-1">Metode Pengendalian</label>
                            <select class="form-select form-select-sm" id="mode_rate_limit" onchange="toggleTokenParams()">
                                <option value="token_bucket" selected>Algoritma Token Bucket</option>
                                <option value="fixed_delay">Jeda Statis (Fixed Delay)</option>
                                <option value="no_limit">Tanpa Rate Limiting</option>
                            </select>
                        </div>
                        <div class="row g-2" id="box_token_params">
                            <div class="col-6" id="col_capacity">
                                <label class="form-label small text-secondary mb-1" title="Jumlah pesan burst awal">Kapasitas Bucket (b)</label>
                                <input type="number" class="form-control form-control-sm" id="capacity" value="3" min="1" max="50">
                            </div>
                            <div class="col-6" id="col_refill">
                                <label class="form-label small text-secondary mb-1" title="Token bertambah per detik">Refill Rate (r/dtk)</label>
                                <input type="number" class="form-control form-control-sm" id="refill_rate" value="0.2" step="0.05" min="0.05" max="5">
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-primary w-100 py-2 fw-bold shadow-sm" onclick="kirim()" id="btnKirim">
                        <i class="bi bi-send-fill me-1"></i> Kirim Pesan
                    </button>
                    <div id="status_kirim" class="mt-3 text-center small fw-semibold"></div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-0 overflow-hidden">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <span class="fw-bold text-dark"><i class="bi bi-archive-fill text-primary me-2"></i>Arsip Pengiriman Log</span>
                    </div>
                    <div class="table-responsive" style="max-height: 75vh; overflow-y: auto;">
                        <table class="table table-hover m-0 align-middle">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="ps-4">Waktu</th>
                                    <th>Target</th>
                                    <th>Pesan</th>
                                    <th>Metode & Metrik</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="tabel_arsip"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalKontak" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header bg-light border-bottom-0 align-items-center">
                        <h5 class="modal-title fw-bold m-0">
                            <i class="bi bi-person-lines-fill text-primary me-2"></i>Buku Kontak
                        </h5>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" onclick="bukaModalForm('tambah')">
                                <i class="bi bi-person-plus-fill me-1"></i>Tambah
                            </button>
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1">
                                {{ isset($kontaks) ? $kontaks->count() : 0 }} Valid
                            </span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                    <div class="modal-body p-0">
                        <div class="list-group list-group-flush">
                            @if(isset($kontaks) && $kontaks->count() > 0)
                                @foreach($kontaks as $kontak)
                                    <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3 border-bottom-0 border-top">
                                        <div class="d-flex align-items-center gap-3 flex-grow-1 list-group-item-action border-0 rounded p-1" style="cursor: pointer;" 
                                             onclick="tambahKeTarget('{{ $kontak->nomor }}')" data-bs-dismiss="modal" title="Klik untuk tambah ke target">
                                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                            <div style="line-height: 1.2;">
                                                @php $nomorRapi = str_starts_with($kontak->nomor, '+') ? $kontak->nomor : '+' . $kontak->nomor; @endphp
                                                @if($kontak->nama)
                                                    <div class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $kontak->nama }}</div>
                                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $nomorRapi }}</div>
                                                @else
                                                    <div class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $nomorRapi }}</div>
                                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">Tanpa Nama</div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1 ms-2 flex-shrink-0">
                                            <button class="btn btn-sm btn-light text-primary rounded-circle shadow-sm border" 
                                                    style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;"
                                                    onclick="bukaModalForm('edit', '{{ $kontak->nomor }}', '{{ $kontak->nama }}')"
                                                    title="Edit Nama">
                                                <i class="bi bi-pencil-square" style="font-size: 13px;"></i>
                                            </button>
                                            
                                            <button class="btn btn-sm btn-light text-danger rounded-circle shadow-sm border" 
                                                    style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;"
                                                    onclick="bukaModalHapus('{{ $kontak->nomor }}')"
                                                    title="Hapus Kontak">
                                                <i class="bi bi-trash-fill" style="font-size: 13px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="p-4 text-center">
                                    <i class="bi bi-person-x text-muted fs-2 mb-2 d-block"></i>
                                    <span class="text-muted small">Belum ada kontak tersimpan.</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalFormKontak" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom-0 pb-0">
                        <h6 class="modal-title fw-bold" id="modalFormKontakLabel">Judul</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary mb-1">Nomor HP</label>
                            <input type="text" id="inputFormNomor" class="form-control" placeholder="628123...">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-secondary mb-1">Nama Kontak</label>
                            <input type="text" id="inputFormNama" class="form-control" placeholder="Kosongkan jika tidak ada">
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="simpanFormKontak()">Simpan</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalHapusKontak" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-body text-center p-4">
                        <i class="bi bi-exclamation-circle text-danger mb-3 d-block" style="font-size: 3.5rem;"></i>
                        <h5 class="fw-bold mb-2">Hapus Kontak?</h5>
                        <p class="text-muted small mb-4">Anda yakin ingin menghapus nomor <strong id="hapus_nomor_text" class="text-dark"></strong> dari buku kontak secara permanen?</p>
                        
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-danger rounded-pill px-4 shadow-sm" onclick="eksekusiHapus()">Hapus</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <form id="form_edit_kontak" action="{{ route('telebulk.kontak.update') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="nomor" id="input_edit_nomor">
        <input type="hidden" name="nama" id="input_edit_nama">
    </form>
    
    <form id="form_tambah_kontak" action="{{ route('telebulk.kontak.store') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="nomor" id="input_tambah_nomor">
        <input type="hidden" name="nama" id="input_tambah_nama">
    </form>

    <form id="form_hapus_kontak" action="{{ route('telebulk.kontak.delete') }}" method="POST" class="d-none">
        @csrf
        <input type="hidden" name="nomor" id="input_hapus_nomor">
    </form>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let modeForm = ''; 

    function toggleTokenParams() {
        const mode = document.getElementById('mode_rate_limit').value;
        const box = document.getElementById('box_token_params');
        const colCap = document.getElementById('col_capacity');
        if (mode === 'no_limit') {
            box.style.display = 'none';
        } else if (mode === 'fixed_delay') {
            box.style.display = 'flex';
            colCap.style.display = 'none';
        } else {
            box.style.display = 'flex';
            colCap.style.display = 'block';
        }
    }

    async function kirim() {
        const tombolKirim = document.getElementById('btnKirim');
        const statusTeks = document.getElementById('status_kirim');
        const mode = document.getElementById('mode_rate_limit').value;
        const capacity = document.getElementById('capacity').value;
        const refillRate = document.getElementById('refill_rate').value;
        
        tombolKirim.disabled = true;
        tombolKirim.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memproses...';
        statusTeks.innerHTML = `<div class='text-primary mt-2'><i class='bi bi-arrow-repeat d-inline-block' style='animation: spin 2s linear infinite;'></i> Mengirim dengan mode <b>${mode}</b>...</div>`;

        const formData = new window.FormData();
        formData.append('target', document.getElementById('target').value);
        formData.append('pesan', document.getElementById('pesan').value);
        formData.append('mode', mode);
        formData.append('capacity', capacity);
        formData.append('refill_rate', refillRate);
        
        const fileInput = document.getElementById('file_lampiran');
        if (fileInput && fileInput.files.length > 0) {
            formData.append('file', fileInput.files[0]);
        }

        try {
            const response = await fetch('/telebulk/kirim', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            const hasil = await response.json();
            
            statusTeks.innerHTML = `<div class='text-success mt-2'><i class="bi bi-check-circle-fill"></i> ${hasil.status}</div>`;
            document.getElementById('target').value = '';
            document.getElementById('pesan').value = '';
            if(fileInput) fileInput.value = '';
            
            muatArsip();
        } catch (error) {
            statusTeks.innerHTML = `<div class='text-danger mt-2'><i class="bi bi-x-circle-fill"></i> Gagal terhubung ke server.</div>`;
        } finally {
            tombolKirim.disabled = false;
            tombolKirim.innerHTML = '<i class="bi bi-send-fill me-1"></i> Kirim Pesan';
        }
    }

    async function muatArsip() {
        const tbody = document.getElementById('tabel_arsip');
        if (!tbody) return; 
        
        tbody.innerHTML = "<tr><td colspan='5' class='text-center py-5'><div class='spinner-border text-primary spinner-border-sm me-2'></div> <span class='text-muted'>Mengambil data...</span></td></tr>";

        try {
            const response = await fetch('/telebulk/arsip');
            const data = await response.json();
            
            tbody.innerHTML = ""; 
            if(data.length === 0){
                tbody.innerHTML = "<tr><td colspan='5' class='text-center text-muted py-5'><i class='bi bi-inbox fs-3 d-block mb-2'></i>Belum ada log pengiriman.</td></tr>";
                return;
            }

            data.forEach(item => {
                let waktu = new window.Date(item.created_at).toLocaleString('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short' });
                let badgeStatus = item.status === "Sukses" 
                    ? `<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1"><i class="bi bi-check-circle"></i> Sukses</span>` 
                    : `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-2 py-1 text-start" style="white-space: normal; line-height: 1.2;"><i class="bi bi-x-circle"></i> ${item.status}</span>`;
                
                let pesanSingkat = item.pesan && item.pesan.length > 30 ? item.pesan.substring(0, 30) + '...' : (item.pesan || '-');
                let infoMetrik = `<span class="badge bg-primary bg-opacity-10 text-primary">${item.metode}</span><br><small class="text-muted">Tunggu: ${item.waktu_tunggu}s | Kirim: ${item.durasi_kirim}s</small>`;

                let baris = `<tr>
                    <td class="ps-4 text-muted small font-monospace">${waktu}</td>
                    <td class="fw-bold text-dark small">${item.target}</td>
                    <td class="text-secondary small">${pesanSingkat}</td>
                    <td class="small">${infoMetrik}</td>
                    <td>${badgeStatus}</td>
                </tr>`;
                tbody.innerHTML += baris;
            });
        } catch (error) {
            tbody.innerHTML = "<tr><td colspan='5' class='text-center text-danger py-4'><i class='bi bi-exclamation-triangle'></i> Koneksi Database Gagal.</td></tr>";
        }
    }

    // FUNGSI JAVASCRIPT UNTUK SEMUA MODAL KONTAK
    function tambahKeTarget(nomor) {
        let targetInput = document.getElementById('target'); 
        let isiSaatIni = targetInput.value.trim();
        if(isiSaatIni.includes(nomor)) return; 
        targetInput.value = isiSaatIni === '' ? nomor : isiSaatIni + ', ' + nomor;
    }

    function bukaModalHapus(nomor) {
        document.getElementById('hapus_nomor_text').innerText = "+" + nomor;
        document.getElementById('input_hapus_nomor').value = nomor;
        
        let modalBukuEl = document.getElementById('modalKontak');
        if(modalBukuEl) {
            let modalBukuInstance = bootstrap.Modal.getInstance(modalBukuEl);
            if(modalBukuInstance) modalBukuInstance.hide();
        }

        let modalHapus = new bootstrap.Modal(document.getElementById('modalHapusKontak'));
        modalHapus.show();
    }

    function eksekusiHapus() {
        document.getElementById('form_hapus_kontak').submit();
    }

    function bukaModalForm(mode, nomor = '', nama = '') {
        modeForm = mode;
        
        let modalBukuEl = document.getElementById('modalKontak');
        if(modalBukuEl) {
            let modalBukuInstance = bootstrap.Modal.getInstance(modalBukuEl);
            if(modalBukuInstance) modalBukuInstance.hide();
        }

        let inputNomor = document.getElementById('inputFormNomor');
        let inputNama = document.getElementById('inputFormNama');
        let labelJudul = document.getElementById('modalFormKontakLabel');

        inputNomor.value = nomor;
        inputNama.value = nama;

        if (mode === 'edit') {
            labelJudul.innerHTML = '<i class="bi bi-pencil-square text-primary me-2"></i>Edit Kontak';
            inputNomor.readOnly = true; 
            inputNomor.classList.add('bg-light');
        } else {
            labelJudul.innerHTML = '<i class="bi bi-person-plus-fill text-primary me-2"></i>Tambah Kontak Baru';
            inputNomor.readOnly = false;
            inputNomor.classList.remove('bg-light');
        }

        let modalForm = new bootstrap.Modal(document.getElementById('modalFormKontak'));
        modalForm.show();
    }

    function simpanFormKontak() {
        let nomor = document.getElementById('inputFormNomor').value.trim();
        let nama = document.getElementById('inputFormNama').value.trim();

        if(!nomor) {
            alert('Nomor HP tidak boleh kosong!');
            return;
        }

        if (modeForm === 'edit') {
            document.getElementById('input_edit_nomor').value = nomor;
            document.getElementById('input_edit_nama').value = nama; 
            document.getElementById('form_edit_kontak').submit();
        } else {
            document.getElementById('input_tambah_nomor').value = nomor;
            document.getElementById('input_tambah_nama').value = nama;
            document.getElementById('form_tambah_kontak').submit();
        }
    }

    document.head.insertAdjacentHTML("beforeend", `<style>@keyframes spin { 100% { transform: rotate(360deg); } }</style>`);

    document.addEventListener("DOMContentLoaded", function() {
        if(document.getElementById('tabel_arsip')) muatArsip();
    });
</script>
@endpush