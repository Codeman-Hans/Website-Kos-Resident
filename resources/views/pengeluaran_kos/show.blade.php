@extends('layouts.main') 
@section('title', 'Detail Pengeluaran Kos')
@section('content')
<div class="mb-3">
    <h3 class="mb-1">Detail Pengeluaran Kos</h3>
</div>

<div class="card shadow-sm border-0 mb-4" style="max-width: 650px;">
    <div class="card-body">
        <table class="table table-bordered mb-4">
            <tr>
                <th style="width: 200px;">Tanggal Pengeluaran</th>
                <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d F Y') }}</td>
            </tr>
            <tr>
                <th>Kategori</th>
                <td><span class="badge bg-secondary">{{ $item->kategori }}</span></td>
            </tr>
            <tr>
                <th>Nominal</th>
                <td><strong class="text-danger fs-5">Rp {{ number_format($item->nominal, 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <th>Keterangan</th>
                <td style="white-space: pre-wrap;">{{ $item->keterangan ?: '-' }}</td>
            </tr>
            <tr>
                <th>Dicatat Oleh</th>
                <td>{{ $item->user->nama ?? '-' }} ({{ $item->user->email ?? '-' }})</td>
            </tr>
            <tr>
                <th>Waktu Pencatatan</th>
                <td>{{ $item->created_at ? $item->created_at->format('d M Y H:i') : '-' }}</td>
            </tr>
        </table>

        <div class="d-flex gap-2">
            <a href="{{ route('pengeluaran_kos.edit', $item->id) }}" class="btn btn-warning">Edit</a>
            <a href="{{ route('pengeluaran_kos.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
</div>
@endsection
