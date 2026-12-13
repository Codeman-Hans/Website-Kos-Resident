@extends('layouts.main')
@section('title', 'Dashboard Admin')
@section('content')

{{-- Header Sambutan & Status Operasional --}}
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center mb-4 gap-3">
    <div>
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-white border mb-2" style="border-color: var(--border-krem) !important;">
            <span class="badge bg-success rounded-circle p-1"> </span>
            <span class="small fw-semibold text-secondary">{{ now()->translatedFormat('l, d F Y') }}</span>
        </div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">
            Dashboard Operasional Kos
        </h3>
        <p class="text-muted small mb-0">
            Selamat datang kembali, <strong>{{ auth()->user()->nama }}</strong>. Pantau okupansi kamar, verifikasi sewa, dan penanganan komplain.
        </p>
    </div>

    {{-- Aksi Cepat / Quick Links --}}
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('kamar.create') }}" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1">
            <i class="bi bi-plus-circle"></i> Tambah Kamar
        </a>
        <a href="{{ route('monitoring.pembayaran') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1">
            <i class="bi bi-calendar-check"></i> Monitoring Pembayaran
        </a>
    </div>
</div>

{{-- Alert Perhatian Tindakan Cepat (Jika Ada Item Menunggu) --}}
@php
    $totalActionNeeded = ($pengajuanMenunggu ?? 0) + ($pembayaranMenunggu ?? 0) + ($komplainBelumSelesai ?? 0);
@endphp

@if($totalActionNeeded > 0)
<div class="alert alert-warning border-0 shadow-sm mb-4 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2" style="background-color: #FFF9E6; border-left: 4px solid #F59E0B !important; border-radius: 12px;">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-bell-fill text-warning fs-5"></i>
        <div>
            <strong>Perhatian Operasional:</strong> Terdapat 
            @if($pengajuanMenunggu > 0)
                <span class="badge bg-warning text-dark mx-1">{{ $pengajuanMenunggu }} pengajuan baru</span>
            @endif
            @if($pembayaranMenunggu > 0)
                <span class="badge bg-info text-dark mx-1">{{ $pembayaranMenunggu }} pembayaran sewa</span>
            @endif
            @if($komplainBelumSelesai > 0)
                <span class="badge bg-danger mx-1">{{ $komplainBelumSelesai }} komplain</span>
            @endif
            yang membutuhkan tindak lanjut Anda.
        </div>
    </div>
    <div class="d-flex gap-2">
        @if($pengajuanMenunggu > 0)
            <a href="{{ route('pengajuan.index') }}" class="btn btn-sm btn-outline-dark py-1 px-2" style="font-size: 0.8rem;">Verifikasi Pengajuan</a>
        @endif
        @if($pembayaranMenunggu > 0)
            <a href="{{ route('pembayaran_sewa.index') }}" class="btn btn-sm btn-outline-dark py-1 px-2" style="font-size: 0.8rem;">Verifikasi Pembayaran</a>
        @endif
    </div>
</div>
@endif

