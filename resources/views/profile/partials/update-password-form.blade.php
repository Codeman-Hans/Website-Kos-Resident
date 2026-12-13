<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <div class="mb-3">
        <label for="update_password_current_password" class="form-label fw-semibold">Kata Sandi Saat Ini <span class="text-danger">*</span></label>
        <input id="update_password_current_password" name="current_password" type="password"
               class="form-control @error('current_password', 'updatePassword') is-invalid @enderror"
               required autocomplete="current-password">
        @error('current_password', 'updatePassword')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="update_password_password" class="form-label fw-semibold">Kata Sandi Baru <span class="text-danger">*</span></label>
        <input id="update_password_password" name="password" type="password"
               class="form-control @error('password', 'updatePassword') is-invalid @enderror"
               required autocomplete="new-password">
        <div class="form-text small">Minimal 8 karakter.</div>
        @error('password', 'updatePassword')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-4">
        <label for="update_password_password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
        <input id="update_password_password_confirmation" name="password_confirmation" type="password"
               class="form-control"
               required autocomplete="new-password">
    </div>

    <div class="pt-2">
        <button type="submit" class="btn btn-primary px-4">Perbarui Kata Sandi</button>
    </div>
</form>
