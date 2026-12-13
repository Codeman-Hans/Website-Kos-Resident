@extends('layouts.main') 
@section('title', 'Edit Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Edit Kontrak Sewa</h4>
                <p class="text-muted small mb-4">Perbarui data kontrak sewa #{{ $item->id }}.</p>

                @php
                    $terkunciPembayaran = $item->pembayaran()->exists();
                @endphp

                @if($terkunciPembayaran)
                    <div class="alert alert-info small mb-3">
                        <strong>Informasi:</strong> Kontrak sewa ini sudah memiliki riwayat pembayaran. Perubahan <strong>Tanggal Mulai</strong>, <strong>Harga Sewa</strong>, dan <strong>Pola Bayar</strong> dikunci untuk menjaga konsistensi siklus penagihan.
                    </div>
                @endif

                <form action="{{ route('sewa.update', $item->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pengajuan Sewa <span class="text-danger">*</span></label>
                        <select name="pengajuan_id" class="form-select @error('pengajuan_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Pengajuan --</option>
                            @foreach($pengajuans as $opt)
                                <option value="{{ $opt->id }}" {{ old('pengajuan_id', $item->pengajuan_id ?? '') == $opt->id ? 'selected' : '' }}>{{ $opt->nama_calon }} (#{{ $opt->id }})</option>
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
                                    <option value="{{ $opt->id }}" {{ old('kamar_id', $item->kamar_id ?? '') == $opt->id ? 'selected' : '' }}>Kamar {{ $opt->nomor_kamar }} (#{{ $opt->id }})</option>
                                @endforeach
                            </select>
                            @error('kamar_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Penghuni <span class="text-danger">*</span></label>
                            <select name="penghuni_id" class="form-select @error('penghuni_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Penghuni --</option>
                                @foreach($penghunis as $opt)
                                    <option value="{{ $opt->id }}" {{ old('penghuni_id', $item->penghuni_id ?? '') == $opt->id ? 'selected' : '' }}>{{ $opt->nama_lengkap }} (#{{ $opt->id }})</option>
                                @endforeach
                            </select>
                            @error('penghuni_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                            @if($terkunciPembayaran)
                                <input type="date" class="form-control" value="{{ \Carbon\Carbon::parse($item->tanggal_mulai)->toDateString() }}" disabled>
                                <input type="hidden" name="tanggal_mulai" value="{{ \Carbon\Carbon::parse($item->tanggal_mulai)->toDateString() }}">
                            @else
                                <input type="date" name="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai', $item->tanggal_mulai ?? '') }}" required>
                            @endif
                            @error('tanggal_mulai') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Selesai <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="date" name="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai', $item->tanggal_selesai ?? '') }}">
                            @error('tanggal_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga Sewa per Siklus Pola Bayar (Rp) <span class="text-danger">*</span></label>
                            @if($terkunciPembayaran)
                                <input type="number" class="form-control" value="{{ $item->harga_sewa }}" disabled>
                                <input type="hidden" name="harga_sewa" value="{{ $item->harga_sewa }}">
                            @else
                                <input type="number" name="harga_sewa" class="form-control @error('harga_sewa') is-invalid @enderror" value="{{ old('harga_sewa', $item->harga_sewa ?? '') }}" min="1" required>
                            @endif
                            @error('harga_sewa') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Pola Bayar <span class="text-danger">*</span></label>
                            @if($terkunciPembayaran)
                                <select class="form-select" disabled>
                                    <option value="tahunan" {{ $item->pola_bayar == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                                    <option value="semester" {{ $item->pola_bayar == 'semester' ? 'selected' : '' }}>Semester</option>
                                    <option value="bulanan" {{ $item->pola_bayar == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                                </select>
                                <input type="hidden" name="pola_bayar" value="{{ $item->pola_bayar }}">
                            @else
                                <select name="pola_bayar" class="form-select @error('pola_bayar') is-invalid @enderror" required>
                                    <option value="">-- Pilih Pola Bayar --</option>
                                    <option value="tahunan" {{ old('pola_bayar', $item->pola_bayar ?? '') == 'tahunan' ? 'selected' : '' }}>Tahunan</option>
                                    <option value="semester" {{ old('pola_bayar', $item->pola_bayar ?? '') == 'semester' ? 'selected' : '' }}>Semester</option>
                                    <option value="bulanan" {{ old('pola_bayar', $item->pola_bayar ?? '') == 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                                </select>
                            @endif
                            @error('pola_bayar') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Sewa <span class="text-danger">*</span></label>
                        @if($item->status_sewa === 'aktif')
                            <select class="form-select" disabled>
                                <option value="aktif" selected>Aktif</option>
                            </select>
                            <input type="hidden" name="status_sewa" value="aktif">
                            <div class="form-text">Penutupan kontrak sewa aktif hanya dapat dilakukan melalui tombol <strong>Selesaikan Sewa (Checkout)</strong> di halaman <a href="{{ route('sewa.show', $item->id) }}">Detail Sewa</a>.</div>
                        @else
                            <select name="status_sewa" class="form-select @error('status_sewa') is-invalid @enderror" required>
                                <option value="aktif" {{ old('status_sewa', $item->status_sewa ?? '') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="selesai" {{ old('status_sewa', $item->status_sewa ?? '') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        @endif
                        @error('status_sewa') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Update Sewa</button>
                        <a href="{{ route('sewa.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
