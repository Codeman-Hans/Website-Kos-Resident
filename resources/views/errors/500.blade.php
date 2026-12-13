<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 Terjadi Kesalahan Server – Kos Residen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #FBF9F5;
            color: #24201D;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .brand-mark {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, #B85042, #842E23);
            border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            color: #FFFFFF; font-size: 1.2rem;
        }
        .btn-bata {
            background-color: #B85042; border-color: #B85042; color: #FFFFFF;
            border-radius: 10px; font-weight: 600;
        }
        .btn-bata:hover { background-color: #9E3D30; border-color: #9E3D30; color: #FFFFFF; }
    </style>
</head>
<body>
    <div class="card border-0 shadow-sm text-center p-4 p-md-5" style="max-width: 480px; width: 100%; border-radius: 18px; border: 1px solid #EAE4D9 !important;">
        <div class="d-inline-flex align-items-center justify-content-center gap-2 mb-4 mx-auto">
            <div class="brand-mark"><i class="bi bi-building"></i></div>
            <span class="fw-bold fs-5 text-dark">KOS RESIDEN</span>
        </div>
        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 68px; height: 68px; background-color: #FFF7EB; color: #B85042;">
            <i class="bi bi-exclamation-triangle fs-2"></i>
        </div>
        <div class="fw-bold small text-uppercase mb-1" style="color: #B85042; letter-spacing: 0.08em;">Error 500</div>
        <h1 class="h4 fw-bold mb-2">Terjadi Gangguan Sistem</h1>
        <p class="text-muted small mb-4">
            Maaf, server mengalami kendala sementara saat memproses permintaan Anda. Silakan coba beberapa saat lagi.
        </p>
        <div class="d-grid gap-2">
            <a href="{{ url('/') }}" class="btn btn-bata py-2">
                <i class="bi bi-house-door me-1"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</body>
</html>
