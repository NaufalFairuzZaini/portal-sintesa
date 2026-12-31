<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title') - Sistem Terpadu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  {{-- Manifest disajikan dari Render: proteksi bot InfinityFree menghalangi
       verifikasi install Chrome bila manifest diambil dari domain ini. --}}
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
  <script>
    window.__deferredPwaPrompt = null;
    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault();
      window.__deferredPwaPrompt = e;
      document.dispatchEvent(new Event('pwa-install-ready'));
    });
  </script>
  <meta name="theme-color" content="#0d6efd">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <link rel="apple-touch-icon" href="{{ asset('pwa-icon-192.png') }}">
  <style>
    :root {
      --primary-color: #3b5edb;
      --bg-color: #f4f7f6;
      --sidebar-width: 260px;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background-color: var(--bg-color);
    }

    #sidebar {
      width: var(--sidebar-width);
      height: 100vh;
      height: 100dvh;
      position: fixed;
      overflow-y: auto;
      -webkit-overflow-scrolling: touch;
      overscroll-behavior: contain;
      background: #fff;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease-in-out;
      z-index: 1000;
    }

    .sidebar-brand {
      padding: 20px 25px;
      font-weight: 700;
      border-bottom: 1px solid #f0f0f0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    #btnCloseSidebar {
      display: none;
      border: 0;
      background: #eef2ff;
      color: var(--primary-color);
      width: 38px;
      height: 38px;
      border-radius: 10px;
      font-size: 1.25rem;
      line-height: 1;
      align-items: center;
      justify-content: center;
      flex: 0 0 auto;
    }

    #sidebarOverlay {
      display: none;
    }

    .sidebar-menu {
      padding: 20px 15px;
      list-style: none;
      margin: 0;
    }

    .sidebar-menu li a {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 15px;
      color: #5c6873;
      text-decoration: none;
      border-radius: 8px;
      margin-bottom: 5px;
      transition: background 0.2s, color 0.2s;
    }

    .sidebar-menu li a:hover,
    .sidebar-menu li a.active {
      background: var(--primary-color);
      color: #fff;
    }

    #main-content {
      margin-left: var(--sidebar-width);
      min-height: 100vh;
      transition: all 0.3s ease-in-out;
    }

    .top-navbar {
      background: #fff;
      height: 70px;
      padding: 0 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .content-wrapper {
      padding: 30px;
    }

    body.sidebar-hidden #sidebar {
      margin-left: calc(-1 * var(--sidebar-width));
    }

    body.sidebar-hidden #main-content {
      margin-left: 0;
    }

    /* Mobile: sidebar jadi off-canvas, konten full-width */
    @media (max-width: 768px) {
      #sidebar {
        margin-left: calc(-1 * var(--sidebar-width));
      }

      body.sidebar-hidden #sidebar {
        margin-left: 0;
        box-shadow: 4px 0 24px rgba(0, 0, 0, 0.18);
      }

      #main-content,
      body.sidebar-hidden #main-content {
        margin-left: 0;
      }

      .top-navbar {
        padding: 0 16px;
      }

      .content-wrapper {
        padding: 20px 16px;
      }

      #btnCloseSidebar {
        display: inline-flex;
      }

      .sidebar-menu {
        padding-bottom: 48px;
      }

      body.sidebar-hidden #sidebarOverlay {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.35);
        z-index: 999;
      }
    }
  </style>
</head>

