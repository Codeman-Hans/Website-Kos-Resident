@extends('layouts.main') 
@section('title', 'Detail Komplain Fasilitas')
@section('content')
<div class="mb-3">
    <h3>Detail Komplain Fasilitas</h3>
</div>

<div class="card shadow-sm border-0 mb-4" style="max-width: 750px;">
    <div class="card-body">
        <table class="table table-bordered mb-3">
            <tr>
                <th style="width: 200px;">Kamar</th>
                <td>
                    <strong>Kamar {{ $item->sewa->kamar->nomor_kamar ?? '-' }}</strong>
                    <span class="text-muted">({{ $item->sewa->kamar->tipe_kamar ?? '-' }})</span>
                </td>
            </tr>
            <tr>
                <th>Penghuni</th>
                <td>
                    {{ $item->sewa->penghuni->nama_lengkap ?? $item->sewa->penghuni->user->nama ?? '-' }}
                    <span class="text-muted small">({{ $item->sewa->penghuni->telepon ?? '-' }})</span>
                </td>
            </tr>
            <tr>
                <th>Tanggal Lapor</th>
                <td>{{ \Carbon\Carbon::parse($item->tanggal_lapor)->format('d F Y') }}</td>
            </tr>
            <tr>
                <th>Deskripsi Masalah</th>
                <td style="white-space: pre-wrap;">{{ $item->deskripsi_masalah }}</td>
            </tr>
            <tr>
                <th>Foto Bukti</th>
                <td>
                    @include('partials.berkas', ['path' => $item->foto_bukti, 'url' => $item->foto_bukti ? route('berkas.foto-komplain', $item->id) : null])
                </td>
            </tr>
            <tr>
                <th>Status Penanganan</th>
                <td>
                    @if($item->status_penanganan === 'selesai')
                        <span class="badge bg-success">Selesai</span>
                    @elseif($item->status_penanganan === 'diproses')
                        <span class="badge bg-info text-dark">Diproses</span>
                    @else
                        <span class="badge bg-warning text-dark">Dilaporkan</span>
                    @endif
                </td>
            </tr>
        </table>

        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if($item->status_penanganan === 'dilaporkan')
            <form action="{{ route('komplain_fasilitas.status', $item->id) }}" method="POST" class="d-inline">
                @csrf @method('PATCH')
                <input type="hidden" name="status_penanganan" value="diproses">
                <button class="btn btn-info text-white">Mulai Proses</button>
            </form>
            @elseif($item->status_penanganan === 'diproses')
            <form action="{{ route('komplain_fasilitas.status', $item->id) }}" method="POST" class="d-inline">
                @csrf @method('PATCH')
                <input type="hidden" name="status_penanganan" value="selesai">
                <button class="btn btn-success">Tandai Selesai</button>
            </form>
            @endif

            <a href="{{ route('komplain_fasilitas.edit', $item->id) }}" class="btn btn-warning">Edit</a>
            <a href="{{ route('komplain_fasilitas.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>
</div>
@endsection
