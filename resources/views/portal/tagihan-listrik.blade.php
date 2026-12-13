@extends('layouts.main')

@section('title', 'Tagihan Listrik')

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--brand);">
            <i class="bi bi-lightning-charge-fill me-2"></i>Tagihan Listrik
        </h3>
        <p class="text-muted small mb-0">
            Daftar tagihan pemakaian listrik bulanan dan riwayat pembayaran Anda.
        </p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 8px;">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
    </a>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: #FEF3C7; color: #D97706;">
                <i class="bi bi-lightning-charge-fill"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Tagihan Listrik Bulanan</h5>
                <small class="text-muted">
                    @if($sewa)
                        Kamar {{ $sewa->kamar->nomor_kamar ?? '-' }} &bull; Kontrak Sewa Aktif
                    @else
                        Riwayat Tagihan Listrik
                    @endif
                </small>
            </div>
        </div>

        <div>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#transferInfoListrikPage" aria-expanded="false" aria-controls="transferInfoListrikPage" style="border-radius: 8px;">
                <i class="bi bi-info-circle me-1"></i>Instruksi Transfer Listrik
            </button>
        </div>
    </div>

    <div class="collapse" id="transferInfoListrikPage">
        <div class="p-3 m-3 rounded-3" style="background-color: var(--cream); border: 1px dashed var(--border-color);">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-bank fs-5 text-primary mt-1"></i>
                <div>
                    <h6 class="fw-bold text-dark mb-2">Rekening Tujuan Pembayaran Listrik</h6>
                    @if (config('payment.bank_name') && config('payment.account_number') && config('payment.account_holder'))
                        <p class="mb-1"><strong>Bank:</strong> {{ config('payment.bank_name') }}</p>
                        <p class="mb-1"><strong>No. Rekening:</strong> {{ config('payment.account_number') }}</p>
                        <p class="mb-2"><strong>Atas Nama:</strong> {{ config('payment.account_holder') }}</p>
                        <p class="small text-muted mb-0">Silakan transfer sesuai nominal tagihan listrik yang tertera pada tabel di bawah, kemudian unggah bukti transfer.</p>
                    @else
                        <p class="text-muted mb-0">Informasi pembayaran belum tersedia. Hubungi admin untuk detail.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        @if($tagihan->isEmpty())
            <div class="d-flex align-items-center gap-3 py-4 px-4">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #FEF3C7; color: #D97706; font-size: 1.2rem;">
                    <i class="bi bi-lightning-charge"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-1">Belum Ada Tagihan Listrik</h6>
                    <p class="small text-muted mb-0">Tagihan pemakaian listrik bulanan yang diterbitkan admin akan muncul di sini.</p>
                </div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4">Periode</th>
                            <th>Kamar</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Bukti</th>
                            <th class="pe-4" style="min-width: 260px;">Aksi Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tagihan as $t)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $namaBulan[$t->bulan] ?? 'Bulan ' . $t->bulan }} {{ $t->tahun }}</div>
                                @if($t->meteran_awal !== null && $t->meteran_akhir !== null)
                                    <small class="text-muted">Meter: {{ $t->meteran_awal }} &rarr; {{ $t->meteran_akhir }} ({{ $t->meteran_akhir - $t->meteran_awal }} kWh)</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $t->sewa->kamar->nomor_kamar ?? '-' }}</span>
                            </td>
                            <td>
                                <strong style="color: var(--brand);">Rp {{ number_format($t->nominal_tagihan, 0, ',', '.') }}</strong>
                            </td>
                            <td>
                                @if($t->status_tagihan === 'lunas')
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Lunas</span>
                                @elseif($t->status_tagihan === 'menunggu_verifikasi')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Verifikasi</span>
                                @elseif($t->status_tagihan === 'ditolak')
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                    @if($t->catatan_admin)
                                        <div class="small text-danger mt-1 p-1 rounded bg-light border border-danger-subtle">Alasan: {{ $t->catatan_admin }}</div>
                                    @endif
                                @else
                                    <span class="badge bg-secondary"><i class="bi bi-dash-circle me-1"></i>Belum Bayar</span>
                                @endif
                            </td>
                            <td>
                                @include('partials.berkas', ['path' => $t->bukti_transfer, 'url' => $t->bukti_transfer ? route('berkas.bukti-listrik', $t->id) : null])
                            </td>
                            <td class="pe-4">
                                @if($sewa && (int) $t->sewa_id === (int) $sewa->id && in_array($t->status_tagihan, ['belum_bayar', 'ditolak'], true))
                                    <form action="{{ route('portal.tagihan.bayar', $t->id) }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2 align-items-stretch align-items-sm-center">
                                        @csrf
                                        <input type="file" name="bukti_transfer" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required style="border-radius: 6px;">
                                        <button type="submit" class="btn btn-sm text-nowrap text-white" style="background-color: var(--brand); border-radius: 6px;">
                                            <i class="bi bi-upload me-1"></i>{{ $t->status_tagihan === 'ditolak' ? 'Unggah Ulang' : 'Unggah Bukti' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted small"><i class="bi bi-dash"></i> Tidak ada aksi</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
