@extends('layouts.main')
@section('title', 'Detail Sewa')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="mb-0">Detail Sewa</h3>
    <a href="{{ route('sewa.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="row justify-content-start">
    <div class="col-12 col-md-9 col-lg-7">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <table class="table table-bordered mb-3">
                    <tr>
                        <th style="width:200px;">Pengajuan</th>
                        <td>{{ $item->pengajuan?->nama_calon ?? '#'.$item->pengajuan_id }}</td>
                    </tr>
                    <tr>
                        <th>Kamar</th>
                        <td>Kamar {{ $item->kamar?->nomor_kamar ?? $item->kamar_id }}
                            @if($item->kamar?->tipe_kamar)
                                <span class="text-muted">({{ $item->kamar->tipe_kamar }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Penghuni</th>
                        <td>{{ $item->penghuni?->nama_lengkap ?? $item->penghuni_id }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Mulai</th>
                        <td>{{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d F Y') }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Selesai</th>
                        <td>{{ $item->tanggal_selesai ? \Carbon\Carbon::parse($item->tanggal_selesai)->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Harga Sewa</th>
                        <td><strong class="text-success">Rp {{ number_format($item->harga_sewa, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th>Pola Bayar</th>
                        <td>{{ ucfirst(str_replace('_', ' ', $item->pola_bayar)) }}</td>
                    </tr>
                    <tr>
                        <th>Status Sewa</th>
                        <td>
                            @if($item->status_sewa === 'aktif')
                                <span class="badge bg-success">Aktif</span>
                            @elseif($item->status_sewa === 'selesai')
                                <span class="badge bg-secondary">Selesai</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ ucfirst($item->status_sewa) }}</span>
                            @endif
                        </td>
                    </tr>
                    @if($item->status_sewa === 'selesai' || $item->tanggal_checkout)
                    <tr>
                        <th>Tanggal Checkout</th>
                        <td>{{ $item->tanggal_checkout ? \Carbon\Carbon::parse($item->tanggal_checkout)->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Catatan Checkout</th>
                        <td>{{ $item->catatan_checkout ?: '-' }}</td>
                    </tr>
                    @endif
                </table>

                <div class="d-flex flex-wrap gap-2">
                    @if($item->status_sewa === 'aktif')
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                            Selesaikan Sewa (Checkout)
                        </button>
                    @endif
                    <a href="{{ route('sewa.edit', $item->id) }}" class="btn btn-warning">Edit</a>
                    <a href="{{ route('sewa.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>

@if($item->status_sewa === 'aktif')
<!-- Modal Checkout Resmi -->
<div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('sewa.checkout', $item->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="checkoutModalLabel">Konfirmasi Checkout Penghuni</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        Checkout resmi akan mengubah status sewa menjadi <strong>Selesai</strong>, mengubah status kamar menjadi <strong>Maintenance</strong> (untuk pemeriksaan/pembersihan sebelum tersedia kembali), dan menonaktifkan akun penghuni jika tidak ada kontrak aktif lain.
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_checkout" class="form-label fw-semibold">Tanggal Checkout Aktual <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            id="tanggal_checkout"
                            name="tanggal_checkout"
                            class="form-control @error('tanggal_checkout') is-invalid @enderror"
                            value="{{ old('tanggal_checkout', now()->toDateString()) }}"
                            min="{{ \Carbon\Carbon::parse($item->tanggal_mulai)->toDateString() }}"
                            max="{{ now()->toDateString() }}"
                            required
                        >
                        @error('tanggal_checkout') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="catatan_checkout" class="form-label fw-semibold">Catatan Inspeksi / Checkout <span class="text-muted fw-normal">(Opsional)</span></label>
                        <textarea
                            id="catatan_checkout"
                            name="catatan_checkout"
                            rows="3"
                            maxlength="1000"
                            class="form-control @error('catatan_checkout') is-invalid @enderror"
                            placeholder="Contoh: Kunci kamar dikembalikan lengkap, kondisi kamar baik."
                        >{{ old('catatan_checkout') }}</textarea>
                        @error('catatan_checkout') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Konfirmasi Checkout</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
