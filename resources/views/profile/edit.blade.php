@extends('layouts.main')
@section('title', 'Profil Pengguna')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="mb-1">Profil Pengguna</h3>
        <p class="text-muted small mb-0">Kelola informasi data diri, alamat email, dan kata sandi akun Anda.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Dashboard</a>
</div>

@if (session('status') === 'profile-updated')
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
        <div class="d-flex align-items-center">
            <span class="me-2">✓</span>
            <div>Informasi profil berhasil diperbarui.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('status') === 'password-updated')
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
        <div class="d-flex align-items-center">
            <span class="me-2">✓</span>
            <div>Kata sandi berhasil diperbarui.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold">Informasi Profil Akun</h5>
            </div>
            <div class="card-body p-4">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold">Perbarui Kata Sandi</h5>
            </div>
            <div class="card-body p-4">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
</div>
@endsection
