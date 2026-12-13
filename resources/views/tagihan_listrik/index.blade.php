@extends('layouts.main') 
@section('title', 'Tagihan Listrik')
@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
@endphp
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Kelola Tagihan Listrik</h3>
        <p class="text-muted small mb-0">Input tagihan listrik bulanan per kamar dan verifikasi bukti transfer penghuni.</p>
    </div>
    <a href="{{ route('tagihan_listrik.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Buat Tagihan Listrik
    </a>
</div>

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background-color: var(--cream);">
                    <tr>
                        <th style="width: 44px;">#</th>
                        <th>Kamar &amp; Penghuni</th>
                        <th>Periode</th>
                        <th>Nominal</th>
                        <th>Tgl Bayar</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th class="text-end" style="width: 190px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td>{{ $data->firstItem() + $loop->index }}</td>
                        <td>
                            @if($row->sewa && $row->sewa->kamar)
                                <strong>Kamar {{ $row->sewa->kamar->nomor_kamar }}</strong>
                            @else
                                <span class="text-muted">Kamar -</span>
                            @endif
                            <div class="small text-muted">
                                {{ $row->sewa?->penghuni?->nama_lengkap ?? 'Penghuni #' . $row->sewa_id }}
                            </div>
                        </td>
                        <td>
                            <strong>{{ $namaBulan[$row->bulan] ?? 'Bulan ' . $row->bulan }} {{ $row->tahun }}</strong>
                        </td>
                        <td class="text-nowrap"><strong style="color: var(--primary-bata);">Rp {{ number_format($row->nominal_tagihan, 0, ',', '.') }}</strong></td>
                        <td class="text-nowrap small">
                            {{ $row->tanggal_bayar ? \Carbon\Carbon::parse($row->tanggal_bayar)->format('d M Y') : '-' }}
                        </td>
                        <td>
                            @include('partials.berkas', ['path' => $row->bukti_transfer, 'url' => $row->bukti_transfer ? route('berkas.bukti-listrik', $row->id) : null])
                        </td>
                        <td>
                            @if($row->status_tagihan === 'lunas')
                                <span class="badge bg-success">Lunas</span>
                            @elseif($row->status_tagihan === 'menunggu_verifikasi')
                                <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                            @elseif($row->status_tagihan === 'ditolak')
                                <span class="badge bg-danger">Ditolak</span>
                                @if($row->catatan_admin)
                                    <div class="small text-danger mt-1">Alasan: {{ $row->catatan_admin }}</div>
                                @endif
                            @else
                                <span class="badge bg-secondary">Belum Bayar</span>
                            @endif

                            @if($row->verifiedBy)
                                <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                                    Oleh: {{ $row->verifiedBy->nama }}
                                    @if($row->verified_at)
                                        ({{ \Carbon\Carbon::parse($row->verified_at)->format('d/m/y H:i') }})
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex flex-column align-items-end gap-1">
                                @if($row->status_tagihan === 'menunggu_verifikasi')
                                <div class="btn-group btn-group-sm" role="group" aria-label="Verifikasi tagihan listrik">
                                    <form action="{{ route('tagihan_listrik.verifikasi', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Verifikasi pembayaran listrik ini sebagai lunas?')">
                                        @csrf
                                        <input type="hidden" name="status_tagihan" value="lunas">
                                        <button type="submit" class="btn btn-sm btn-success rounded-end-0 d-inline-flex align-items-center gap-1" title="Verifikasi Lunas">
                                            <i class="bi bi-check-lg"></i> Lunas
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTolakListrik{{ $row->id }}" title="Tolak Pembayaran">
                                        <i class="bi bi-x-lg"></i> Tolak
                                    </button>
                                </div>

                                <!-- Modal Tolak Pembayaran Listrik -->
                                <div class="modal fade text-start" id="modalTolakListrik{{ $row->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form action="{{ route('tagihan_listrik.verifikasi', $row->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status_tagihan" value="ditolak">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Tolak Pembayaran Listrik</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2">Masukkan alasan penolakan untuk penghuni:</p>
                                                    <textarea name="catatan_admin" class="form-control" rows="3" placeholder="Contoh: Bukti transfer tidak jelas atau nominal tidak sesuai." required></textarea>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-danger">Tolak Pembayaran</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                @endif

                                <div class="btn-group btn-group-sm" role="group" aria-label="Aksi tagihan listrik">
                                    <a href="{{ route('tagihan_listrik.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Tagihan">
                                        <i class="bi bi-eye"></i>
                                        <span class="d-none d-xxl-inline">Detail</span>
                                    </a>
                                    <a href="{{ route('tagihan_listrik.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Tagihan">
                                        <i class="bi bi-pencil"></i>
                                        <span class="d-none d-xxl-inline">Edit</span>
                                    </a>
                                    <form action="{{ route('tagihan_listrik.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus tagihan listrik ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center" title="Hapus Tagihan" aria-label="Hapus Tagihan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 54px; height: 54px; background: #FEF3C7; color: #D97706;">
                                <i class="bi bi-lightning-charge fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Tagihan Listrik</h6>
                            <p class="small text-muted mb-3">Tagihan listrik bulanan untuk kamar kos yang sedang disewa akan tampil di sini.</p>
                            <a href="{{ route('tagihan_listrik.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i>Buat Tagihan Listrik
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($data->hasPages())
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-center mt-3 gap-2">
    <div class="small text-muted">
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> tagihan
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif
@endsection
