<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') – Kos Residen</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --primary-bata: #B85042;
            --primary-bata-hover: #9E3D30;
            --primary-bata-dark: #842E23;
            --primary-bata-soft: #F7EBE8;
            --primary-bata-subtle: #FAF2F0;
            --bg-krem: #FBF9F5;
            --card-bg: #FFFFFF;
            --border-krem: #EAE4D9;
            --border-subtle: #F2EDE4;
            --text-dark: #24201D;
            --text-muted: #6E6862;
            --shadow-subtle: 0 2px 10px rgba(36, 32, 29, 0.04);
            --shadow-card: 0 4px 16px rgba(36, 32, 29, 0.06);
            --shadow-hover: 0 10px 28px rgba(36, 32, 29, 0.1);
        }

        body {
            background-color: var(--bg-krem);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        .public-content-wrapper {
            flex: 1 0 auto;
        }

        /* Typography */
        h1, h2, h3, h4, h5, h6 {
            color: var(--text-dark);
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        /* Navbar Modern */
        .navbar-custom {
            background-color: #FFFFFF;
            border-bottom: 1px solid var(--border-krem);
            box-shadow: 0 2px 12px rgba(36, 32, 29, 0.03);
            padding: 0.75rem 0;
            transition: all 0.25s ease;
        }

        .navbar-brand-mark {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--primary-bata), var(--primary-bata-dark));
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 1.15rem;
            box-shadow: 0 4px 10px rgba(184, 80, 66, 0.25);
        }

        .navbar-brand-text {
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--text-dark);
            font-size: 1.15rem;
            line-height: 1.15;
        }

        .navbar-brand-sub {
            font-size: 0.7rem;
            font-weight: 500;
            color: var(--text-muted);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .navbar-custom .nav-link {
            color: #4A443E;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.5rem 0.85rem;
            border-radius: 8px;
            transition: all 0.15s ease-in-out;
        }

        .navbar-custom .nav-link:hover {
            color: var(--primary-bata);
            background-color: var(--primary-bata-subtle);
        }

        .navbar-custom .nav-link.active {
            color: var(--primary-bata);
            background-color: var(--primary-bata-soft);
            font-weight: 600;
        }

        /* Tombol & Komponen */
        .btn {
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.55rem 1.1rem;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-primary {
            background-color: var(--primary-bata);
            border-color: var(--primary-bata);
            color: #FFFFFF;
            box-shadow: 0 3px 8px rgba(184, 80, 66, 0.25);
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: var(--primary-bata-hover) !important;
            border-color: var(--primary-bata-hover) !important;
            color: #FFFFFF;
            box-shadow: 0 6px 14px rgba(184, 80, 66, 0.32);
            transform: translateY(-1px);
        }

        .btn-outline-primary {
            color: var(--primary-bata);
            border-color: var(--primary-bata);
            background-color: transparent;
        }

        .btn-outline-primary:hover,
        .btn-outline-primary:focus,
        .btn-outline-primary:active {
            background-color: var(--primary-bata) !important;
            border-color: var(--primary-bata) !important;
            color: #FFFFFF;
            transform: translateY(-1px);
        }

        .btn-soft-primary {
            background-color: var(--primary-bata-soft);
            color: var(--primary-bata-dark);
            border: 1px solid rgba(184, 80, 66, 0.15);
        }

        .btn-soft-primary:hover {
            background-color: var(--primary-bata);
            color: #FFFFFF;
            border-color: var(--primary-bata);
        }

        /* Cards & Shadows */
        .card {
            border: 1px solid var(--border-krem);
            border-radius: 16px;
            background-color: var(--card-bg);
            box-shadow: var(--shadow-card);
            transition: all 0.25s ease;
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid var(--border-subtle);
            padding: 1.1rem 1.4rem;
            font-weight: 700;
        }

        /* Form Controls */
        .form-control, .form-select {
            border-color: var(--border-krem);
            border-radius: 10px;
            color: var(--text-dark);
            padding-top: 0.55rem;
            padding-bottom: 0.55rem;
            padding-left: 0.85rem;
            font-size: 0.9rem;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-control {
            padding-right: 0.85rem;
        }

        .form-select {
            padding-right: 2.25rem;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .form-select::picker-icon {
            display: none;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-bata);
            box-shadow: 0 0 0 0.25rem rgba(184, 80, 66, 0.16);
        }

        .form-label {
            font-weight: 600;
            font-size: 0.84rem;
            color: #38322D;
            margin-bottom: 0.45rem;
        }

        /* Badges */
        .badge {
            font-weight: 600;
            border-radius: 8px;
            padding: 0.45em 0.75em;
            font-size: 0.75rem;
            letter-spacing: 0.01em;
        }

        .badge.bg-success, .badge-kamar-tersedia {
            background-color: #EBF7EE !important;
            color: #1E6B30 !important;
            border: 1px solid #C4E8CA;
        }

        .badge.bg-secondary, .badge-kamar-terisi {
            background-color: #F1EFF9 !important;
            color: #4C4475 !important;
            border: 1px solid #DCD8EE;
        }

        .badge.bg-warning, .badge-kamar-maintenance {
            background-color: #FFF7EB !important;
            color: #9E5600 !important;
            border: 1px solid #FADCB2;
        }

        .badge.bg-danger {
            background-color: #FDEEEF !important;
            color: #A82424 !important;
            border: 1px solid #F9CBCD;
        }

        .badge-bata {
            background-color: var(--primary-bata-soft) !important;
            color: var(--primary-bata-dark) !important;
            border: 1px solid rgba(184, 80, 66, 0.2);
        }

        /* Alerts */
        .alert {
            border-radius: 12px;
            border-width: 1px;
            font-size: 0.92rem;
            padding: 0.9rem 1.2rem;
        }

        .alert-success {
            background-color: #EBF7EE;
            border-color: #C4E8CA;
            color: #175225;
        }

        .alert-danger {
            background-color: #FDEEEF;
            border-color: #F9CBCD;
            color: #8C1C1C;
        }

        .alert-info {
            background-color: #EFF7FC;
            border-color: #CCE5F7;
            color: #0E507A;
        }

        /* Footer */
        .footer-public {
            background-color: #FFFFFF;
            border-top: 1px solid var(--border-krem);
            color: var(--text-muted);
            font-size: 0.88rem;
            margin-top: auto;
        }

        .footer-public h6 {
            color: var(--text-dark);
            font-weight: 700;
            font-size: 0.92rem;
            margin-bottom: 0.9rem;
        }

        .footer-public a:not(.btn) {
            color: #5C554E;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .footer-public a:not(.btn):hover {
            color: var(--primary-bata);
        }

        /* Lightbox & Image Helpers */
        .room-img-hover {
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .room-card:hover .room-img-hover {
            transform: scale(1.04);
        }
    </style>
    @yield('styles')
</head>
<body>

<!-- Navbar Publik -->
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
  <div class="container-fluid px-3 px-md-4 px-xl-5">
    <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('public.kamar') }}">
      <div class="navbar-brand-mark">
        <i class="bi bi-building"></i>
      </div>
      <div>
        <div class="navbar-brand-text">KOS RESIDEN</div>
        <div class="navbar-brand-sub">Sistem Sewa Hunian Modern</div>
      </div>
    </a>
    
    <button class="navbar-toggler border-0 shadow-none px-2" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavMenu" aria-controls="publicNavMenu" aria-expanded="false" aria-label="Toggle navigation">
      <i class="bi bi-list fs-2 text-dark"></i>
    </button>
    
    <div class="collapse navbar-collapse" id="publicNavMenu">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-1 gap-lg-2 my-2 my-lg-0">
          <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('public.kamar') ? 'active' : '' }}" href="{{ route('public.kamar') }}">
                  <i class="bi bi-grid me-1"></i> Katalog Kamar
              </a>
          </li>
          <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('public.pengajuan.form') ? 'active' : '' }}" href="{{ route('public.pengajuan.form') }}">
                  <i class="bi bi-pencil-square me-1"></i> Ajukan Sewa
              </a>
          </li>
          <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('public.pengajuan.lacak*') ? 'active' : '' }}" href="{{ route('public.pengajuan.lacak') }}">
                  <i class="bi bi-search me-1"></i> Lacak Pengajuan
              </a>
          </li>
          
          <li class="nav-item ms-lg-2 pt-2 pt-lg-0">
              @auth
                  <a class="btn btn-primary btn-sm px-3 d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                      <i class="bi bi-speedometer2"></i> Dashboard Saya
                  </a>
              @else
                  <a class="btn btn-outline-primary btn-sm px-3 d-flex align-items-center gap-2" href="{{ route('login') }}">
                      <i class="bi bi-box-arrow-in-right"></i> Masuk Akun
                  </a>
              @endauth
          </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Content Area -->
