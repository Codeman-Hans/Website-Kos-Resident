<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kos Residen – Ganti Password</title>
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

        .auth-card {
            width: 100%;
            max-width: 440px;
            border-radius: 16px;
            border: 1px solid var(--border-krem);
            background-color: #FFFFFF;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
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
    </style>
</head>
<body>
<div class="auth-card p-4 p-md-5">
    <div class="text-center mb-4 pb-3 border-bottom">
        <a href="{{ route('public.kamar') }}" class="d-inline-flex flex-column align-items-center text-decoration-none mb-2">
            <div class="navbar-brand-mark mb-2">
                <i class="bi bi-building"></i>
            </div>
            <div class="fw-bold fs-4" style="color: var(--text-dark); letter-spacing: -0.02em;">KOS RESIDEN</div>
            <div class="small text-muted" style="font-size: 0.72rem; letter-spacing: 0.05em; text-transform: uppercase;">Sistem Sewa Hunian Modern</div>
        </a>
        <h4 class="fw-bold mb-1 mt-2" style="color: var(--primary-bata);">Ganti Password</h4>
        <p class="text-muted small mb-0">
            Demi keamanan, Anda wajib mengganti password sebelum melanjutkan.
            Password baru minimal 8 karakter dan harus berbeda dari yang lama.
        </p>
    </div>

    @if(session('warning'))
        <div class="alert alert-warning py-2 px-3 small mb-3 border-0" style="background-color: #FEF3C7; color: #92400E; border-radius: 8px;">
            <i class="bi bi-exclamation-triangle me-1"></i>{{ session('warning') }}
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

    <form method="POST" action="{{ route('password.change.store') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label fw-semibold small">Password Saat Ini</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-key"></i></span>
                <input type="password" name="current_password" class="form-control border-start-0 @error('current_password') is-invalid @enderror"
                       autocomplete="current-password" required>
            </div>
            @error('current_password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold small">Password Baru <span class="text-muted fw-normal">(min. 8 karakter)</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control border-start-0 @error('password') is-invalid @enderror"
                       autocomplete="new-password" required>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold small">Konfirmasi Password Baru</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock-fill"></i></span>
                <input type="password" name="password_confirmation" class="form-control border-start-0"
                       autocomplete="new-password" required>
            </div>
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-bata py-2">
                <i class="bi bi-check2-circle me-1"></i>Simpan Password Baru
            </button>
        </div>
    </form>
</div>
</body>
</html>
