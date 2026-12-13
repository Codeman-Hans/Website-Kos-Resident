@extends('layouts.main')
@section('title', 'Tambah Akun Admin')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">
        <!-- Back button -->
        <div class="mb-3">
            <a href="{{ route('pemilik.admin.index') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Admin
            </a>
        </div>

        <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4 d-flex align-items-center gap-2" style="border-bottom: 1px solid var(--border-color);">
                <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Tambah Akun Admin Baru</h5>
                    <small class="text-muted">Buat akun untuk staf pengelola operasional kos</small>
                </div>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('pemilik.admin.store') }}" method="POST">
                    @csrf
                    <!-- Nama Lengkap -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Nama Lengkap Admin <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-person"></i></span>
                            <input type="text" name="nama" class="form-control border-start-0 @error('nama') is-invalid @enderror" value="{{ old('nama') }}" placeholder="Contoh: Staff Kos" required>
                        </div>
                        @error('nama') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Email -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Alamat Email <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="admin@example.com" required>
                        </div>
                        @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Password Awal -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Password Awal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter..." required>
                        </div>
                        <small class="text-muted d-block mt-1">Admin wajib mengganti password saat login pertama kali.</small>
                        @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Switch Status Aktif -->
                    <div class="mb-4 p-3 rounded" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActiveCheck" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-dark" for="isActiveCheck">Akun Langsung Aktif</label>
                        </div>
                        <small class="text-muted d-block mt-1">Jika dimatikan, admin tidak dapat login ke sistem.</small>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="submit" class="btn text-white px-4 py-2 shadow-sm" style="background-color: var(--brand); border-radius: 8px; font-weight: 600;">
                            <i class="bi bi-check-lg me-1"></i>Simpan Akun Admin
                        </button>
                        <a href="{{ route('pemilik.admin.index') }}" class="btn btn-outline-secondary px-4 py-2" style="border-radius: 8px;">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
