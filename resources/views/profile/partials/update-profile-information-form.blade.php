<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="mb-3">
        <label class="form-label fw-semibold small text-muted">Peran Akun</label>
        <div>
            <span class="badge bg-secondary text-capitalize px-3 py-2 fs-6">{{ $user->role }}</span>
            <span class="text-muted small ms-2">(Ditetapkan oleh sistem)</span>
        </div>
    </div>

    <div class="mb-3">
        <label for="nama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
        <input id="nama" name="nama" type="text"
               class="form-control @error('nama') is-invalid @enderror"
               value="{{ old('nama', $user->nama) }}"
               required autofocus autocomplete="name">
        @error('nama')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
        <input id="email" name="email" type="email"
               class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email', $user->email) }}"
               required autocomplete="username">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="alert alert-warning mt-2 small py-2 px-3">
                Alamat email Anda belum diverifikasi.
                <button form="send-verification" class="btn btn-link btn-sm p-0 align-baseline">Kirim ulang tautan verifikasi</button>
            </div>
        @endif
    </div>

    <div class="pt-2">
        <button type="submit" class="btn btn-primary px-4">Simpan Profil</button>
    </div>
</form>

@if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
    <form id="send-verification" method="post" action="{{ route('verification.send') }}" class="d-none">
        @csrf
    </form>
@endif
