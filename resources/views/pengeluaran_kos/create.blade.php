@extends('layouts.main') 
@section('title', 'Tambah Pengeluaran Kos')
@section('content')
<div class="mb-3">
    <h3 class="mb-1">Tambah Pengeluaran Kos</h3>
    <p class="text-muted small">Catat pengeluaran operasional baru untuk kos.</p>
</div>

<div class="card shadow-sm border-0 mb-4" style="max-width: 650px;">
    <div class="card-body">
        <form action="{{ route('pengeluaran_kos.store') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-bold">Tanggal Pengeluaran <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Kategori Pengeluaran <span class="text-danger">*</span></label>
                <input type="text" name="kategori" class="form-control @error('kategori') is-invalid @enderror" list="kategori-list" value="{{ old('kategori') }}" placeholder="Pilih atau ketik kategori..." required>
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
                <input type="number" name="nominal" class="form-control @error('nominal') is-invalid @enderror" value="{{ old('nominal') }}" placeholder="Contoh: 150000" min="1" step="1" required>
                @error('nominal') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-4">
                <label class="form-label fw-bold">Keterangan / Rincian</label>
                <textarea name="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3" placeholder="Rincian barang atau keperluan pengeluaran...">{{ old('keterangan') }}</textarea>
                @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success">Simpan Pengeluaran</button>
                <a href="{{ route('pengeluaran_kos.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
