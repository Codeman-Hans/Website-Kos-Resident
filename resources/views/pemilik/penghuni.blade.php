@extends('layouts.main')
@section('title', 'Rekapitulasi Penghuni Kos')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                <i class="bi bi-people-fill me-1"></i>Data Penghuni
            </span>
        </div>
        <h3 class="fw-bold mb-1" style="color: #2D3748;">Rekapitulasi Data Penghuni Kos</h3>
        <p class="text-muted small mb-0">Daftar seluruh penghuni kos, data kontak, dan status kontrak sewa kamar (Mode Pantau / Read-only).</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm px-3" style="border-radius: 8px;">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
    </a>
</div>

<div class="card shadow-sm border-0" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                <i class="bi bi-person-lines-fill"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Daftar Rekapitulasi Penghuni</h5>
                <small class="text-muted">Total {{ count($penghuni) }} data biodata penghuni kos terdaftar</small>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>Nama Lengkap</th>
                        <th>NIK</th>
                        <th>No. Handphone</th>
                        <th>Kontak Darurat</th>
                        <th>Alamat Asal</th>
                        <th>Kamar Saat Ini</th>
                        <th class="pe-4">Status Sewa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penghuni as $p)
                    @php
                        $sewaTerbaru = $p->sewa->first();
                    @endphp
                    <tr>
                        <td class="ps-4">{{ $loop->iteration }}</td>
                        <td>
                            <strong class="text-dark">{{ $p->nama_lengkap }}</strong>
                            <br><small class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $p->user->email ?? '-' }}</small>
                        </td>
                        <td><small class="font-monospace text-secondary fw-semibold">{{ $p->nik }}</small></td>
                        <td>
                            @if($p->no_hp)
                                <span><i class="bi bi-telephone me-1 text-muted"></i>{{ $p->no_hp }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td><small class="text-muted">{{ $p->kontak_darurat ?: '-' }}</small></td>
                        <td><small class="text-muted">{{ Str::limit($p->alamat_asal, 30) ?: '-' }}</small></td>
                        <td>
                            @if($sewaTerbaru && $sewaTerbaru->kamar)
                                <strong class="text-dark">Kamar {{ $sewaTerbaru->kamar->nomor_kamar }}</strong>
                                <br><small class="text-muted">{{ $sewaTerbaru->kamar->tipe_kamar }}</small>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="pe-4">
                            @if($sewaTerbaru && $sewaTerbaru->status_sewa === 'aktif')
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Sewa Aktif</span>
                                <br><small class="text-muted">Sejak {{ \Carbon\Carbon::parse($sewaTerbaru->tanggal_mulai)->format('d M Y') }}</small>
                            @elseif($sewaTerbaru)
                                <span class="badge bg-secondary">Selesai</span>
                            @else
                                <span class="badge bg-light text-muted border">Belum ada sewa</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="fs-2 mb-2">👥</div>
                            <h6 class="fw-semibold text-secondary mb-1">Belum Ada Data Penghuni Kos</h6>
                            <p class="small text-muted mb-0">Daftar penghuni kos aktif maupun riwayat masa sewa akan tercatat di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
