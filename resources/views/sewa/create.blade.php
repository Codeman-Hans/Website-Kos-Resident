@extends('layouts.main') 
@section('title', 'Tambah Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Tambah Kontrak Sewa</h4>
                <p class="text-muted small mb-4">Input data kontrak sewa kamar baru secara manual.</p>

                <form action="{{ route('sewa.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pengajuan Sewa <span class="text-danger">*</span></label>
                        <select name="pengajuan_id" class="form-select @error('pengajuan_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Pengajuan --</option>
                            @foreach($pengajuans as $opt)
                                <option value="{{ $opt->id }}" {{ old('pengajuan_id') == $opt->id ? 'selected' : '' }}>{{ $opt->nama_calon }} (#{{ $opt->id }})</option>
                            @endforeach
                        </select>
                        @error('pengajuan_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Kamar <span class="text-danger">*</span></label>
                            <select name="kamar_id" class="form-select @error('kamar_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Kamar --</option>
                                @foreach($kamars as $opt)
                                    <option value="{{ $opt->id }}" {{ old('kamar_id') == $opt->id ? 'selected' : '' }}>Kamar {{ $opt->nomor_kamar }} (#{{ $opt->id }})</option>
                                @endforeach
                            </select>
                            @error('kamar_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Penghuni <span class="text-danger">*</span></label>
                            <select name="penghuni_id" class="form-select @error('penghuni_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Penghuni --</option>
                                @foreach($penghunis as $opt)
                                    <option value="{{ $opt->id }}" {{ old('penghuni_id') == $opt->id ? 'selected' : '' }}>{{ $opt->nama_lengkap }} (#{{ $opt->id }})</option>
                                @endforeach
                            </select>
                            @error('penghuni_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai') }}" required>
                            @error('tanggal_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Selesai <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="date" name="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai') }}">
                            @error('tanggal_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga Sewa (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="harga_sewa" class="form-control @error('harga_sewa') is-invalid @enderror" value="{{ old('harga_sewa') }}" min="1" required>
                            @error('harga_sewa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Pola Bayar <span class="text-danger">*</span></label>
                            <select name="pola_bayar" class="form-select @error('pola_bayar') is-invalid @enderror" required>
                                <option value="">-- Pilih Pola Bayar --</option>
                                <option value="tahunan" {{ old('pola_bayar') == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                                <option value="semester" {{ old('pola_bayar') == 'semester' ? 'selected' : '' }}>Semester</option>
                                <option value="bulanan" {{ old('pola_bayar') == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                            </select>
                            @error('pola_bayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Sewa <span class="text-danger">*</span></label>
                        <select name="status_sewa" class="form-select @error('status_sewa') is-invalid @enderror" required>
                            <option value="aktif" {{ old('status_sewa', 'aktif') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="selesai" {{ old('status_sewa') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                        @error('status_sewa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Simpan Sewa</button>
                        <a href="{{ route('sewa.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
