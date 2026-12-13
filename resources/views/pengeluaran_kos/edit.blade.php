@extends('layouts.main') 
@section('title', 'Edit Pengeluaran Kos')
@section('content')
<div class="mb-3">
    <h3 class="mb-1">Edit Pengeluaran Kos</h3>
    <p class="text-muted small">Perbarui data pengeluaran operasional.</p>
</div>

<div class="card shadow-sm border-0 mb-4" style="max-width: 650px;">
    <div class="card-body">
        <form action="{{ route('pengeluaran_kos.update', $item->id) }}" method="POST">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label fw-bold">Tanggal Pengeluaran <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', $item->tanggal) }}" max="{{ date('Y-m-d') }}" required>
                @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Kategori Pengeluaran <span class="text-danger">*</span></label>
                <input type="text" name="kategori" class="form-control @error('kategori') is-invalid @enderror" list="kategori-list" value="{{ old('kategori', $item->kategori) }}" required>
                <datalist id="kategori-list">
                    <option value="Listrik & Air Umum">
                    <option value="Kebersihan & Sampah">
                    <option value="Perbaikan Fasilitas">
                    <option value="Internet & WiFi">
                    <option value="Gaji Penjaga/Karyawan">
                    <option value="Perlengkapan & Logistik">
                    <option value="Lain-lain">
                </datalist>
                @error('kategori') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Nominal (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="nominal" class="form-control @error('nominal') is-invalid @enderror" value="{{ old('nominal', $item->nominal) }}" min="1" step="1" required>
                @error('nominal') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Keterangan / Rincian</label>
                <textarea name="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3">{{ old('keterangan', $item->keterangan) }}</textarea>
                @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-4">
                <label class="form-label text-muted small mb-0">Dicatat Oleh Asli</label>
                <div class="fw-semibold">{{ $item->user->nama ?? '-' }} (ID: {{ $item->user_id }})</div>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success">Update Pengeluaran</button>
                <a href="{{ route('pengeluaran_kos.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
