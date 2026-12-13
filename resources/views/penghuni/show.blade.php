@extends('layouts.main')
@section('title', 'Detail Penghuni')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="mb-0">Detail Penghuni</h3>
    <a href="{{ route('penghuni.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="row justify-content-start">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <table class="table table-bordered mb-3">
                    <tr>
                        <th style="width:200px;">Akun User</th>
                        <td>{{ $item->user?->nama ?? $item->user?->email ?? $item->user_id }}</td>
                    </tr>
                    <tr>
                        <th>Nama Lengkap</th>
                        <td><strong>{{ $item->nama_lengkap }}</strong></td>
                    </tr>
                    <tr>
                        <th>NIK</th>
                        <td>{{ $item->nik }}</td>
                    </tr>
                    <tr>
                        <th>No HP</th>
                        <td>{{ $item->no_hp }}</td>
                    </tr>
                    <tr>
                        <th>Alamat Asal</th>
                        <td style="white-space:pre-wrap;">{{ $item->alamat_asal ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th>Kontak Darurat</th>
                        <td>{{ $item->kontak_darurat ?: '-' }}</td>
                    </tr>
                </table>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('penghuni.edit', $item->id) }}" class="btn btn-warning">Edit</a>
                    <a href="{{ route('penghuni.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
