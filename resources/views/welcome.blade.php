<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TeleBulk Pro - Laravel MySQL</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%); min-height: 100vh; padding-bottom: 50px; }
        .header-title { color: #2c3e50; font-weight: 700; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
        .card { border: none; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); transition: transform 0.3s ease; }
        .card:hover { transform: translateY(-5px); }
        .card-header { background-color: transparent; border-bottom: 2px dashed #e9ecef; border-radius: 20px 20px 0 0 !important; font-weight: 600; color: #2b3a4a; padding: 20px; font-size: 1.1rem; }
        .form-control { border-radius: 12px; padding: 12px 15px; border: 1px solid #ced4da; background-color: #f8f9fa; transition: all 0.3s; }
        .form-control:focus { background-color: #fff; border-color: #0088cc; box-shadow: 0 0 0 4px rgba(0, 136, 204, 0.15); }
        .btn-telegram { background: linear-gradient(45deg, #0088cc, #00aaff); color: white; border: none; border-radius: 12px; padding: 12px; transition: all 0.3s ease; box-shadow: 0 8px 20px rgba(0, 136, 204, 0.3); }
        .btn-telegram:hover { background: linear-gradient(45deg, #0077b3, #0088cc); color: white; transform: translateY(-3px); box-shadow: 0 12px 25px rgba(0, 136, 204, 0.4); }
        .table-wrapper { max-height: 550px; overflow-y: auto; border-radius: 12px; }
        .table { margin-bottom: 0; }
        .table > :not(caption) > * > * { padding: 15px; border-bottom-color: #f0f0f0; }
        .table-light th { background-color: #f8f9fa; color: #495057; font-weight: 600; }
        .status-badge { font-size: 0.85em; padding: 0.6em 1em; font-weight: 500; letter-spacing: 0.5px; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 10px; }
    </style>
</head>
<body class="pt-5" onload="muatArsip()">

    <div class="container-fluid px-4 px-lg-5">
        <div class="row mb-5">
            <div class="col-12 text-center">
                <h1 class="header-title"><i class="bi bi-send-check text-primary"></i> TeleBulk Pro</h1>
                <p class="text-dark opacity-75 fw-medium">Microservice Architecture (Laravel 10 + Python + MySQL)</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <i class="bi bi-rocket-takeoff-fill text-primary me-2"></i> Konsol Pengiriman
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label class="form-label fw-semibold text-secondary">Nomor Tujuan (+62...)</label>
                            <textarea class="form-control" id="target" rows="5" placeholder="+628123456789&#10;+628987654321"></textarea>
                            <div class="form-text"><i class="bi bi-info-circle"></i> Format internasional, satu nomor per baris.</div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold text-secondary">Isi Pesan</label>
                            <textarea class="form-control" id="pesan" rows="4" placeholder="Ketik pesan Anda..."></textarea>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold text-secondary">Lampiran File (Opsional)</label>
                            <input class="form-control" type="file" id="file_lampiran">
                        </div>
                        
                        <button class="btn btn-telegram w-100 fw-bold" onclick="kirim()" id="btnKirim">
                            <i class="bi bi-telegram me-2"></i> Mulai Broadcast
                        </button>
                        
                        <div id="status_kirim" class="mt-4 text-center fw-medium" style="font-size: 0.95rem;"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-database-fill text-primary me-2"></i> Log Pengiriman MySQL</span>
                        <button class="btn btn-sm btn-light border fw-semibold shadow-sm" onclick="muatArsip()">
                            <i class="bi bi-arrow-clockwise text-primary"></i> Segarkan
                        </button>
                    </div>
                    <div class="card-body p-3">
                        <div class="table-wrapper border rounded-3">
                            <table class="table table-hover align-middle">
                                <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                                    <tr>
                                        <th class="ps-4">Jam & Tanggal</th>
                                        <th>Target</th>
                                        <th>Pesan</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="tabel_arsip"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        async function kirim() {
            const tombolKirim = document.getElementById('btnKirim');
            const statusTeks = document.getElementById('status_kirim');
            
            tombolKirim.disabled = true;
            tombolKirim.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memproses...';
            statusTeks.innerHTML = "<div class='alert alert-info py-2'><i class='bi bi-hourglass-split'></i> Jeda keamanan: 15 detik/nomor...</div>";

            const formData = new window.FormData();
            formData.append('target', document.getElementById('target').value);
            formData.append('pesan', document.getElementById('pesan').value);
            
            const fileInput = document.getElementById('file_lampiran');
            if (fileInput.files.length > 0) {
                formData.append('file', fileInput.files[0]);
            }

            try {
                const response = await fetch('/kirim', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                const hasil = await response.json();
                
                statusTeks.innerHTML = `<div class='alert alert-success py-2'><i class="bi bi-check-circle-fill"></i> ${hasil.status}</div>`;
                document.getElementById('target').value = '';
                document.getElementById('pesan').value = '';
                fileInput.value = '';
                muatArsip();
                
            } catch (error) {
                statusTeks.innerHTML = `<div class='alert alert-danger py-2'><i class="bi bi-x-circle-fill"></i> Gagal terhubung ke Laravel.</div>`;
            } finally {
                tombolKirim.disabled = false;
                tombolKirim.innerHTML = '<i class="bi bi-telegram me-2"></i> Mulai Broadcast';
            }
        }

        async function muatArsip() {
            const tbody = document.getElementById('tabel_arsip');
            tbody.innerHTML = "<tr><td colspan='4' class='text-center py-5'><div class='spinner-border text-primary'></div><p class='mt-2'>Sinkronisasi MySQL...</p></td></tr>";

            try {
                const response = await fetch('/arsip');
                const data = await response.json();
                
                tbody.innerHTML = ""; 
                if(data.length === 0){
                    tbody.innerHTML = "<tr><td colspan='4' class='text-center text-muted py-5'><i class='bi bi-inbox fs-1 d-block mb-2'></i>Belum ada log pengiriman.</td></tr>";
                    return;
                }

                data.forEach(item => {
                    let waktu = new window.Date(item.created_at).toLocaleString('id-ID');
                    let badgeStatus = item.status === "Sukses" 
                        ? `<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 status-badge"><i class="bi bi-check2-all"></i> Sukses</span>` 
                        : `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 status-badge"><i class="bi bi-x-circle"></i> Gagal</span>`;
                    
                    let pesanSingkat = item.pesan && item.pesan.length > 35 ? item.pesan.substring(0, 35) + '...' : (item.pesan || '-');

                    let baris = `<tr>
                        <td class="ps-4 text-muted" style="font-size: 0.9em;"><i class="bi bi-calendar3 me-2"></i>${waktu}</td>
                        <td class="fw-bold text-dark">${item.target}</td>
                        <td class="text-secondary">${pesanSingkat}</td>
                        <td>${badgeStatus}</td>
                    </tr>`;
                    tbody.innerHTML += baris;
                });
            } catch (error) {
                tbody.innerHTML = "<tr><td colspan='4' class='text-center text-danger py-5'><i class='bi bi-exclamation-triangle fs-1 d-block mb-2'></i>Koneksi Database Gagal.</td></tr>";
            }
        }
    </script>
</body>
</html>