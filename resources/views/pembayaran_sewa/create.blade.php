@extends('layouts.main') 
@section('title', 'Tambah Pembayaran Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h4 class="mb-0">Tambah Pembayaran Sewa</h4>
                <small class="text-muted">Pencatatan manual setoran sewa oleh pengelola kos.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('pembayaran_sewa.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Pilih Kontrak Sewa</label>
                        <select name="sewa_id" class="form-select @error('sewa_id') is-invalid @enderror">
                            <option value="">-- Pilih Kamar / Penghuni --</option>
                            @foreach($sewas as $opt)
                                <option value="{{ $opt->id }}" {{ old('sewa_id') == $opt->id ? 'selected' : '' }}>
                                    Kamar {{ $opt->kamar?->nomor_kamar ?? '-' }} &mdash; {{ $opt->penghuni?->nama_lengkap ?? 'Penghuni #' . $opt->penghuni_id }} (Rp {{ number_format($opt->harga_sewa, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        @error('sewa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Bayar</label>
                        <input type="date" name="tanggal_bayar" class="form-control @error('tanggal_bayar') is-invalid @enderror" value="{{ old('tanggal_bayar', now()->toDateString()) }}">
                        @error('tanggal_bayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Periode Mulai</label>
                            <input type="date" name="periode_mulai" class="form-control @error('periode_mulai') is-invalid @enderror" value="{{ old('periode_mulai') }}">
                            @error('periode_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Periode Selesai</label>
                            <input type="date" name="periode_selesai" class="form-control @error('periode_selesai') is-invalid @enderror" value="{{ old('periode_selesai') }}">
                            @error('periode_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" name="nominal" class="form-control @error('nominal') is-invalid @enderror" value="{{ old('nominal') }}" placeholder="Contoh: 850000">
                        @error('nominal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status Verifikasi</label>
                        <select name="status_verifikasi" class="form-select @error('status_verifikasi') is-invalid @enderror">
                            <option value="diterima" {{ old('status_verifikasi', 'diterima') == 'diterima' ? 'selected' : '' }}>diterima (Langsung lunas)</option>
                            <option value="menunggu" {{ old('status_verifikasi') == 'menunggu' ? 'selected' : '' }}>menunggu (Belum diverifikasi)</option>
                            <option value="ditolak" {{ old('status_verifikasi') == 'ditolak' ? 'selected' : '' }}>ditolak</option>
                        </select>
                        @error('status_verifikasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Admin (Opsional)</label>
                        <textarea name="catatan_admin" class="form-control @error('catatan_admin') is-invalid @enderror" rows="3" placeholder="Keterangan tambahan jika diperlukan...">{{ old('catatan_admin') }}</textarea>
                        @error('catatan_admin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary px-4">Simpan Pembayaran</button>
                        <a href="{{ route('pembayaran_sewa.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
