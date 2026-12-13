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
            --sidebar-bg: #20252D;
            --sidebar-header: #191D24;
            --sidebar-footer: #171B21;
            --sidebar-hover: rgba(255, 255, 255, 0.08);
            --sidebar-text: #94A3B8;
            --sidebar-text-active: #FFFFFF;
            --sidebar-width: 260px;
            --sidebar-width-collapsed: 74px;
            --topbar-height: 64px;
            --brand: #B85042;
            --brand-hover: #9E3D30;
            --brand-dark: #842E23;
            --brand-soft: #F7EBE8;
            --brand-subtle: #FAF2F0;
            --cream: #FBF9F5;
            --border-color: #EAE4D9;
            --text-dark: #24201D;
            --text-muted: #6E6862;
            --shadow-subtle: 0 2px 8px rgba(36, 32, 29, 0.04);
            --shadow-card: 0 4px 14px rgba(36, 32, 29, 0.05);
            --shadow-hover: 0 8px 24px rgba(36, 32, 29, 0.08);
        }

        body {
            background-color: var(--bg-krem);
            color: var(--text-dark);
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
            overflow-x: hidden;
        }

        /* App Layout Architecture */
        .app-layout {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Sidebar Styling */
        .app-sidebar {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            color: var(--sidebar-text);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1040;
            transition: width 0.25s cubic-bezier(0.16, 1, 0.3, 1), transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
        }

        .sidebar-header {
            height: var(--topbar-height);
            background-color: var(--sidebar-header);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .navbar-brand-mark {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary-bata), var(--primary-bata-dark));
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 1.15rem;
            box-shadow: 0 3px 8px rgba(184, 80, 66, 0.3);
            flex-shrink: 0;
        }

        .sidebar-brand-text {
            line-height: 1.15;
            transition: opacity 0.2s ease;
            white-space: nowrap;
            overflow: hidden;
        }

        .sidebar-brand-text .brand-title {
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #FFFFFF;
            font-size: 1.05rem;
        }

        .sidebar-brand-text .brand-subtitle {
            font-size: 0.68rem;
            font-weight: 600;
            color: #94A3B8;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .sidebar-body {
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 1rem 0.75rem;
        }

        .sidebar-nav-header {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748B;
            padding: 0.75rem 0.65rem 0.35rem 0.65rem;
            white-space: nowrap;
        }

        .sidebar-nav .nav-link {
            color: var(--sidebar-text);
            font-size: 0.88rem;
            font-weight: 500;
            padding: 0.55rem 0.75rem;
            border-radius: 9px;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 0.2rem;
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
            white-space: nowrap;
            text-decoration: none;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.1rem;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar-nav .nav-link:hover {
            color: #FFFFFF;
            background-color: var(--sidebar-hover);
            transform: translateX(2px);
        }

        .sidebar-nav .nav-link.active {
            color: #FFFFFF;
            background-color: var(--primary-bata);
            font-weight: 600;
            box-shadow: 0 3px 10px rgba(184, 80, 66, 0.35);
        }

        .sidebar-footer {
            background-color: var(--sidebar-footer);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding: 0.85rem 1rem;
        }

        /* Main Content Wrapper */
        .app-main {
            flex: 1 1 auto;
            margin-left: var(--sidebar-width);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            min-width: 0;
            transition: margin-left 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Top Header App Bar */
        .app-topbar {
            height: var(--topbar-height);
            background-color: #FFFFFF;
            border-bottom: 1px solid var(--border-krem);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
        }

        .page-content-area {
            flex: 1 0 auto;
            padding: 1.75rem 1.5rem;
            animation: fadeInContent 0.22s ease-out;
        }

        @keyframes fadeInContent {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Desktop Sidebar Collapsed State */
        @media (min-width: 992px) {
            .sidebar-collapsed .app-sidebar {
                width: var(--sidebar-width-collapsed);
            }

            .sidebar-collapsed .sidebar-brand-text,
            .sidebar-collapsed .sidebar-nav-header,
            .sidebar-collapsed .nav-text,
            .sidebar-collapsed .user-details {
                display: none !important;
            }

            .sidebar-collapsed .sidebar-nav .nav-link {
                justify-content: center;
                padding: 0.65rem 0;
                margin-bottom: 0.35rem;
            }

            .sidebar-collapsed .sidebar-nav .nav-link i {
                margin: 0;
                font-size: 1.25rem;
            }

            .sidebar-collapsed .app-main {
                margin-left: var(--sidebar-width-collapsed);
            }
        }

        /* Mobile Drawer State (< 992px) */
        @media (max-width: 991.98px) {
            .app-sidebar {
                transform: translateX(-100%);
            }

            .app-main {
                margin-left: 0 !important;
            }

            body.sidebar-mobile-open .app-sidebar {
                transform: translateX(0);
            }

            .sidebar-backdrop {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(15, 23, 42, 0.55);
                backdrop-filter: blur(2px);
                z-index: 1030;
                transition: opacity 0.25s ease;
            }

            body.sidebar-mobile-open .sidebar-backdrop {
                display: block;
            }
        }

        /* Tipografi & Heading */
        h1, h2, h3, h4, h5, h6 {
            color: var(--text-dark);
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        /* Tombol & Komponen */
        .btn {
            border-radius: 9px;
            font-weight: 600;
            font-size: 0.86rem;
            padding: 0.5rem 1rem;
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-primary {
            background-color: var(--primary-bata);
            border-color: var(--primary-bata);
            color: #FFFFFF;
            box-shadow: 0 2px 6px rgba(184, 80, 66, 0.2);
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: var(--primary-bata-hover) !important;
            border-color: var(--primary-bata-hover) !important;
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(184, 80, 66, 0.3);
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

        /* Card & Table Styling */
        .card {
            border: 1px solid var(--border-krem) !important;
            border-radius: 14px;
            background-color: #FFFFFF;
            box-shadow: var(--shadow-card);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .form-select {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .form-select::picker-icon {
            display: none;
        }

        .table-responsive {
            border-radius: 12px;
        }

        .table {
            color: var(--text-dark);
            margin-bottom: 0;
        }

        .table th {
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748B;
            border-bottom: 1px solid var(--border-krem);
            padding: 0.85rem 1rem;
            white-space: nowrap;
        }

        .table td {
            font-size: 0.88rem;
            padding: 0.85rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-subtle);
        }

        .table-compact th,
        .table-compact td {
            padding: 0.7rem 0.6rem;
        }

        a {
            transition: color 0.15s ease;
        }

        .alert {
            transition: opacity 0.2s ease;
        }

        .table-hover tbody tr {
            transition: background-color 0.12s ease;
        }

        .table-hover tbody tr:hover {
            background-color: #F8F5EE;
        }

        /* Badges */
        .badge {
            font-weight: 600;
            border-radius: 7px;
            padding: 0.42em 0.7em;
            font-size: 0.74rem;
            letter-spacing: 0.01em;
        }

        .badge.bg-success, .badge-kamar-tersedia {
            background-color: #EBF7EE !important;
            color: #1E6B30 !important;
            border: 1px solid #C4E8CA;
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

        .badge.bg-primary {
            background-color: #EFF7FC !important;
            color: #0E507A !important;
            border: 1px solid #CCE5F7;
        }

        .badge.bg-info {
            background-color: #E6F8F9 !important;
            color: #007785 !important;
            border: 1px solid #B8EBF0;
        }

        .badge.bg-secondary, .badge-kamar-terisi {
            background-color: #F1EFF9 !important;
            color: #4C4475 !important;
            border: 1px solid #DCD8EE;
        }

        /* Alert Notifikasi */
        .alert {
            border-radius: 12px;
            border-width: 1px;
            font-size: 0.9rem;
            padding: 0.85rem 1.15rem;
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
        .footer-custom {
            background-color: #FFFFFF;
            border-top: 1px solid var(--border-krem);
            color: #7A7268;
            font-size: 0.84rem;
        }

        /* Reduced Motion */
        @media (prefers-reduced-motion: reduce) {
            .page-content-area {
                animation: none !important;
            }
            .app-sidebar,
            .app-main,
            .btn,
            .sidebar-nav .nav-link {
                transition: none !important;
            }
        }

        /* Print Friendly */
        @media print {
            .app-sidebar,
            .app-topbar,
            .footer-custom,
            .alert,
            .btn,
            .no-print {
                display: none !important;
            }

            body {
                background-color: #FFFFFF !important;
                color: #000000 !important;
                font-size: 11pt;
            }

            .app-main {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
            }

            .table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            .table th, .table td {
                border: 1px solid #CCCCCC !important;
                padding: 6px 8px !important;
                color: #000000 !important;
            }
        }
    </style>
    @yield('styles')
</head>
<body>

<div class="app-layout" id="appLayout">
    <!-- Mobile Backdrop -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- App Vertical Sidebar (#20252D) -->
    <aside class="app-sidebar" id="appSidebar">
        <!-- Sidebar Brand Header -->
        <div class="sidebar-header">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                <div class="navbar-brand-mark">
                    <i class="bi bi-building"></i>
                </div>
                <div class="sidebar-brand-text">
                    <div class="brand-title">KOS RESIDEN</div>
                    <div class="brand-subtitle">Management Suite</div>
                </div>
            </a>
            <button type="button" class="btn btn-sm text-secondary d-lg-none p-1" id="closeSidebarBtn" aria-label="Tutup Menu">
                <i class="bi bi-x-lg fs-5"></i>
            </button>
        </div>

        <!-- Sidebar Navigation -->
        <div class="sidebar-body">
            @auth
                @if(auth()->user()->isAdmin())
                    {{-- Role Admin --}}
                    <div class="sidebar-nav-header">OPERASIONAL UTAMA</div>
                    <nav class="sidebar-nav">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span class="nav-text">Dashboard</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('kamar.*') ? 'active' : '' }}" href="{{ route('kamar.index') }}">
                            <i class="bi bi-door-open"></i>
                            <span class="nav-text">Kamar</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('galeri_properti.*') ? 'active' : '' }}" href="{{ route('galeri_properti.index') }}">
                            <i class="bi bi-images"></i>
                            <span class="nav-text">Galeri Properti</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pengajuan.*') ? 'active' : '' }}" href="{{ route('pengajuan.index') }}">
                            <i class="bi bi-file-earmark-person"></i>
                            <span class="nav-text">Pengajuan Sewa</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('penghuni.*') ? 'active' : '' }}" href="{{ route('penghuni.index') }}">
                            <i class="bi bi-people"></i>
                            <span class="nav-text">Penghuni</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('sewa.*') ? 'active' : '' }}" href="{{ route('sewa.index') }}">
                            <i class="bi bi-key"></i>
                            <span class="nav-text">Kontrak Sewa</span>
                        </a>
                    </nav>

                    <div class="sidebar-nav-header mt-3">KEUANGAN &amp; LAYANAN</div>
                    <nav class="sidebar-nav">
                        <a class="nav-link {{ request()->routeIs('pembayaran_sewa.*') ? 'active' : '' }}" href="{{ route('pembayaran_sewa.index') }}">
                            <i class="bi bi-wallet2"></i>
                            <span class="nav-text">Pembayaran Sewa</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('monitoring.*') ? 'active' : '' }}" href="{{ route('monitoring.pembayaran') }}">
                            <i class="bi bi-calendar-check"></i>
                            <span class="nav-text">Monitoring Pembayaran</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('tagihan_listrik.*') ? 'active' : '' }}" href="{{ route('tagihan_listrik.index') }}">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="nav-text">Tagihan Listrik</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('komplain_fasilitas.*') ? 'active' : '' }}" href="{{ route('komplain_fasilitas.index') }}">
                            <i class="bi bi-chat-square-text"></i>
                            <span class="nav-text">Komplain Fasilitas</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pengeluaran_kos.*') ? 'active' : '' }}" href="{{ route('pengeluaran_kos.index') }}">
                            <i class="bi bi-cash-coin"></i>
                            <span class="nav-text">Pengeluaran Kos</span>
                        </a>
                    </nav>

                @elseif(auth()->user()->isPemilik())
                    {{-- Role Pemilik --}}
                    <div class="sidebar-nav-header">EKSEKUTIF PEMILIK</div>
                    <nav class="sidebar-nav">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span class="nav-text">Dashboard</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pemilik.laporan') ? 'active' : '' }}" href="{{ route('pemilik.laporan') }}">
                            <i class="bi bi-graph-up-arrow"></i>
                            <span class="nav-text">Laporan Keuangan</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pemilik.kamar') ? 'active' : '' }}" href="{{ route('pemilik.kamar') }}">
                            <i class="bi bi-door-open"></i>
                            <span class="nav-text">Rekap Kamar</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pemilik.penghuni') ? 'active' : '' }}" href="{{ route('pemilik.penghuni') }}">
                            <i class="bi bi-people"></i>
                            <span class="nav-text">Rekap Penghuni</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pemilik.admin.*') ? 'active' : '' }}" href="{{ route('pemilik.admin.index') }}">
                            <i class="bi bi-person-gear"></i>
                            <span class="nav-text">Kelola Admin</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('pengeluaran_kos.*') ? 'active' : '' }}" href="{{ route('pengeluaran_kos.index') }}">
                            <i class="bi bi-cash-coin"></i>
                            <span class="nav-text">Pengeluaran Kos</span>
                        </a>
                    </nav>

                @elseif(auth()->user()->isPenghuni())
                    {{-- Role Penghuni --}}
                    <div class="sidebar-nav-header">PORTAL PENGHUNI</div>
                    <nav class="sidebar-nav">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            <span class="nav-text">Dashboard</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('portal.pembayaran.*') ? 'active' : '' }}" href="{{ route('portal.pembayaran.create') }}">
                            <i class="bi bi-wallet2"></i>
                            <span class="nav-text">Bayar Sewa</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('portal.tagihan.*') ? 'active' : '' }}" href="{{ route('portal.tagihan.index') }}">
                            <i class="bi bi-lightning-charge"></i>
                            <span class="nav-text">Tagihan Listrik</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('portal.komplain.*') ? 'active' : '' }}" href="{{ route('portal.komplain.create') }}">
                            <i class="bi bi-chat-square-text"></i>
                            <span class="nav-text">Lapor Komplain</span>
                        </a>
                    </nav>
                @endif
            @endauth
        </div>

        <!-- Sidebar User Footer -->
        @auth
        <div class="sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 overflow-hidden user-details">
                    <div class="rounded-circle bg-secondary bg-opacity-25 d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 34px; height: 34px; font-weight: 700; font-size: 0.85rem;">
                        {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-white small fw-semibold text-truncate">{{ auth()->user()->nama }}</div>
                        <span class="badge bg-secondary text-capitalize px-1.5 py-0.5" style="font-size: 0.65rem;">{{ auth()->user()->role }}</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-link text-secondary p-1" title="Logout dari Akun">
                        <i class="bi bi-box-arrow-right fs-5"></i>
                    </button>
                </form>
            </div>
        </div>
        @endauth
    </aside>

    <!-- Main Content Panel Area -->
    <div class="app-main">
        <!-- Top App Bar Navigation -->
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-2">
                <!-- Mobile Open Drawer Button -->
                <button type="button" class="btn btn-sm btn-light border d-lg-none" id="openSidebarBtn" aria-label="Buka Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>

                <!-- Desktop Collapse/Expand Sidebar Toggle -->
                <button type="button" class="btn btn-sm btn-light border d-none d-lg-inline-flex align-items-center justify-content-center" id="desktopToggleSidebarBtn" title="Ciutkan / Lebarkan Sidebar">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>

                <!-- Location / Brand Pill -->
                <div class="d-none d-sm-flex align-items-center gap-2">
                    <span class="badge" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                        <i class="bi bi-building me-1"></i>Kos Residen
                    </span>
                    <span class="text-muted small">&bull;</span>
                    <span class="text-muted small text-capitalize fw-medium">Panel {{ auth()->user()->role ?? 'Akun' }}</span>
                </div>
            </div>

            <!-- Topbar Right Controls -->
            <div class="d-flex align-items-center gap-2">
                @auth
                    {{-- Tombol WhatsApp Khusus Penghuni --}}
                    @if(auth()->user()->isPenghuni())
                        @php
                            $waNumber = preg_replace('/\D+/', '', config('payment.admin_whatsapp', ''));
                        @endphp
                        @if($waNumber)
                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success d-flex align-items-center gap-1 shadow-xs">
                                <i class="bi bi-whatsapp"></i> <span class="d-none d-md-inline">Hubungi Admin</span>
                            </a>
                        @else
                            <span class="btn btn-sm btn-outline-secondary disabled">WhatsApp admin belum diatur</span>
                        @endif
                    @endif

                    <!-- User Profile Button -->
                    <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-light border d-flex align-items-center gap-1.5 {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
                        <i class="bi bi-person text-secondary"></i>
                        <span class="d-none d-md-inline fw-semibold text-dark">{{ auth()->user()->nama }}</span>
                    </a>

                    <!-- Direct Logout Form -->
                    <form method="POST" action="{{ route('logout') }}" class="d-inline m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-2.5" title="Logout">
                            <i class="bi bi-box-arrow-right"></i>
                            <span class="d-none d-md-inline">Logout</span>
                        </button>
                    </form>
                @endauth
            </div>
        </header>

        <!-- Dynamic Page Content -->
        <main class="page-content-area container-fluid">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4 d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                    <div class="flex-grow-1">{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4 d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                    <div class="flex-grow-1">{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="fw-bold mb-1 d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle-fill text-danger fs-5"></i>
                        <span>Terjadi kesalahan pada input data:</span>
                    </div>
                    <ul class="mb-0 ps-4 small">
                        @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="footer-custom py-3 text-center">
            <div class="container-fluid px-3">
                <span>&copy; {{ date('Y') }} Kos Residen. Sistem Manajemen Sewa &amp; Hunian Terpadu.</span>
            </div>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const appLayout = document.getElementById('appLayout');
    const openSidebarBtn = document.getElementById('openSidebarBtn');
    const closeSidebarBtn = document.getElementById('closeSidebarBtn');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const desktopToggleBtn = document.getElementById('desktopToggleSidebarBtn');

    // Mobile drawer toggle
    function openMobileSidebar() {
        document.body.classList.add('sidebar-mobile-open');
    }

    function closeMobileSidebar() {
        document.body.classList.remove('sidebar-mobile-open');
    }

    if (openSidebarBtn) openSidebarBtn.addEventListener('click', openMobileSidebar);
    if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', closeMobileSidebar);
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeMobileSidebar);

    // Desktop collapsible toggle with localStorage memory
    if (desktopToggleBtn && appLayout) {
        const savedCollapsed = localStorage.getItem('kos_residen_sidebar_collapsed') === 'true';
        if (savedCollapsed && window.innerWidth >= 992) {
            appLayout.classList.add('sidebar-collapsed');
        }

        desktopToggleBtn.addEventListener('click', function () {
            appLayout.classList.toggle('sidebar-collapsed');
            const isCollapsed = appLayout.classList.contains('sidebar-collapsed');
            localStorage.setItem('kos_residen_sidebar_collapsed', isCollapsed);
        });
    }
});
</script>
@stack('scripts')
</body>
</html>
