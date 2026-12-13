@extends('layouts.main') 
@section('title', 'Tambah Pengajuan Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Tambah Pengajuan Sewa</h4>
                <p class="text-muted small mb-4">Input data pengajuan calon penghuni kos secara manual oleh admin.</p>

                <form action="{{ route('pengajuan.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kamar yang Diminati <span class="text-danger">*</span></label>
                        <select name="kamar_id" class="form-select @error('kamar_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Kamar --</option>
                            @foreach($kamars as $opt)
                                <option value="{{ $opt->id }}" {{ old('kamar_id') == $opt->id ? 'selected' : '' }}>
                                    Kamar {{ $opt->nomor_kamar }} &middot; {{ $opt->tipe_kamar }} &middot; Rp {{ number_format($opt->harga_per_bulan, 0, ',', '.') }}/bulan
                                </option>
                            @endforeach
                        </select>
                        @error('kamar_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap Calon <span class="text-danger">*</span></label>
                        <input type="text" name="nama_calon" class="form-control @error('nama_calon') is-invalid @enderror" value="{{ old('nama_calon') }}" placeholder="Contoh: Ahmad Fauzi" required>
                        @error('nama_calon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">No HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control @error('no_hp') is-invalid @enderror" value="{{ old('no_hp') }}" placeholder="Contoh: 08123456789" required>
                            @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Email <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="ahmad@gmail.com">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Pengajuan <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_pengajuan" class="form-control @error('tanggal_pengajuan') is-invalid @enderror" value="{{ old('tanggal_pengajuan', date('Y-m-d')) }}" required>
                            @error('tanggal_pengajuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Rencana Masuk</label>
                            <input type="date" name="rencana_masuk" class="form-control @error('rencana_masuk') is-invalid @enderror" value="{{ old('rencana_masuk') }}">
                            @error('rencana_masuk') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Keterangan Tambahan</label>
                        <textarea name="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3" placeholder="Catatan khusus calon penghuni...">{{ old('keterangan') }}</textarea>
                        @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Simpan Pengajuan</button>
                        <a href="{{ route('pengajuan.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
