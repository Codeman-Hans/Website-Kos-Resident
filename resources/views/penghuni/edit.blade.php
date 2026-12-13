@extends('layouts.main') 
@section('title', 'Edit Penghuni')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Edit Penghuni</h4>
                <p class="text-muted small mb-4">Perbarui data profil penghuni <strong>{{ $item->nama_lengkap }}</strong>.</p>

                <form action="{{ route('penghuni.update', $item->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tautkan ke Akun User <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Akun User --</option>
                            @foreach($users as $opt)
                                <option value="{{ $opt->id }}" {{ old('user_id', $item->user_id ?? '') == $opt->id ? 'selected' : '' }}>{{ $opt->email }} (#{{ $opt->id }} - {{ $opt->nama }})</option>
                            @endforeach
                        </select>
                        @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama_lengkap" class="form-control @error('nama_lengkap') is-invalid @enderror" value="{{ old('nama_lengkap', $item->nama_lengkap ?? '') }}" required>
                        @error('nama_lengkap') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">NIK (KTP) <span class="text-danger">*</span></label>
                            <input type="text" name="nik" class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik', $item->nik ?? '') }}" required>
                            @error('nik') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">No HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control @error('no_hp') is-invalid @enderror" value="{{ old('no_hp', $item->no_hp ?? '') }}" required>
                            @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Asal</label>
                        <textarea name="alamat_asal" class="form-control @error('alamat_asal') is-invalid @enderror" rows="3">{{ old('alamat_asal', $item->alamat_asal ?? '') }}</textarea>
                        @error('alamat_asal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Kontak Darurat</label>
                        <input type="text" name="kontak_darurat" class="form-control @error('kontak_darurat') is-invalid @enderror" value="{{ old('kontak_darurat', $item->kontak_darurat ?? '') }}">
                        @error('kontak_darurat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Update Penghuni</button>
                        <a href="{{ route('penghuni.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
