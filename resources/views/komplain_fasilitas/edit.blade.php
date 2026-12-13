@extends('layouts.main') 
@section('title', 'Edit Komplain Fasilitas')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Edit Komplain Fasilitas</h4>
                <p class="text-muted small mb-4">Perbarui status penanganan atau data komplain #{{ $item->id }}.</p>

                <form action="{{ route('komplain_fasilitas.update', $item->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Sewa (Kamar &amp; Penghuni) <span class="text-danger">*</span></label>
                        <select name="sewa_id" class="form-select @error('sewa_id') is-invalid @enderror" required>
                            @foreach($sewas as $opt)
                                <option value="{{ $opt->id }}" {{ old('sewa_id', $item->sewa_id ?? '') == $opt->id ? 'selected' : '' }}>
                                    Kamar {{ $opt->kamar->nomor_kamar ?? '-' }} &mdash; {{ $opt->penghuni->nama_lengkap ?? $opt->penghuni->user->nama ?? '-' }} (#{{ $opt->id }})
                                </option>
                            @endforeach
                        </select>
                        @error('sewa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Lapor <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_lapor" class="form-control @error('tanggal_lapor') is-invalid @enderror" value="{{ old('tanggal_lapor', $item->tanggal_lapor ?? '') }}" required>
                        @error('tanggal_lapor') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi Masalah <span class="text-danger">*</span></label>
                        <textarea name="deskripsi_masalah" class="form-control @error('deskripsi_masalah') is-invalid @enderror" rows="4" required>{{ old('deskripsi_masalah', $item->deskripsi_masalah ?? '') }}</textarea>
                        @error('deskripsi_masalah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Bukti (diunggah penghuni)</label>
                        <div>
                            @include('partials.berkas', ['path' => $item->foto_bukti, 'url' => $item->foto_bukti ? route('berkas.foto-komplain', $item->id) : null])
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Penanganan <span class="text-danger">*</span></label>
                        <select name="status_penanganan" class="form-select @error('status_penanganan') is-invalid @enderror" required>
                            <option value="dilaporkan" {{ old('status_penanganan', $item->status_penanganan ?? '') == 'dilaporkan' ? 'selected' : '' }}>Dilaporkan</option>
                            <option value="diproses" {{ old('status_penanganan', $item->status_penanganan ?? '') == 'diproses' ? 'selected' : '' }}>Diproses</option>
                            <option value="selesai" {{ old('status_penanganan', $item->status_penanganan ?? '') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                        @error('status_penanganan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Update Komplain</button>
                        <a href="{{ route('komplain_fasilitas.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
