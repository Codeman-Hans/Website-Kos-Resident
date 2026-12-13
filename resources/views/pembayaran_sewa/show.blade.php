@extends('layouts.main') 
@section('title', 'Detail Pembayaran Sewa')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Detail Pembayaran Sewa</h4>
                <a href="{{ route('pembayaran_sewa.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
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
                        <th>Tanggal Bayar</th>
                        <td>{{ \Carbon\Carbon::parse($item->tanggal_bayar)->format('d F Y') }}</td>
                    </tr>
                    <tr>
                        <th>Periode Sewa</th>
                        <td>{{ \Carbon\Carbon::parse($item->periode_mulai)->format('d F Y') }} s/d {{ \Carbon\Carbon::parse($item->periode_selesai)->format('d F Y') }}</td>
                    </tr>
                    <tr>
                        <th>Nominal</th>
                        <td><strong class="fs-5 text-success">Rp {{ number_format($item->nominal, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th>Bukti Transfer</th>
                        <td>@include('partials.berkas', ['path' => $item->bukti_transfer, 'url' => $item->bukti_transfer ? route('berkas.bukti-sewa', $item->id) : null])</td>
                    </tr>
                    <tr>
                        <th>Status Verifikasi</th>
                        <td>
                            @if($item->status_verifikasi === 'diterima')
                                <span class="badge bg-success">Diterima</span>
                            @elseif($item->status_verifikasi === 'ditolak')
                                <span class="badge bg-danger">Ditolak</span>
                            @else
                                <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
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

                <div class="d-flex flex-wrap gap-2">
                    @php
                        $waVerifikasiUrl = null;
                        if ($item->status_verifikasi === 'diterima') {
                            $waVerifikasiUrl = \App\Helpers\WhatsAppHelper::konfirmasiDiterima($item);
                        } elseif ($item->status_verifikasi === 'ditolak') {
                            $waVerifikasiUrl = \App\Helpers\WhatsAppHelper::notifikasiDitolak($item);
                        }
                    @endphp
                    @if($waVerifikasiUrl)
                        <a href="{{ $waVerifikasiUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success">
                            {{ $item->status_verifikasi === 'diterima' ? 'Kirim WA Konfirmasi' : 'Kirim WA Penolakan' }}
                        </a>
                    @endif
                    <a href="{{ route('pembayaran_sewa.edit', $item->id) }}" class="btn btn-warning">Edit</a>
                    <a href="{{ route('pembayaran_sewa.index') }}" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
