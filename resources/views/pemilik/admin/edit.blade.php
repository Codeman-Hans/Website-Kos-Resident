@extends('layouts.main')
@section('title', 'Edit Akun Admin')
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
                    <i class="bi bi-pencil-square"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Edit Akun Admin</h5>
                    <small class="text-muted">Perbarui data atau reset password akun {{ $admin->nama }}</small>
                </div>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('pemilik.admin.update', $admin->id) }}" method="POST">
                    @csrf @method('PUT')

                    <!-- Nama Lengkap -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Nama Lengkap Admin <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-person"></i></span>
                            <input type="text" name="nama" class="form-control border-start-0 @error('nama') is-invalid @enderror" value="{{ old('nama', $admin->nama) }}" required>
                        </div>
                        @error('nama') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Email -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Alamat Email <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 @error('email') is-invalid @enderror" value="{{ old('email', $admin->email) }}" required>
                        </div>
                        @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Reset Password (Opsional) -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Reset Password <span class="text-muted fw-normal">(Opsional)</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 @error('password') is-invalid @enderror" placeholder="Kosongkan jika tidak ingin mengubah password...">
                        </div>
                        <small class="text-muted d-block mt-1">Isi minimal 8 karakter jika ingin mengatur ulang password admin.</small>
                        @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Switch Status Aktif -->
                    <div class="mb-4 p-3 rounded" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="is_active" id="isActiveCheck" value="1" {{ old('is_active', $admin->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-dark" for="isActiveCheck">Status Akun Aktif</label>
                        </div>
                        <small class="text-muted d-block mt-1">Jika dinonaktifkan, admin akan langsung diblokir dan di-logout dari sistem.</small>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="submit" class="btn text-white px-4 py-2 shadow-sm" style="background-color: var(--brand); border-radius: 8px; font-weight: 600;">
                            <i class="bi bi-check-lg me-1"></i>Update Akun Admin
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