<body>
  <div id="sidebarOverlay" onclick="toggleSidebar()" aria-hidden="true"></div>
  <nav id="sidebar">
    <div class="sidebar-brand">
      <span><i class="bi bi-shield-check text-primary"></i> Admin Panel</span>
      <button type="button" id="btnCloseSidebar" onclick="toggleSidebar()" aria-label="Tutup menu" title="Tutup menu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
    <ul class="sidebar-menu">
      @if(auth()->check() && auth()->user()->role !== 'ikm')
      <li><a href="{{ url('/dashboard') }}" class="{{ Request::is('dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
      <li><a href="{{ url('/telebulk') }}" class="{{ Request::is('telebulk*') ? 'active' : '' }}"><i class="bi bi-telegram"></i> Disperin Telegram</a></li>
      <li><a href="{{ route('jadwal.index') }}" class="{{ Request::is('jadwal-acara*') ? 'active' : '' }}"><i class="bi bi-calendar3"></i> Jadwal Acara</a></li>
      <li><a href="{{ url('/e-surat') }}" class="{{ Request::is('e-surat*') ? 'active' : '' }}"><i class="bi bi-envelope-paper-fill"></i> E-Surat</a></li>
      <li>
        <a href="{{ url('/arsip-dokumen') }}" class="{{ Request::is('arsip-dokumen*') ? 'active' : '' }}">
          <i class="bi bi-file-earmark-pdf-fill"></i> Arsip Dokumen
        </a>
      </li>
      <li><a href="{{ url('/aset') }}" class="{{ Request::is('aset*') ? 'active' : '' }}"><i class="bi bi-box-seam-fill"></i> Aset Barang</a></li>
      @endif

      <li><a href="{{ url('/pengaduan') }}" class="{{ Request::is('pengaduan*') ? 'active' : '' }}"><i class="bi bi-chat-dots-fill"></i> Pengaduan IKM</a></li>

      @if(auth()->check() && auth()->user()->role === 'superadmin')
      <div class="mt-4 text-muted small fw-bold px-3 mb-2" style="letter-spacing: 1px;">SUPERADMIN</div>
      <li><a href="{{ url('/akun') }}" class="{{ Request::is('akun*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Kelola Akun</a></li>
      <li><a href="{{ url('/ahp') }}" class="{{ Request::is('ahp*') ? 'active' : '' }}"><i class="bi bi-sliders"></i> Kriteria & Bobot AHP</a></li>
      @endif

      <div class="mt-4 text-muted small fw-bold px-3 mb-2" style="letter-spacing: 1px;">APLIKASI MOBILE</div>
      <li>
        <a href="#" id="btnInstallSidebar" class="justify-content-between">
          <span class="d-flex align-items-center" style="gap: 12px;">
            <i class="bi bi-phone-fill"></i> Install Aplikasi
          </span>
          <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.65rem;">PWA</span>
        </a>
      </li>
    </ul>
  </nav>

  <div id="main-content">
    <div class="top-navbar">
      <div class="fs-4" onclick="toggleSidebar()" style="cursor: pointer;" title="Sembunyikan/Tampilkan Menu">
        <i class="bi bi-list"></i>
      </div>

      @if(auth()->check())
      <div class="d-flex align-items-center gap-3">
        <div class="text-end d-none d-md-block">
          <p class="m-0 fw-bold" style="font-size: 0.9rem;">{{ auth()->user()->name }}</p>
          <small class="text-muted text-uppercase">{{ auth()->user()->role }} {{ auth()->user()->bidang ? '- ' . auth()->user()->bidang : '' }}</small>
        </div>
        <div class="dropdown">
          <div style="width:40px; height:40px; background:var(--primary-color); color:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; font-weight:bold;" data-bs-toggle="dropdown">
            {{ substr(auth()->user()->name, 0, 1) }}
          </div>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
            <li>
              <form action="{{ url('/logout') }}" method="POST">
                @csrf
                <button type="submit" class="dropdown-item text-danger fw-bold">
                  <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                </button>
              </form>
            </li>
          </ul>
        </div>
      </div>
      @endif
    </div>
    <div class="content-wrapper">@yield('content')</div>
  </div>

  <!-- Modal Panduan Install Aplikasi (PWA) -->
  <div class="modal fade" id="modalPanduanPwa" tabindex="-1" aria-labelledby="modalPanduanPwaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4">
        <div class="modal-header border-bottom-0 pb-0">
          <div class="d-flex align-items-center gap-2">
            <img src="{{ asset('pwa-icon-192.png') }}" alt="Ikon SINTESA" width="38" height="38" class="rounded-3 shadow-sm">
            <div>
              <h5 class="modal-title fw-bold mb-0" id="modalPanduanPwaLabel">Install Aplikasi SINTESA</h5>
              <small class="text-muted">Akses cepat & pemindai kamera langsung dari layar HP</small>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body pt-3">
          <div id="pwaInstalledAlert" class="alert alert-success py-2 px-3 small d-none mb-3">
            <i class="bi bi-check-circle-fill me-1"></i> Aplikasi Portal SINTESA sudah terpasang dan aktif di perangkat ini.
          </div>

          <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-3" id="pills-pwa-tab" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active rounded-2 fw-semibold small" id="pills-android-tab"
                      data-bs-toggle="pill" data-bs-target="#pills-android" type="button" role="tab">
                <i class="bi bi-android2 me-1"></i> Android (Chrome)
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link rounded-2 fw-semibold small" id="pills-ios-tab"
                      data-bs-toggle="pill" data-bs-target="#pills-ios" type="button" role="tab">
                <i class="bi bi-apple me-1"></i> iPhone / iPad (Safari)
              </button>
            </li>
          </ul>

          <div class="tab-content" id="pills-pwa-tabContent">
            <!-- Panduan Android -->
            <div class="tab-pane fade show active" id="pills-android" role="tabpanel">
              <div id="pwaDirectInstallBox" class="text-center mb-3">
                <button type="button" id="btnTriggerInstallPwa" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold w-100">
                  <i class="bi bi-download me-2"></i> Pasang Aplikasi Sekarang
                </button>
                <div id="pwaInstallHint" class="small text-muted mt-2">Satu klik, tanpa perlu membuka menu browser.<br><span id="pwaDiag" class="text-muted">Memeriksa kesiapan install…</span></div>
              </div>

              <ol class="list-group list-group-numbered list-group-flush small">
                <li class="list-group-item px-0">
                  Ketuk tombol <strong>"Pasang Aplikasi Sekarang"</strong> di atas.
                </li>
                <li class="list-group-item px-0">
                  Pada jendela konfirmasi yang muncul, ketuk <strong>Install / Pasang</strong>.
                </li>
                <li class="list-group-item px-0">
                  Selesai — ikon <strong>SINTESA</strong> muncul di layar utama HP Anda.
                </li>
              </ol>
            </div>

            <!-- Panduan iPhone / iOS -->
            <div class="tab-pane fade" id="pills-ios" role="tabpanel">
              <ol class="list-group list-group-numbered list-group-flush small">
                <li class="list-group-item px-0">
                  Pastikan membuka <strong>Portal SINTESA</strong> melalui browser bawaan <strong>Safari</strong> (bukan Chrome/WhatsApp).
                </li>
                <li class="list-group-item px-0">
                  Ketuk ikon <strong>Share (<i class="bi bi-box-arrow-up"></i>)</strong> (kotak dengan panah ke atas) di bagian bawah layar.
                </li>
                <li class="list-group-item px-0">
                  Geser menu ke bawah, pilih <strong>"Add to Home Screen" (Tambahkan ke Layar Utama)</strong>, lalu ketuk <strong>Add</strong> di pojok kanan atas.
                </li>
              </ol>
            </div>
          </div>
        </div>

        <div class="modal-footer border-top-0 pt-0">
          <button type="button" class="btn btn-light btn-sm rounded-pill px-4" data-bs-dismiss="modal">Mengerti</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function toggleSidebar() {
      document.body.classList.toggle('sidebar-hidden');
    }
  </script>
  @stack('scripts')
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js');
      });
    }

    let deferredPwaPrompt = window.__deferredPwaPrompt || null;
    const directInstallBox = document.getElementById('pwaDirectInstallBox');
    const btnTriggerInstall = document.getElementById('btnTriggerInstallPwa');
    const installedAlert = document.getElementById('pwaInstalledAlert');
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isIosDevice = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

    if (isStandalone && installedAlert) {
      installedAlert.classList.remove('d-none');
    }

    if (isIosDevice) {
      const iosTabBtn = document.getElementById('pills-ios-tab');
      if (iosTabBtn) iosTabBtn.click();
    }

    const installHint = document.getElementById('pwaInstallHint');
    const btnInstallSidebar = document.getElementById('btnInstallSidebar');
    const pwaModalEl = document.getElementById('modalPanduanPwa');

    function markInstallReady() {
      deferredPwaPrompt = window.__deferredPwaPrompt || deferredPwaPrompt;
      if (installHint) installHint.innerHTML = '<span class="text-success fw-semibold">Perangkat Anda siap — ketuk tombol di atas untuk memasang.</span>';
    }
    document.addEventListener('pwa-install-ready', markInstallReady);
    if (deferredPwaPrompt) markInstallReady();

    async function triggerPwaInstall() {
      if (isStandalone) return true;
      if (!deferredPwaPrompt) return false;
      deferredPwaPrompt.prompt();
      const { outcome } = await deferredPwaPrompt.userChoice;
      deferredPwaPrompt = null; window.__deferredPwaPrompt = null;
      if (outcome === 'accepted' && installedAlert) {
        installedAlert.classList.remove('d-none');
      }
      return outcome === 'accepted';
    }

    if (btnTriggerInstall) {
      btnTriggerInstall.addEventListener('click', async () => {
        const done = await triggerPwaInstall();
        if (!done && installHint) {
          installHint.innerHTML = '<span class="text-danger fw-semibold">Pemasangan langsung belum ditawarkan Chrome.</span><br>Tunggu beberapa detik lalu ketuk lagi, atau muat ulang halaman sekali. Jika tetap belum muncul, ketuk menu <strong>titik tiga (⋮)</strong> di kanan atas Chrome lalu pilih <strong>Install</strong> — hasilnya sama.';
        }
      });
    }

    if (btnInstallSidebar) {
      btnInstallSidebar.addEventListener('click', (e) => {
        e.preventDefault();
        // Selalu buka menu tutorial dulu (Android & iOS); install langsung
        // hanya dari tombol "Pasang Aplikasi Sekarang" di dalam modal.
        if (pwaModalEl && window.bootstrap) {
          bootstrap.Modal.getOrCreateInstance(pwaModalEl).show();
        }
      });
    }


    (async () => {
      const diag = document.getElementById('pwaDiag');
      if (!diag) return;
      try {
        const reg = ('serviceWorker' in navigator) ? await navigator.serviceWorker.getRegistration('/') : null;
        const swState = reg ? (reg.active ? 'aktif' : (reg.installing ? 'memasang' : (reg.waiting ? 'menunggu' : 'terdaftar'))) : 'tidak ada';
        const res = await fetch('https://bot-telebulk-sintesa.onrender.com/pwa-manifest.webmanifest', { cache: 'no-store' });
        const ct = res.headers.get('content-type') || '-';
        diag.textContent = 'Diagnostik: service worker ' + swState + ' • manifest ' + res.status + ' (' + ct + ') • aplikasi ' + (isStandalone ? 'sudah terpasang' : 'belum terpasang') + ' • prompt ' + (deferredPwaPrompt ? 'siap' : 'belum');
      } catch (err) {
        diag.textContent = 'Diagnostik gagal: ' + err.message;
      }
    })();
    window.addEventListener('appinstalled', () => {
      if (installedAlert) installedAlert.classList.remove('d-none');
    });
  </script>
</body>

</html>