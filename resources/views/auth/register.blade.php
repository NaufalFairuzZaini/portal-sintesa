<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun IKM - SINTESA DISPERIN</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background-color: #f4f7f6;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .register-card {
      max-width: 500px;
      width: 100%;
      border-radius: 24px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
      padding: 40px;
      background: #fff;
      border: 1px solid #f0f0f0;
    }

    .form-control {
      padding: 10px 15px;
      border-radius: 12px;
      background: #f8f9fa;
      border: 1px solid #eee;
      font-size: 0.9rem;
    }

    .btn-success {
      background: #28a745;
      border: none;
      padding: 14px;
      border-radius: 12px;
      font-weight: 600;
    }

    .btn-success:hover {
      background: #218838;
      transform: translateY(-2px);
      box-shadow: 0 8px 15px rgba(40, 167, 69, 0.2);
    }
  </style>
</head>

<body>

  <div class="register-card">
    <div class="text-center mb-4">
      <img src="{{ asset('images/logo-disperin.png') }}" alt="Logo Disperin" style="width: 180px; margin-bottom: 10px;">
      <h3 class="fw-bold text-dark mt-2">Daftar Akun IKM</h3>
      <p class="small text-muted">Bergabunglah dengan Portal <strong>IKM</strong> untuk mendapatkan kemudahan layanan bantuan dan fasilitasi usaha.</p>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger border-0 rounded-3 small mb-3">
        <ul class="mb-0 ps-3">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form action="{{ url('/register') }}" method="POST">
      @csrf
      <div class="mb-3">
        <label class="form-label small fw-bold text-secondary">Nama Lengkap / Nama Perusahaan IKM</label>
        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Contoh: IKM Batik Jaya Semarang" required>
      </div>

      <div class="mb-3">
        <label class="form-label small fw-bold text-secondary">Alamat Email Aktif</label>
        <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="emailanda@gmail.com" required>
      </div>

      <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
          <label class="form-label small fw-bold text-secondary">Password (Min. 6 karakter)</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-bold text-secondary">Ulangi Password</label>
          <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required>
        </div>
      </div>

      <button type="submit" class="btn btn-success w-100 mb-3 shadow-sm">
        Daftar Sekarang <i class="bi bi-check-circle ms-1"></i>
      </button>

      <div class="text-center border-top pt-3">
        <p class="small text-muted">Sudah memiliki akun? <a href="{{ url('/login') }}" class="text-primary fw-bold text-decoration-none">Masuk di sini</a></p>
      </div>
    </form>
  </div>

</body>

</html>