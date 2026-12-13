@extends('layouts.main')
@section('title', 'Detail Pengajuan Sewa')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="mb-0">Detail Pengajuan Sewa</h3>
    <a href="{{ route('pengajuan.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="row justify-content-start">
    <div class="col-12 col-md-9 col-lg-7">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <table class="table table-bordered mb-3">
                    <tr>
                        <th style="width:200px;">Kamar</th>
                        <td>{{ $item->kamar?->nomor_kamar ?? $item->kamar_id }}</td>
                    </tr>
                    <tr>
                        <th>Nama Calon</th>
                        <td><strong>{{ $item->nama_calon }}</strong></td>
                    </tr>
                    <tr>
                        <th>No HP</th>
                        <td>{{ $item->no_hp }}</td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td>{{ $item->email }}</td>
                    </tr>
                    <tr>
                        <th>Keterangan</th>
                        <td style="white-space:pre-wrap;">{{ $item->keterangan ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Pengajuan</th>
                        <td>{{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->format('d F Y') }}</td>
                    </tr>
                    <tr>
                        <th>Rencana Masuk</th>
                        <td>{{ \Carbon\Carbon::parse($item->rencana_masuk)->format('d F Y') }}</td>
                    </tr>
                    <tr>
                        <th>Status Pengajuan</th>
                        <td>
                            @if($item->status_pengajuan === 'disetujui')
                                <span class="badge bg-success">Disetujui</span>
                            @elseif($item->status_pengajuan === 'ditolak')
                                <span class="badge bg-danger">Ditolak</span>
                            @else
                                <span class="badge bg-warning text-dark">Menunggu</span>
                            @endif
                        </td>
                    </tr>
                </table>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('pengajuan.edit', $item->id) }}" class="btn btn-warning">Edit</a>
                    <a href="{{ route('pengajuan.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
