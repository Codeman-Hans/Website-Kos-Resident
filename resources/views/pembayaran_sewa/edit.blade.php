@extends('layouts.main') 
@section('title', 'Edit Pembayaran Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h4 class="mb-0">Edit Pembayaran Sewa</h4>
                <small class="text-muted">Perbarui data atau status verifikasi pembayaran sewa.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('pembayaran_sewa.update', $item->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Pilih Kontrak Sewa</label>
                        <select name="sewa_id" class="form-select @error('sewa_id') is-invalid @enderror">
                            @foreach($sewas as $opt)
                                <option value="{{ $opt->id }}" {{ old('sewa_id', $item->sewa_id) == $opt->id ? 'selected' : '' }}>
                                    Kamar {{ $opt->kamar?->nomor_kamar ?? '-' }} &mdash; {{ $opt->penghuni?->nama_lengkap ?? 'Penghuni #' . $opt->penghuni_id }}
                                </option>
                            @endforeach
                        </select>
                        @error('sewa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Bayar</label>
                        <input type="date" name="tanggal_bayar" class="form-control @error('tanggal_bayar') is-invalid @enderror" value="{{ old('tanggal_bayar', $item->tanggal_bayar) }}">
                        @error('tanggal_bayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Periode Mulai</label>
                            <input type="date" name="periode_mulai" class="form-control @error('periode_mulai') is-invalid @enderror" value="{{ old('periode_mulai', $item->periode_mulai) }}">
                            @error('periode_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Periode Selesai</label>
                            <input type="date" name="periode_selesai" class="form-control @error('periode_selesai') is-invalid @enderror" value="{{ old('periode_selesai', $item->periode_selesai) }}">
                            @error('periode_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" name="nominal" class="form-control @error('nominal') is-invalid @enderror" value="{{ old('nominal', $item->nominal) }}">
                        @error('nominal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bukti Transfer (diunggah penghuni)</label>
                        <div>
                            @include('partials.berkas', ['path' => $item->bukti_transfer, 'url' => $item->bukti_transfer ? route('berkas.bukti-sewa', $item->id) : null])
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status Verifikasi</label>
                        <select name="status_verifikasi" class="form-select @error('status_verifikasi') is-invalid @enderror">
                            <option value="menunggu" {{ old('status_verifikasi', $item->status_verifikasi) == 'menunggu' ? 'selected' : '' }}>menunggu</option>
                            <option value="diterima" {{ old('status_verifikasi', $item->status_verifikasi) == 'diterima' ? 'selected' : '' }}>diterima</option>
                            <option value="ditolak" {{ old('status_verifikasi', $item->status_verifikasi) == 'ditolak' ? 'selected' : '' }}>ditolak</option>
                        </select>
                        @error('status_verifikasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Admin</label>
                        <textarea name="catatan_admin" class="form-control @error('catatan_admin') is-invalid @enderror" rows="3">{{ old('catatan_admin', $item->catatan_admin) }}</textarea>
                        @error('catatan_admin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary px-4">Update Pembayaran</button>
                        <a href="{{ route('pembayaran_sewa.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
