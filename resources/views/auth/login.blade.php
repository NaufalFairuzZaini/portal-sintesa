<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SINTESA DISPERIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    {{-- Manifest dari Render, sama seperti layouts/app.blade.php (proteksi bot InfinityFree). --}}
    <link rel="manifest" href="https://bot-telebulk-sintesa.onrender.com/pwa-manifest.webmanifest">
    <script>
      // Bangunkan layanan Telebulk+OCR di Render (free tier tidur saat idle)
      // sedini mungkin, supaya pratinjau OCR tidak kena cold start.
      // Dibatasi sekali per 10 menit per tab; kegagalan diabaikan.
      (function () {
        try {
          var KEY = 'sintesa-render-warmup';
          var last = Number(sessionStorage.getItem(KEY) || 0);
          if (Date.now() - last < 10 * 60 * 1000) return;
          sessionStorage.setItem(KEY, String(Date.now()));
          fetch('https://bot-telebulk-sintesa.onrender.com/healthz', {
            mode: 'no-cors',
            cache: 'no-store',
            keepalive: true
          }).catch(function () {});
        } catch (e) {}
      })();
    </script>
    <meta name="theme-color" content="#0d6efd">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="{{ asset('pwa-icon-192.png') }}">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f6;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            max-width: 450px;
            width: 100%;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            padding: 40px;
            background: #fff;
            border: 1px solid #f0f0f0;
        }

        .logo-disperin {
            width: 100%;
            max-width: 240px;
        }

        .form-control {
            padding: 12px 15px;
            border-radius: 12px;
            background: #f8f9fa;
            border: 1px solid #eee;
            font-size: 0.9rem;
        }

        .form-control:focus {
            background: #fff;
            box-shadow: 0 0 0 4px rgba(59, 94, 219, 0.1);
            border-color: #3b5edb;
        }

        .btn-primary {
            background: #3b5edb;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-primary:hover {
            background: #2c4cbb;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(59, 94, 219, 0.2);
        }

        .btn-outline-secondary {
            border-radius: 12px;
            padding: 12px;
            font-weight: 500;
            border: 1px solid #e0e0e0;
            color: #666;
        }

        .btn-outline-secondary:hover {
            background: #f8f9fa;
            border-color: #ccc;
            color: #333;
        }

        .app-title {
            font-size: 1.8rem;
            color: #1a1a1a;
            letter-spacing: -1px;
        }

        .app-description {
            font-size: 0.85rem;
            color: #777;
            line-height: 1.6;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="text-center mb-4">
            <img src="{{ asset('images/logo-disperin.png') }}" alt="Logo Disperin" class="logo-disperin">

            <h2 class="app-title fw-bold mt-4 mb-2">SINTESA</h2>
            <div class="mb-3">
        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill border border-primary border-opacity-25 fw-bold" style="font-size: 0.85rem;">
            Sistem Integrasi Tata Kelola Administrasi
        </span>
            </div>
            <p class="app-description px-2">
                Jembatan aspirasi dan solusi bagi pelaku IKM di Kota Semarang. Laporkan kendala administrasi, sertifikasi, atau bantuan teknis secara langsung dan transparan.
            </p>
        </div>

        @if($errors->any())
        <div class="alert alert-danger py-2 small rounded-3 border-0">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
        @endif

        <form action="{{ url('/login') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Alamat Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control border-start-0 ps-0" placeholder="nama@email.com" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-key"></i></span>
                    <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3 shadow-sm">
                Masuk ke Layanan <i class="bi bi-arrow-right-short fs-5 ms-1"></i>
            </button>

            <div class="text-center">
                <div class="d-flex align-items-center my-3">
                    <hr class="flex-grow-1">
                    <span class="mx-3 small text-muted">atau</span>
                    <hr class="flex-grow-1">
                </div>
                <a href="{{ url('/register') }}" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-person-plus-fill me-1"></i> Buat Akun Baru (IKM)
                </a>
            </div>
        </form>
    </div>

    <script>
        // Daftarkan service worker sejak halaman login agar syarat install
        // PWA mulai terpenuhi sebelum masuk dashboard.
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js');
        }
    </script>
</body>

</html>