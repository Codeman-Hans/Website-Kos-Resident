@extends('layouts.main')
@section('title', 'Rekapitulasi Kamar Kos')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                <i class="bi bi-eye-fill me-1"></i>Mode Pemantauan
            </span>
        </div>
        <h3 class="fw-bold mb-1" style="color: #2D3748;">Rekapitulasi Data Kamar Kos</h3>
        <p class="text-muted small mb-0">Informasi status ketersediaan, fasilitas, tarif, dan penghuni kamar saat ini (Mode Pantau / Read-only).</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm px-3" style="border-radius: 8px;">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
    </a>
</div>

<!-- Kartu Ringkasan Okupansi -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-door-closed me-1"></i>Total Kamar</div>
                <h4 class="mb-0 fw-bold text-dark">{{ $totalKamar }}</h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-person-check-fill me-1" style="color: var(--brand);"></i>Kamar Terisi</div>
                <h4 class="mb-0 fw-bold" style="color: var(--brand);">{{ $kamarTerisi }}</h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-check-circle-fill me-1 text-success"></i>Kamar Tersedia</div>
                <h4 class="mb-0 fw-bold text-success">{{ $kamarTersedia }}</h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-pie-chart-fill me-1 text-info"></i>Tingkat Okupansi</div>
                <h4 class="mb-0 fw-bold text-dark">{{ $persentaseOkupansi }}%</h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                <i class="bi bi-door-open-fill"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Daftar Status Seluruh Kamar</h5>
                <small class="text-muted">Status fisik, tarif sewa, dan informasi penghuni berjalan</small>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>Foto</th>
                        <th>Nomor Kamar</th>
                        <th>Tipe Kamar</th>
                        <th>Fasilitas</th>
                        <th>Tarif / Bulan</th>
                        <th>Status</th>
                        <th class="pe-4">Penghuni Aktif</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kamar as $k)
                    @php
                        $sewaAktif = $k->sewa->first();
                        $foto = \App\Helpers\KamarFotoHelper::getFotoUtama($k);
                    @endphp
                    <tr>
                        <td class="ps-4">{{ $loop->iteration }}</td>
                        <td style="width: 70px;">
                            @if($foto['has_foto'] ?? false)
                                <img src="{{ $foto['url'] }}" alt="Kamar {{ $k->nomor_kamar }}" class="rounded shadow-sm object-fit-cover" style="width: 60px; height: 45px;">
                            @else
                                <div style="width: 60px; height: 45px;">
                                    @include('partials.kamar-placeholder', ['compact' => true])
                                </div>
                            @endif
                        </td>
                        <td><strong class="fs-6 text-dark">{{ $k->nomor_kamar }}</strong></td>
                        <td><span class="badge bg-secondary">{{ $k->tipe_kamar }}</span></td>
                        <td><small class="text-muted">{{ $k->fasilitas ?: '-' }}</small></td>
                        <td><strong>Rp {{ number_format($k->harga_per_bulan, 0, ',', '.') }}</strong></td>
                        <td>
                            @if($k->status_kamar === 'terisi')
                                <span class="badge" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600;"><i class="bi bi-person-fill me-1"></i>Terisi</span>
                            @elseif($k->status_kamar === 'tersedia')
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Tersedia</span>
                            @else
                                <span class="badge bg-warning text-dark"><i class="bi bi-wrench me-1"></i>Maintenance</span>
                            @endif
                        </td>
                        <td class="pe-4">
                            @if($sewaAktif && $sewaAktif->penghuni)
                                <div><strong class="text-dark">{{ $sewaAktif->penghuni->nama_lengkap ?? $sewaAktif->penghuni->user->nama ?? '-' }}</strong></div>
                                <small class="text-muted">
                                    Mulai: {{ \Carbon\Carbon::parse($sewaAktif->tanggal_mulai)->format('d M Y') }} &bull;
                                    HP: {{ $sewaAktif->penghuni->no_hp ?: '-' }}
                                </small>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="fs-2 mb-2">🚪</div>
                            <h6 class="fw-semibold text-secondary mb-1">Belum Ada Data Kamar Terdaftar</h6>
                            <p class="small text-muted mb-0">Data kamar kos belum ditambahkan ke dalam sistem oleh staf admin.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
