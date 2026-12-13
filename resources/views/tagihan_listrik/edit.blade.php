@extends('layouts.main') 
@section('title', 'Edit Tagihan Listrik')
@section('content')
@php
    $bulanList = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
@endphp
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h4 class="mb-0">Edit Tagihan Listrik</h4>
                <small class="text-muted">Perbarui data atau status pembayaran tagihan listrik.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('tagihan_listrik.update', $item->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Pilih Kamar / Kontrak Sewa</label>
                        <select name="sewa_id" class="form-select @error('sewa_id') is-invalid @enderror">
                            @foreach($sewas as $opt)
                                <option value="{{ $opt->id }}" {{ old('sewa_id', $item->sewa_id) == $opt->id ? 'selected' : '' }}>
                                    Kamar {{ $opt->kamar?->nomor_kamar ?? '-' }} &mdash; {{ $opt->penghuni?->nama_lengkap ?? 'Penghuni #' . $opt->penghuni_id }}
                                </option>
                            @endforeach
                        </select>
                        @error('sewa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Bulan Tagihan</label>
                            <select name="bulan" class="form-select @error('bulan') is-invalid @enderror">
                                @foreach($bulanList as $num => $nama)
                                    <option value="{{ $num }}" {{ old('bulan', $item->bulan) == $num ? 'selected' : '' }}>
                                        {{ $nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tahun Tagihan</label>
                            <input type="number" name="tahun" class="form-control @error('tahun') is-invalid @enderror" value="{{ old('tahun', $item->tahun) }}">
                            @error('tahun') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nominal Tagihan (Rp)</label>
                        <input type="number" name="nominal_tagihan" class="form-control @error('nominal_tagihan') is-invalid @enderror" value="{{ old('nominal_tagihan', $item->nominal_tagihan) }}">
                        @error('nominal_tagihan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Bayar</label>
                        <input type="date" name="tanggal_bayar" class="form-control @error('tanggal_bayar') is-invalid @enderror" value="{{ old('tanggal_bayar', $item->tanggal_bayar) }}">
                        @error('tanggal_bayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bukti Transfer (diunggah penghuni)</label>
                        <div>
                            @include('partials.berkas', ['path' => $item->bukti_transfer, 'url' => $item->bukti_transfer ? route('berkas.bukti-listrik', $item->id) : null])
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status Tagihan</label>
                        <select name="status_tagihan" class="form-select @error('status_tagihan') is-invalid @enderror">
                            <option value="belum_bayar" {{ old('status_tagihan', $item->status_tagihan) == 'belum_bayar' ? 'selected' : '' }}>belum_bayar</option>
                            <option value="menunggu_verifikasi" {{ old('status_tagihan', $item->status_tagihan) == 'menunggu_verifikasi' ? 'selected' : '' }}>menunggu_verifikasi</option>
                            <option value="lunas" {{ old('status_tagihan', $item->status_tagihan) == 'lunas' ? 'selected' : '' }}>lunas</option>
                            <option value="ditolak" {{ old('status_tagihan', $item->status_tagihan) == 'ditolak' ? 'selected' : '' }}>ditolak</option>
                        </select>
                        @error('status_tagihan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Admin</label>
                        <textarea name="catatan_admin" class="form-control @error('catatan_admin') is-invalid @enderror" rows="3">{{ old('catatan_admin', $item->catatan_admin) }}</textarea>
                        @error('catatan_admin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary px-4">Update Tagihan</button>
                        <a href="{{ route('tagihan_listrik.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
