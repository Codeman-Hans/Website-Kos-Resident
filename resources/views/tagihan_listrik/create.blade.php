@extends('layouts.main') 
@section('title', 'Tambah Tagihan Listrik')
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
                <h4 class="mb-0">Buat Tagihan Listrik Baru</h4>
                <small class="text-muted">Input beban tagihan pemakaian listrik bulanan per kamar.</small>
            </div>
            <div class="card-body">
                <form action="{{ route('tagihan_listrik.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Pilih Kamar / Kontrak Sewa</label>
                        <select name="sewa_id" class="form-select @error('sewa_id') is-invalid @enderror">
                            <option value="">-- Pilih Kamar / Penghuni Aktif --</option>
                            @foreach($sewas as $opt)
                                <option value="{{ $opt->id }}" {{ old('sewa_id') == $opt->id ? 'selected' : '' }}>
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
                                <option value="">-- Pilih Bulan --</option>
                                @foreach($bulanList as $num => $nama)
                                    <option value="{{ $num }}" {{ old('bulan', (int) date('n')) == $num ? 'selected' : '' }}>
                                        {{ $nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tahun Tagihan</label>
                            <input type="number" name="tahun" class="form-control @error('tahun') is-invalid @enderror" value="{{ old('tahun', date('Y')) }}" min="2000" max="2100">
                            @error('tahun') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nominal Tagihan Listrik (Rp)</label>
                        <input type="number" name="nominal_tagihan" class="form-control @error('nominal_tagihan') is-invalid @enderror" value="{{ old('nominal_tagihan') }}" placeholder="Contoh: 150000" min="1">
                        @error('nominal_tagihan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status Awal Tagihan</label>
                        <select name="status_tagihan" class="form-select @error('status_tagihan') is-invalid @enderror">
                            <option value="belum_bayar" {{ old('status_tagihan', 'belum_bayar') == 'belum_bayar' ? 'selected' : '' }}>Belum Bayar (Menunggu transfer penghuni)</option>
                            <option value="lunas" {{ old('status_tagihan') == 'lunas' ? 'selected' : '' }}>Lunas (Telah dibayar langsung ke admin)</option>
                        </select>
                        @error('status_tagihan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Admin (Opsional)</label>
                        <textarea name="catatan_admin" class="form-control @error('catatan_admin') is-invalid @enderror" rows="3" placeholder="Keterangan tambahan jika diperlukan...">{{ old('catatan_admin') }}</textarea>
                        @error('catatan_admin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary px-4">Simpan Tagihan</button>
                        <a href="{{ route('tagihan_listrik.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
