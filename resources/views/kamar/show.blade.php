@extends('layouts.main')
@section('title', 'Detail Kamar')
@section('content')
@php
    $fotoKamar = \App\Helpers\KamarFotoHelper::getFotoUtama($item);
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="mb-0">Detail Kamar</h3>
    <a href="{{ route('kamar.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0 overflow-hidden" style="border-radius: 14px;">
            @if($fotoKamar['has_foto'] ?? false)
                <img src="{{ $fotoKamar['url'] }}" alt="Foto Kamar {{ $item->nomor_kamar }}" class="w-100 d-block" style="aspect-ratio: 16/10; object-fit: cover;">
            @else
                @include('partials.kamar-placeholder', ['aspect' => '16/10', 'size' => 'md'])
            @endif
            <div class="card-body p-3 d-flex justify-content-between align-items-center bg-white border-top" style="border-color: var(--border-krem) !important;">
                <span class="small text-muted">{{ $fotoKamar['badge'] }}</span>
                <a href="{{ route('kamar.edit', $item->id) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-camera me-1"></i>Kelola Foto
                </a>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
            <div class="card-body">
                <table class="table table-bordered mb-3">
                    <tr>
                        <th style="width:200px;">Nomor Kamar</th>
                        <td><strong>{{ $item->nomor_kamar }}</strong></td>
                    </tr>
                    <tr>
                        <th>Tipe Kamar</th>
                        <td>{{ $item->tipe_kamar }}</td>
                    </tr>
                    <tr>
                        <th>Fasilitas</th>
                        <td style="white-space:pre-wrap;">{{ $item->fasilitas ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Harga per Bulan</th>
                        <td><strong class="text-success">Rp {{ number_format($item->harga_per_bulan, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th>Status Kamar</th>
                        <td>
                            @if($item->status_kamar === 'tersedia')
                                <span class="badge bg-success">Tersedia</span>
                            @elseif($item->status_kamar === 'terisi')
                                <span class="badge bg-primary">Terisi</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ ucfirst($item->status_kamar) }}</span>
                            @endif
                        </td>
                    </tr>
                </table>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('kamar.edit', $item->id) }}" class="btn btn-warning">Edit</a>
                    <a href="{{ route('kamar.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