{{-- Row 1: Ringkasan Status Kamar & Okupansi --}}
<div class="row g-3 mb-3">
    {{-- Total Kamar --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" style="border-left: 4px solid #20252D !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Total Kamar</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #F1F5F9; color: #334155;">
                        <i class="bi bi-building"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-dark">{{ $totalKamar ?? ($jumlahKamarTersedia + $jumlahKamarTerisi + $jumlahKamarMaintenance) }}</div>
                <small class="text-muted">Kapasitas hunian</small>
            </div>
        </div>
    </div>

    {{-- Kamar Tersedia --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" style="border-left: 4px solid #10B981 !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Kamar Tersedia</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #D1FAE5; color: #059669;">
                        <i class="bi bi-check-circle-fill"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-success">{{ $jumlahKamarTersedia }}</div>
                <small class="text-muted">Siap langsung huni</small>
            </div>
        </div>
    </div>

    {{-- Kamar Terisi --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" style="border-left: 4px solid var(--primary-bata) !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Kamar Terisi</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--primary-bata-soft); color: var(--primary-bata);">
                        <i class="bi bi-person-fill-check"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1" style="color: var(--primary-bata);">{{ $jumlahKamarTerisi }}</div>
                <small class="text-muted">Okupansi {{ $persentaseOkupansi ?? 0 }}%</small>
            </div>
        </div>
    </div>

    {{-- Kamar Maintenance --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" style="border-left: 4px solid #F59E0B !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <span class="text-muted small fw-semibold">Maintenance</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #FEF3C7; color: #D97706;">
                        <i class="bi bi-tools"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-warning">{{ $jumlahKamarMaintenance }}</div>
                <small class="text-muted">Dalam perbaikan</small>
            </div>
        </div>
    </div>
</div>

{{-- Row 2: Statistik Antrean Operasional & Verifikasi --}}
<div class="row g-3 mb-4">
    {{-- Penghuni Aktif --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Penghuni Aktif</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #F1F5F9; color: #475569;">
                        <i class="bi bi-people-fill"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-dark">{{ $totalPenghuniAktif ?? 0 }}</div>
                <small><a href="{{ route('penghuni.index') }}" class="text-decoration-none text-muted">Lihat data &rarr;</a></small>
            </div>
        </div>
    </div>

    {{-- Pengajuan Menunggu --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" @if(($pengajuanMenunggu ?? 0) > 0) style="border-left: 4px solid #F59E0B !important;" @endif>
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Pengajuan Sewa</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #FEF3C7; color: #D97706;">
                        <i class="bi bi-file-earmark-person-fill"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-dark">{{ $pengajuanMenunggu }}</div>
                <small><a href="{{ route('pengajuan.index') }}" class="text-decoration-none {{ ($pengajuanMenunggu ?? 0) > 0 ? 'fw-semibold text-warning' : 'text-muted' }}">Menunggu verifikasi &rarr;</a></small>
            </div>
        </div>
    </div>

    {{-- Pembayaran Menunggu --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" @if(($pembayaranMenunggu ?? 0) > 0) style="border-left: 4px solid #0284C7 !important;" @endif>
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Verifikasi Bayar</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #E0F2FE; color: #0284C7;">
                        <i class="bi bi-wallet2"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-dark">{{ $pembayaranMenunggu ?? 0 }}</div>
                <small><a href="{{ route('pembayaran_sewa.index') }}" class="text-decoration-none {{ ($pembayaranMenunggu ?? 0) > 0 ? 'fw-semibold text-primary' : 'text-muted' }}">Perlu diperiksa &rarr;</a></small>
            </div>
        </div>
    </div>

    {{-- Komplain Belum Selesai --}}
    <div class="col-6 col-lg-3">
        <div class="card border-0 h-100" @if(($komplainBelumSelesai ?? 0) > 0) style="border-left: 4px solid #DC2626 !important;" @endif>
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Komplain Fasilitas</span>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #FEE2E2; color: #DC2626;">
                        <i class="bi bi-chat-square-dots-fill"></i>
                    </span>
                </div>
                <div class="fs-2 fw-bold lh-1 mb-1 text-dark">{{ $komplainBelumSelesai ?? 0 }}</div>
                <small><a href="{{ route('komplain_fasilitas.index') }}" class="text-decoration-none {{ ($komplainBelumSelesai ?? 0) > 0 ? 'fw-semibold text-danger' : 'text-muted' }}">Perlu penanganan &rarr;</a></small>
            </div>
        </div>
    </div>
</div>

{{-- Row 3: Pendapatan & Visualisasi Grafik --}}
@php
    $kamarTotalChart = (int) $jumlahKamarTersedia + (int) $jumlahKamarTerisi + (int) $jumlahKamarMaintenance;
    $pembayaranTotalChart = (int) ($pembayaranLunasCount ?? 0) + (int) ($pembayaranMenunggu ?? 0) + (int) ($pembayaranDitolakCount ?? 0);
@endphp
<div class="row g-4 mb-4">
    {{-- Card Distribusi Kamar --}}
    <div class="col-lg-5">
        <div class="card border-0 h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-pie-chart me-1" style="color: var(--primary-bata);"></i> Distribusi Kamar Kos
                </h6>
                <span class="badge bg-light text-muted border fw-normal">{{ $kamarTotalChart }} Total</span>
            </div>
            <div class="card-body d-flex flex-column justify-content-center p-4">
                @if($kamarTotalChart > 0)
                    <div style="height: 205px; position: relative;">
                        <canvas id="kamarStatusChart"></canvas>
                    </div>
                    <div class="row text-center mt-3 pt-3 border-top g-2" style="border-color: var(--border-subtle) !important;">
                        <div class="col-4">
                            <div class="text-success small fw-semibold">&#9679; Tersedia</div>
                            <div class="fw-bold text-dark">{{ $jumlahKamarTersedia }} <span class="text-muted fw-normal small">({{ round(($jumlahKamarTersedia / $kamarTotalChart) * 100) }}%)</span></div>
                        </div>
                        <div class="col-4">
                            <div class="small fw-semibold" style="color: var(--primary-bata);">&#9679; Terisi</div>
                            <div class="fw-bold text-dark">{{ $jumlahKamarTerisi }} <span class="text-muted fw-normal small">({{ round(($jumlahKamarTerisi / $kamarTotalChart) * 100) }}%)</span></div>
                        </div>
                        <div class="col-4">
                            <div class="text-warning small fw-semibold">&#9679; Maintenance</div>
                            <div class="fw-bold text-dark">{{ $jumlahKamarMaintenance }} <span class="text-muted fw-normal small">({{ round(($jumlahKamarMaintenance / $kamarTotalChart) * 100) }}%)</span></div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px; background-color: var(--cream); color: var(--primary-bata);">
                            <i class="bi bi-door-closed fs-4"></i>
                        </div>
                        <div class="fw-semibold text-dark small mb-1">Belum Ada Data Kamar</div>
                        <p class="small text-muted mb-0">Tambahkan kamar terlebih dahulu untuk melihat distribusi okupansi.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Visualisasi Verifikasi Pembayaran & Pendapatan --}}
    <div class="col-lg-7">
        <div class="card border-0 h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-cash-stack me-1" style="color: var(--primary-bata);"></i> Arus Pembayaran Sewa
                </h6>
                <a href="{{ route('pembayaran_sewa.index') }}" class="small text-decoration-none fw-semibold" style="color: var(--primary-bata);">Semua Pembayaran &rarr;</a>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background-color: var(--cream); border: 1px solid var(--border-krem);">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 48px; height: 48px; background: linear-gradient(135deg, var(--primary-bata), var(--primary-bata-dark));">
                        <i class="bi bi-cash-coin fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Pembayaran Terverifikasi</div>
                        <div class="fs-3 fw-bold lh-sm" style="color: var(--primary-bata);">
                            Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                        </div>
                        <div class="text-muted small">Akumulasi penerimaan sewa yang berstatus diterima.</div>
                    </div>
                </div>

                {{-- Chart Status Pembayaran --}}
                @if($pembayaranTotalChart > 0)
                    <div style="height: 170px; position: relative;">
                        <canvas id="pembayaranStatusBarChart"></canvas>
                    </div>
                @else
                    <div class="text-center py-4 text-muted">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 44px; height: 44px; background-color: var(--cream); color: var(--primary-bata);">
                            <i class="bi bi-bar-chart fs-5"></i>
                        </div>
                        <div class="fw-semibold text-dark small mb-1">Belum Ada Transaksi Pembayaran</div>
                        <p class="small text-muted mb-0">Grafik status verifikasi akan tampil setelah ada setoran pembayaran sewa.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Row 4: Monitoring Operasional Terkini (Pengajuan, Pembayaran, Komplain, Jatuh Tempo) --}}
<div class="row g-4 mb-4">
    {{-- Kolom Kiri: Pengajuan Terbaru & Pembayaran Perlu Verifikasi --}}
    <div class="col-lg-6">
        {{-- Pengajuan Sewa Menunggu / Terbaru --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-file-earmark-person me-1 text-warning"></i> Pengajuan Sewa Terbaru
                </h6>
                <a href="{{ route('pengajuan.index') }}" class="small text-decoration-none">Kelola Pengajuan &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            <tr>
                                <th>Calon Penghuni</th>
                                <th>Kamar</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pengajuanTerbaru ?? [] as $pg)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $pg->nama_calon }}</div>
                                        <div class="text-muted small">{{ $pg->no_hp }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            Kamar {{ $pg->kamar->nomor_kamar ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($pg->status_pengajuan === 'menunggu')
                                            <span class="badge bg-warning text-dark">Menunggu</span>
                                        @elseif($pg->status_pengajuan === 'disetujui')
                                            <span class="badge bg-success">Disetujui</span>
                                        @else
                                            <span class="badge bg-danger">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('pengajuan.show', $pg->id) }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                            Periksa
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">
                                        <i class="bi bi-inbox fs-4 d-block mb-1 text-muted"></i>
                                        Belum ada pengajuan sewa yang masuk.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Pembayaran Terbaru Perlu Verifikasi --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-wallet2 me-1 text-info"></i> Pembayaran Sewa Terbaru
                </h6>
                <a href="{{ route('pembayaran_sewa.index') }}" class="small text-decoration-none">Kelola Pembayaran &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            <tr>
                                <th>Penghuni / Kamar</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pembayaranTerbaru ?? [] as $pb)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $pb->sewa->penghuni->nama_lengkap ?? 'Penghuni' }}</div>
                                        <div class="text-muted small">Kamar {{ $pb->sewa->kamar->nomor_kamar ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <span class="fw-bold" style="color: var(--primary-bata);">
                                            Rp {{ number_format($pb->nominal, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($pb->status_verifikasi === 'menunggu')
                                            <span class="badge bg-warning text-dark">Menunggu</span>
                                        @elseif($pb->status_verifikasi === 'diterima')
                                            <span class="badge bg-success">Diterima</span>
                                        @else
                                            <span class="badge bg-danger">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('pembayaran_sewa.show', $pb->id) }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                            Rincian
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">
                                        <i class="bi bi-check2-circle fs-4 d-block mb-1 text-success"></i>
                                        Semua pengajuan pembayaran telah diverifikasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Jatuh Tempo & Komplain Terbaru --}}
    <div class="col-lg-6">
        {{-- Sewa Mendekati Jatuh Tempo / Menunggak --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-clock-history me-1 text-danger"></i> Perhatian Jatuh Tempo &amp; Siklus
                </h6>
                <a href="{{ route('monitoring.pembayaran') }}" class="small text-decoration-none">Buka Monitoring &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            <tr>
                                <th>Kamar &amp; Penghuni</th>
                                <th>Periode / Jatuh Tempo</th>
                                <th>Status Siklus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sewaJatuhTempo ?? [] as $jt)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">Kamar {{ $jt['sewa']->kamar->nomor_kamar ?? '-' }}</div>
                                        <div class="text-muted small">{{ $jt['sewa']->penghuni->nama_lengkap ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-medium">{{ \Carbon\Carbon::parse($jt['cycle']['periode_mulai'])->format('d M Y') }}</div>
                                        <div class="text-muted small">Rp {{ number_format($jt['cycle']['kewajiban'], 0, ',', '.') }}</div>
                                    </td>
                                    <td>
                                        @if($jt['cycle']['status'] === \App\Services\SiklusSewaService::STATUS_JATUH_TEMPO_HARI_INI)
                                            <span class="badge bg-warning text-dark">Jatuh Tempo Hari Ini</span>
                                        @elseif(str_starts_with($jt['cycle']['status'], \App\Services\SiklusSewaService::STATUS_MENUNGGAK))
                                            <span class="badge bg-danger">Menunggak ({{ $jt['cycle']['hari_terlambat'] ?? 0 }} hari)</span>
                                        @elseif($jt['cycle']['status'] === \App\Services\SiklusSewaService::STATUS_KURANG_BAYAR)
                                            <span class="badge bg-warning text-dark">Kurang Bayar</span>
                                        @else
                                            <span class="badge bg-secondary">{{ $jt['cycle']['status'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted small">
                                        <i class="bi bi-shield-check fs-4 d-block mb-1 text-success"></i>
                                        Tidak ada tunggakan atau sewa yang jatuh tempo mendesak saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Komplain Fasilitas Terbaru --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-chat-square-dots me-1 text-danger"></i> Komplain Fasilitas Terbaru
                </h6>
                <a href="{{ route('komplain_fasilitas.index') }}" class="small text-decoration-none">Kelola Komplain &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                            <tr>
                                <th>Kamar &amp; Judul</th>
                                <th>Pelapor</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($komplainTerbaru ?? [] as $kp)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">Kamar {{ $kp->sewa->kamar->nomor_kamar ?? '-' }}</div>
                                        <div class="text-muted small text-truncate" style="max-width: 180px;">{{ $kp->judul_komplain }}</div>
                                    </td>
                                    <td>
                                        <div class="small text-dark">{{ $kp->sewa->penghuni->nama_lengkap ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ \Carbon\Carbon::parse($kp->created_at)->diffForHumans() }}</div>
                                    </td>
                                    <td>
                                        @if($kp->status_penanganan === 'dilaporkan')
                                            <span class="badge bg-danger">Dilaporkan</span>
                                        @elseif($kp->status_penanganan === 'diproses')
                                            <span class="badge bg-warning text-dark">Diproses</span>
                                        @else
                                            <span class="badge bg-success">Selesai</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('komplain_fasilitas.show', $kp->id) }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                            Tindak
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">
                                        <i class="bi bi-emoji-smile fs-4 d-block mb-1 text-success"></i>
                                        Tidak ada laporan komplain fasilitas aktif.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- Script Chart.js Lokal --}}
<script src="{{ asset('vendor/chartjs/4.6.1/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Chart Status Kamar (Doughnut)
    const ctxKamar = document.getElementById('kamarStatusChart');
    if (ctxKamar && typeof Chart !== 'undefined') {
        const totalKamarChart = {{ (int) $jumlahKamarTersedia + (int) $jumlahKamarTerisi + (int) $jumlahKamarMaintenance }};
        new Chart(ctxKamar, {
            type: 'doughnut',
            data: {
                labels: ['Tersedia', 'Terisi', 'Maintenance'],
                datasets: [{
                    data: [
                        {{ (int) $jumlahKamarTersedia }},
                        {{ (int) $jumlahKamarTerisi }},
                        {{ (int) $jumlahKamarMaintenance }}
                    ],
                    backgroundColor: [
                        '#10B981', // Emerald green
                        '#B85042', // Brick red
                        '#F59E0B'  // Amber
                    ],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(32, 37, 45, 0.95)',
                        padding: 10,
                        cornerRadius: 8,
                        titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: 'bold' },
                        bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
                        callbacks: {
                            label: function(context) {
                                const val = context.raw;
                                const pct = totalKamarChart > 0 ? ((val / totalKamarChart) * 100).toFixed(1) : 0;
                                return ' ' + context.label + ': ' + val + ' Kamar (' + pct + '%)';
                            }
                        }
                    }
                },
                cutout: '72%'
            }
        });
    }

    // 2. Chart Pembayaran Bar
    const ctxBayar = document.getElementById('pembayaranStatusBarChart');
    if (ctxBayar && typeof Chart !== 'undefined') {
        new Chart(ctxBayar, {
            type: 'bar',
            data: {
                labels: ['Diterima / Lunas', 'Menunggu Verifikasi', 'Ditolak'],
                datasets: [{
                    label: 'Jumlah Transaksi',
                    data: [
                        {{ (int) ($pembayaranLunasCount ?? 0) }},
                        {{ (int) ($pembayaranMenunggu ?? 0) }},
                        {{ (int) ($pembayaranDitolakCount ?? 0) }}
                    ],
                    backgroundColor: [
                        '#10B981',
                        '#F59E0B',
                        '#EF4444'
                    ],
                    borderRadius: 6,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(32, 37, 45, 0.95)',
                        padding: 10,
                        cornerRadius: 8,
                        titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: 'bold' },
                        bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.raw + ' Transaksi';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 }
                        },
                        grid: {
                            color: '#F2EDE4'
                        }
                    },
                    x: {
                        ticks: {
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 }
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
