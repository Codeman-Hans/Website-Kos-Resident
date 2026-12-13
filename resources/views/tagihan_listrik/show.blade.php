@extends('layouts.main') 
@section('title', 'Detail Tagihan Listrik')
@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
@endphp
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Detail Tagihan Listrik</h4>
                <a href="{{ route('tagihan_listrik.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
            </div>
            <div class="card-body">
                <table class="table table-bordered mb-4">
                    <tr>
                        <th class="w-25">Kamar</th>
                        <td>Kamar {{ $item->sewa?->kamar?->nomor_kamar ?? '-' }} ({{ $item->sewa?->kamar?->tipe_kamar ?? '-' }})</td>
                    </tr>
                    <tr>
                        <th>Penghuni</th>
                        <td>{{ $item->sewa?->penghuni?->nama_lengkap ?? '-' }} ({{ $item->sewa?->penghuni?->no_hp ?? '-' }})</td>
                    </tr>
                    <tr>
                        <th>Periode Tagihan</th>
                        <td><strong>{{ $namaBulan[$item->bulan] ?? 'Bulan ' . $item->bulan }} {{ $item->tahun }}</strong></td>
                    </tr>
                    <tr>
                        <th>Nominal Tagihan</th>
                        <td><strong class="fs-5 text-success">Rp {{ number_format($item->nominal_tagihan, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th>Tanggal Bayar</th>
                        <td>{{ $item->tanggal_bayar ? \Carbon\Carbon::parse($item->tanggal_bayar)->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <th>Bukti Transfer</th>
                        <td>@include('partials.berkas', ['path' => $item->bukti_transfer, 'url' => $item->bukti_transfer ? route('berkas.bukti-listrik', $item->id) : null])</td>
                    </tr>
                    <tr>
                        <th>Status Tagihan</th>
                        <td>
                            @if($item->status_tagihan === 'lunas')
                                <span class="badge bg-success">Lunas</span>
                            @elseif($item->status_tagihan === 'menunggu_verifikasi')
                                <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                            @elseif($item->status_tagihan === 'ditolak')
                                <span class="badge bg-danger">Ditolak</span>
                            @else
                                <span class="badge bg-secondary">Belum Bayar</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Verifikator</th>
                        <td>
                            @if($item->verifiedBy)
                                {{ $item->verifiedBy->nama }} pada {{ \Carbon\Carbon::parse($item->verified_at)->format('d F Y H:i') }}
                            @else
                                <span class="text-muted">Belum diverifikasi</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Catatan Admin</th>
                        <td>{{ $item->catatan_admin ?: '-' }}</td>
                    </tr>
                </table>

                <div class="d-flex gap-2">
                    <a href="{{ route('tagihan_listrik.edit', $item->id) }}" class="btn btn-warning">Edit</a>
                    <a href="{{ route('tagihan_listrik.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
