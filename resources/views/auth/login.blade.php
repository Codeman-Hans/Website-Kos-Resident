<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kos Residen – Masuk Akun</title>
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-bata: #B85042;
            --primary-bata-hover: #9E3D30;
            --bg-krem: #FBF9F5;
            --border-krem: #EAE4D9;
            --text-dark: #2D3748;
        }

        body {
            background-color: var(--bg-krem);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            border-radius: 16px;
            border: 1px solid var(--border-krem);
            background-color: #FFFFFF;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
        }

        .login-header {
            text-align: center;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-krem);
        }

        .navbar-brand-mark {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--primary-bata), #842E23);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 1.3rem;
            box-shadow: 0 4px 12px rgba(184, 80, 66, 0.28);
        }

        .btn-bata {
            background-color: var(--primary-bata);
            border-color: var(--primary-bata);
            color: #FFFFFF;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .btn-bata:hover,
        .btn-bata:focus,
        .btn-bata:active {
            background-color: var(--primary-bata-hover) !important;
            border-color: var(--primary-bata-hover) !important;
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(184, 80, 66, 0.25);
        }

        .password-toggle-btn {
            width: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #FFFFFF;
            border: 1px solid #dee2e6;
            border-left: 1px solid #dee2e6;
            color: #6c757d;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .password-toggle-btn:hover {
            background-color: #f8f9fa;
            color: var(--text-dark);
        }

        .password-toggle-btn:focus-visible {
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(184, 80, 66, 0.22);
            z-index: 3;
        }
    </style>
</head>
<body>
<div class="login-card p-4 p-md-5">
    <div class="login-header mb-4">
        <a href="{{ route('public.kamar') }}" class="d-inline-flex flex-column align-items-center text-decoration-none mb-1">
            <div class="navbar-brand-mark mb-2">
                <i class="bi bi-building"></i>
            </div>
            <div class="fw-bold fs-4" style="color: var(--text-dark); letter-spacing: -0.02em;">KOS RESIDEN</div>
            <div class="small text-muted" style="font-size: 0.72rem; letter-spacing: 0.05em; text-transform: uppercase;">Sistem Sewa Hunian Modern</div>
        </a>
        <p class="text-muted small mb-0 mt-2">Masuk ke portal Pengelola (Pemilik &amp; Admin) atau Penghuni Kos</p>
    </div>

    @if(session('status'))
        <div class="alert alert-info py-2 px-3 small mb-3 border-0" style="background-color: #EFF6FF; color: #1E40AF; border-radius: 8px;">
            <i class="bi bi-info-circle me-1"></i>{{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 px-3 small mb-3 border-0" style="background-color: #FEE2E2; color: #DC2626; border-radius: 8px;">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold small">Alamat Email</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" name="email"
                       class="form-control border-start-0 @error('email') is-invalid @enderror"
                       value="{{ old('email') }}"
                       placeholder="nama@email.com"
                       required autofocus autocomplete="username">
            </div>
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold small">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-shield-lock"></i></span>
                <input id="password" type="password" name="password"
                       class="form-control border-start-0 border-end-0 @error('password') is-invalid @enderror"
                       placeholder="Masukkan password Anda"
                       required autocomplete="current-password">
                <button type="button" id="togglePasswordBtn" class="btn password-toggle-btn" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan atau sembunyikan password">
                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4 d-flex justify-content-between align-items-center gap-2">
            <div class="form-check mb-0">
                <input type="checkbox" class="form-check-input" id="remember_me" name="remember">
                <label class="form-check-label small text-secondary" for="remember_me">Ingat Saya di Perangkat Ini</label>
            </div>
            @if(config('mail.default') === 'smtp' && filled(config('mail.mailers.smtp.host')) && filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')))
                <a href="{{ route('password.request') }}" class="small text-decoration-none fw-semibold" style="color: var(--primary-bata);">
                    Lupa Password?
                </a>
            @endif
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-bata py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i>Masuk ke Sistem
            </button>
        </div>
    </form>

    <div class="text-center mt-3 pt-3 border-top">
        <a href="{{ route('public.kamar') }}" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Kamar
        </a>
    </div>
</div>
<script>
    (function () {
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (!passwordInput || !toggleBtn || !toggleIcon) return;

        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    })();
</script>
</body>
</html>