<div class="public-content-wrapper container-fluid my-4 px-3 px-md-4 px-xl-5">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4 d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-check-circle-fill fs-5 mt-n1 text-success"></i>
            <div class="flex-grow-1">{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4 d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 mt-n1 text-danger"></i>
            <div class="flex-grow-1">{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @yield('content')
</div>

<!-- Footer Publik Profesional -->
<footer class="footer-public py-5 mt-5">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <div class="row g-4 justify-content-between mb-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="navbar-brand-mark" style="width: 32px; height: 32px; font-size: 0.95rem;">
                        <i class="bi bi-building"></i>
                    </div>
                    <span class="fw-bold fs-6 text-dark">KOS RESIDEN</span>
                </div>
                <p class="text-muted small mb-3 leading-relaxed">
                    Hunian kos modern, nyaman, dan transparan dengan informasi ketersediaan kamar serta pengajuan sewa online langsung tanpa perantara.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-white text-muted border"><i class="bi bi-door-open me-1"></i>Katalog Terkini</span>
                    <span class="badge bg-white text-muted border"><i class="bi bi-file-earmark-check me-1"></i>Sewa Online</span>
                    <span class="badge bg-white text-muted border"><i class="bi bi-shield-check me-1"></i>Tanpa Perantara</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <h6>Navigasi</h6>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <li class="mb-2"><a href="{{ route('public.kamar') }}">Katalog Kamar</a></li>
                    <li class="mb-2"><a href="{{ route('public.pengajuan.form') }}">Formulir Sewa</a></li>
                    <li class="mb-2"><a href="{{ route('public.pengajuan.lacak') }}">Lacak Status Pengajuan</a></li>
                    <li class="mb-2"><a href="{{ route('login') }}">Portal Penghuni</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-3 col-6">
                <h6>Tipe Kamar</h6>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <li class="mb-2"><span class="text-muted">Kamar Tipe Standar</span></li>
                    <li class="mb-2"><span class="text-muted">Kamar Tipe Standar AC</span></li>
                    <li class="mb-2"><span class="text-muted">Kamar Tipe VIP / Deluxe</span></li>
                    <li class="mb-2"><span class="text-muted">Sewa Bulanan &amp; Tahunan</span></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6>Layanan &amp; Bantuan</h6>
                <p class="small text-muted mb-2">Butuh informasi lebih lanjut atau ingin survei lokasi langsung?</p>
                <div class="p-3 bg-light rounded-3 border mb-2" style="border-color: var(--border-krem) !important;">
                    <div class="small fw-semibold text-dark mb-1"><i class="bi bi-clock me-1"></i> Jam Operasional Pengelola</div>
                    <div class="small text-muted">Setiap Hari: 08.00 - 20.00 WIB</div>
                </div>
                <a href="{{ route('public.pengajuan.form') }}" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-send me-1"></i> Ajukan Sewa Online
                </a>
            </div>
        </div>

        <div class="pt-4 border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-muted" style="border-color: var(--border-subtle) !important;">
            <div>&copy; {{ date('Y') }} Kos Residen. Seluruh hak cipta dilindungi.</div>
            <div class="d-flex gap-3">
                <span>Manajemen Sewa Properti &bull; Versi 2.0</span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5.3.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@yield('scripts')
</body>
</html>
