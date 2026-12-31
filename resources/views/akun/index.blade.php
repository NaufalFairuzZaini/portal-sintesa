@extends('layouts.app')
@section('title', 'Manajemen Akun')

@section('content')
<div class="mb-4">
  <h3 class="fw-bold m-0"><i class="bi bi-people-fill text-primary me-2"></i>Kelola Akun Pengguna</h3>
  <p class="text-muted small">Halaman khusus Sekretariat untuk mengatur hak akses, username, password Admin Bidang, dan IKM.</p>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm border-0 mb-4" role="alert">
  <div class="d-flex align-items-center">
    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
    <div>{{ session('success') }}</div>
  </div>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm border-0 mb-4" role="alert">
  <div class="d-flex align-items-center">
    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
    <div>Terjadi kesalahan! Mohon periksa kembali inputan Anda (Email mungkin sudah terdaftar).</div>
  </div>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 20px;">
      <h5 class="fw-bold mb-4"><i class="bi bi-person-plus text-primary me-2"></i>Buat Akun Baru</h5>

      <form action="{{ url('/akun/store') }}" method="POST">
        @csrf
        <div class="mb-3">
          <label class="form-label small fw-bold text-secondary">Nama Lengkap / Instansi</label>
          <input type="text" name="name" class="form-control" required placeholder="Contoh: Bidang Ilmate / IKM Maju">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-bold text-secondary">Username (Email Login)</label>
          <input type="email" name="email" class="form-control" required placeholder="email@smg.go.id">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-bold text-secondary">Password Default</label>
          <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-bold text-secondary">Level Akses (Role)</label>
          <select name="role" id="roleSelect" class="form-select bg-light" required onchange="toggleBidang()">
            <option value="ikm" selected>User IKM</option>
            <option value="admin">Admin Bidang</option>
          </select>
        </div>

        <div class="mb-4" id="bidangContainer" style="display: none;">
          <label class="form-label small fw-bold text-primary">Pilih Bidang Kerja</label>
          <select name="bidang" id="bidangSelect" class="form-select border-primary">
            <option value="" disabled selected>-- Pilih Bidang --</option>
            <option value="Ilmate">Ilmate</option>
            <option value="AI">Agro Industri (AI)</option>
            <option value="IAHH">IAHH</option>
            <option value="IKT">IKT</option>
          </select>
        </div>

        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
          <i class="bi bi-plus-lg me-1"></i> Tambah Akun
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm rounded-4 p-0 overflow-hidden">
      <div class="card-header bg-white py-3 border-bottom-0">
        <span class="fw-bold text-dark"><i class="bi bi-shield-shared text-primary me-2"></i>Daftar Hak Akses Pengguna</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover m-0 align-middle">
          <thead class="table-light">
            <tr>
              <th class="ps-4">Nama / Instansi</th>
              <th>Username (Email)</th>
              <th>Password</th>
              <th>Role & Bidang</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse($users as $user)
            <tr>
              <td class="ps-4">
                <div class="d-flex align-items-center gap-2">
                  <div style="width: 32px; height: 32px; border-radius: 50%; background: #eef2ff; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #3b5edb; font-size: 0.85rem;">
                    {{ substr($user->name, 0, 1) }}
                  </div>
                  <div class="fw-bold text-dark small">{{ $user->name }}</div>
                </div>
              </td>
              <td><code class="text-dark small">{{ $user->email }}</code></td>
              <td><span class="text-muted small font-monospace" style="letter-spacing: 2px;">••••••••</span></td>
              <td>
                @if($user->role === 'admin')
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-1 small" style="font-size: 0.75rem;">Admin {{ $user->bidang }}</span>
                @else
                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small" style="font-size: 0.75rem;">User IKM</span>
                @endif
              </td>
              <td class="text-center">
                <div class="btn-group shadow-sm rounded-3">
                  <button type="button" class="btn btn-sm btn-light border text-primary px-2"
                    data-bs-toggle="modal"
                    data-bs-target="#editModal{{ $user->id }}"
                    title="Edit Akun">
                    <i class="bi bi-pencil-square"></i>
                  </button>

                  <form action="{{ url('/akun/'.$user->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $user->name }} secara permanen?');" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-light border text-danger px-2" title="Hapus Akun">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>

            <div class="modal fade" id="editModal{{ $user->id }}" static="true" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow rounded-4">
                  <div class="modal-header border-bottom-0 px-4 pt-4">
                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Ubah Data Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <form action="{{ url('/akun/'.$user->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body px-4 pb-4">
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Pengguna / Instansi</label>
                        <input type="text" name="name" class="form-control" value="{{ $user->name }}" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Username (Email Login)</label>
                        <input type="email" name="email" class="form-control" value="{{ $user->email }}" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold text-danger">Ganti Password Baru (Kosongkan jika tidak diubah)</label>
                        <div class="input-group">
                          <input type="password" name="password" id="passInput{{ $user->id }}" class="form-control" placeholder="Masukkan password baru">
                          <button class="btn btn-light border" type="button" onclick="togglePassView('{{ $user->id }}')">
                            <i class="bi bi-eye" id="passIcon{{ $user->id }}"></i>
                          </button>
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-bold">Level Akses (Role)</label>
                        <select name="role" id="roleEdit{{ $user->id }}" class="form-select" required onchange="toggleBidangEdit('{{ $user->id }}')">
                          <option value="ikm" @selected($user->role === 'ikm')>User IKM</option>
                          <option value="admin" @selected($user->role === 'admin')>Admin Bidang</option>
                        </select>
                      </div>

                      <div class="mb-2" id="bidangContainerEdit{{ $user->id }}" style="display: {{ $user->role === 'admin' ? 'block' : 'none' }};">
                        <label class="form-label small fw-bold text-primary">Pilih Bidang Kerja</label>
                        <select name="bidang" id="bidangSelectEdit{{ $user->id }}" class="form-select border-primary">
                          <option value="Ilmate" @selected($user->bidang === 'Ilmate')>Ilmate</option>
                          <option value="AI" @selected($user->bidang === 'AI')>Agro Industri (AI)</option>
                          <option value="IAHH" @selected($user->bidang === 'IAHH')>IAHH</option>
                          <option value="IKT" @selected($user->bidang === 'IKT')>IKT</option>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4">
                      <button type="button" class="btn btn-light border fw-semibold" data-bs-dismiss="modal">Batal</button>
                      <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Perubahan</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            @empty
            <tr>
              <td colspan="5" class="text-center py-5 text-muted">Belum ada akun terdaftar.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  // Fungsi Form Tambah Akun Baru
  function toggleSidebar() {
    document.body.classList.toggle('sidebar-hidden');
  }

  function toggleBidang() {
    let role = document.getElementById('roleSelect').value;
    let bidangContainer = document.getElementById('bidangContainer');
    let bidangSelect = document.getElementById('bidangSelect');

    if (role === 'admin') {
      bidangContainer.style.display = 'block';
      bidangSelect.setAttribute('required', 'required');
    } else {
      bidangContainer.style.display = 'none';
      bidangSelect.removeAttribute('required');
      bidangSelect.value = '';
    }
  }

  // Fungsi Form Edit Akun Dinamis (Per Akun)
  function toggleBidangEdit(userId) {
    let role = document.getElementById('roleEdit' + userId).value;
    let container = document.getElementById('bidangContainerEdit' + userId);
    let select = document.getElementById('bidangSelectEdit' + userId);

    if (role === 'admin') {
      container.style.display = 'block';
      select.setAttribute('required', 'required');
    } else {
      container.style.display = 'none';
      select.removeAttribute('required');
    }
  }

  // Fungsi Tombol Mata untuk Mengintip Password Baru Saat Diubah
  function togglePassView(userId) {
    let passInput = document.getElementById('passInput' + userId);
    let passIcon = document.getElementById('passIcon' + userId);

    if (passInput.type === "password") {
      passInput.type = "text";
      passIcon.classList.remove("bi-eye");
      passIcon.classList.add("bi-eye-slash");
    } else {
      passInput.type = "password";
      passIcon.classList.remove("bi-eye-slash");
      passIcon.classList.add("bi-eye");
    }
  }
</script>
@endpush
@endsection