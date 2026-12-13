<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kos Residen – Atur Password Baru</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-bata: #B85042;
            --primary-bata-hover: #9C4034;
            --bg-cream: #FBF9F5;
            --text-dark: #1F2937;
            --border-color: #E5E7EB;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #FBF9F5 0%, #F3EFE7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
            color: var(--text-dark);
        }
        .auth-card {
            max-width: 440px;
            width: 100%;
            border-radius: 16px;
            border: 1px solid rgba(184, 80, 66, 0.14);
            box-shadow: 0 10px 30px rgba(31, 41, 55, 0.08);
            background-color: #FFFFFF;
        }
        .navbar-brand-mark {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: linear-gradient(135deg, #B85042, #9C4034);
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
        }
        .btn-bata:hover {
            background-color: var(--primary-bata-hover);
            border-color: var(--primary-bata-hover);
            color: #FFFFFF;
        }
    </style>
</head>
<body>
<div class="auth-card p-4 p-md-5">
    <div class="text-center mb-4">
        <div class="navbar-brand-mark mb-2"><i class="bi bi-shield-lock"></i></div>
        <h5 class="fw-bold mb-1">Atur Password Baru</h5>
        <p class="text-muted small mb-0">Masukkan password baru untuk akun Pemilik Kos Residen.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold small">Email</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                       class="form-control border-start-0 @error('email') is-invalid @enderror"
                       required autofocus autocomplete="username">
            </div>
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold small">Password Baru</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock"></i></span>
                <input id="password" type="password" name="password"
                       class="form-control border-start-0 @error('password') is-invalid @enderror"
                       required autocomplete="new-password">
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label fw-semibold small">Konfirmasi Password Baru</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock-fill"></i></span>
                <input id="password_confirmation" type="password" name="password_confirmation"
                       class="form-control border-start-0 @error('password_confirmation') is-invalid @enderror"
                       required autocomplete="new-password">
            </div>
            @error('password_confirmation')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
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
