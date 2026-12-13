@extends('layouts.main') 
@section('title', 'Edit Pengajuan Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Edit Pengajuan Sewa</h4>
                <p class="text-muted small mb-4">Perbarui data pengajuan calon penghuni <strong>{{ $item->nama_calon }}</strong>.</p>

                <form action="{{ route('pengajuan.update', $item->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kamar yang Diminati <span class="text-danger">*</span></label>
                        <select name="kamar_id" class="form-select @error('kamar_id') is-invalid @enderror" required>
                            @foreach($kamars as $opt)
                                <option value="{{ $opt->id }}" {{ old('kamar_id', $item->kamar_id ?? '') == $opt->id ? 'selected' : '' }}>
                                    Kamar {{ $opt->nomor_kamar }} &middot; {{ $opt->tipe_kamar }} &middot; Rp {{ number_format($opt->harga_per_bulan, 0, ',', '.') }}/bulan
                                </option>
                            @endforeach
                        </select>
                        @error('kamar_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap Calon <span class="text-danger">*</span></label>
                        <input type="text" name="nama_calon" class="form-control @error('nama_calon') is-invalid @enderror" value="{{ old('nama_calon', $item->nama_calon ?? '') }}" required>
                        @error('nama_calon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">No HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control @error('no_hp') is-invalid @enderror" value="{{ old('no_hp', $item->no_hp ?? '') }}" required>
                            @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Email <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $item->email ?? '') }}">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Pengajuan <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_pengajuan" class="form-control @error('tanggal_pengajuan') is-invalid @enderror" value="{{ old('tanggal_pengajuan', $item->tanggal_pengajuan ?? '') }}" required>
                            @error('tanggal_pengajuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Rencana Masuk</label>
                            <input type="date" name="rencana_masuk" class="form-control @error('rencana_masuk') is-invalid @enderror" value="{{ old('rencana_masuk', $item->rencana_masuk ?? '') }}">
                            @error('rencana_masuk') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan Tambahan</label>
                        <textarea name="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3">{{ old('keterangan', $item->keterangan ?? '') }}</textarea>
                        @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Pengajuan <span class="text-danger">*</span></label>
                        <select name="status_pengajuan" class="form-select @error('status_pengajuan') is-invalid @enderror" required>
                            <option value="menunggu" {{ old('status_pengajuan', $item->status_pengajuan ?? '') == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                            <option value="ditolak" {{ old('status_pengajuan', $item->status_pengajuan ?? '') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                        @error('status_pengajuan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Update Pengajuan</button>
                        <a href="{{ route('pengajuan.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
