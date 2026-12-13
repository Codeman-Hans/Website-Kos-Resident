@extends('layouts.main') 
@section('title', 'Pembayaran Sewa')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Kelola Pembayaran Sewa</h3>
        <p class="text-muted small mb-0">Daftar setoran pembayaran sewa dari penghuni kos dan riwayat verifikasi.</p>
    </div>
    <a href="{{ route('pembayaran_sewa.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Catat Pembayaran
    </a>
</div>

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background-color: var(--cream);">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Kamar &amp; Penghuni</th>
                        <th>Tgl Bayar</th>
                        <th>Periode Sewa</th>
                        <th>Nominal</th>
                        <th>Bukti Transfer</th>
                        <th>Status Verifikasi</th>
                        <th class="text-end" style="width: 240px;">Aksi</th>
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
                        <td>{{ \Carbon\Carbon::parse($row->tanggal_bayar)->format('d M Y') }}</td>
                        <td>
                            <div class="small">
                                {{ \Carbon\Carbon::parse($row->periode_mulai)->format('d M Y') }}
                                <br>s/d {{ \Carbon\Carbon::parse($row->periode_selesai)->format('d M Y') }}
                            </div>
                        </td>
                        <td>
                            <strong style="color: var(--primary-bata);">Rp {{ number_format($row->nominal, 0, ',', '.') }}</strong>
                        </td>
                        <td>
                            @include('partials.berkas', ['path' => $row->bukti_transfer, 'url' => $row->bukti_transfer ? route('berkas.bukti-sewa', $row->id) : null])
                        </td>
                        <td>
                            @if($row->status_verifikasi === 'diterima')
                                <span class="badge bg-success">Diterima</span>
                            @elseif($row->status_verifikasi === 'ditolak')
                                <span class="badge bg-danger">Ditolak</span>
                                @if($row->catatan_admin)
                                    <div class="small text-danger mt-1">Alasan: {{ $row->catatan_admin }}</div>
                                @endif
                            @else
                                <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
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
                                @if($row->status_verifikasi === 'menunggu')
                                <div class="btn-group btn-group-sm" role="group" aria-label="Verifikasi pembayaran">
                                    <form action="{{ route('pembayaran_sewa.verifikasi', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Setujui pembayaran sewa ini?')">
                                        @csrf
                                        <input type="hidden" name="status_verifikasi" value="diterima">
                                        <button type="submit" class="btn btn-sm btn-success rounded-end-0 d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-check-lg"></i> Terima
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTolakSewa{{ $row->id }}">
                                        <i class="bi bi-x-lg"></i> Tolak
                                    </button>
                                </div>

                                <!-- Modal Tolak Pembayaran Sewa -->
                                <div class="modal fade text-start" id="modalTolakSewa{{ $row->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form action="{{ route('pembayaran_sewa.verifikasi', $row->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status_verifikasi" value="ditolak">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Tolak Pembayaran Sewa</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2">Masukkan alasan penolakan untuk penghuni:</p>
                                                    <textarea name="catatan_admin" class="form-control" rows="3" placeholder="Contoh: Bukti transfer tidak terbaca / nominal tidak sesuai." required></textarea>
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

                                @php
                                    $waVerifikasiUrl = null;
                                    if ($row->status_verifikasi === 'diterima') {
                                        $waVerifikasiUrl = \App\Helpers\WhatsAppHelper::konfirmasiDiterima($row);
                                    } elseif ($row->status_verifikasi === 'ditolak') {
                                        $waVerifikasiUrl = \App\Helpers\WhatsAppHelper::notifikasiDitolak($row);
                                    }
                                @endphp

                                <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Aksi pembayaran">
                                        <a href="{{ route('pembayaran_sewa.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Pembayaran">
                                            <i class="bi bi-eye"></i>
                                            <span class="d-none d-xl-inline">Detail</span>
                                        </a>
                                        <a href="{{ route('pembayaran_sewa.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Pembayaran">
                                            <i class="bi bi-pencil"></i>
                                            <span class="d-none d-xl-inline">Edit</span>
                                        </a>
                                        <form action="{{ route('pembayaran_sewa.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus catatan pembayaran ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center gap-1" title="Hapus Pembayaran" aria-label="Hapus Pembayaran">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                    @if($waVerifikasiUrl)
                                        <a href="{{ $waVerifikasiUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" title="{{ $row->status_verifikasi === 'diterima' ? 'Kirim WA Konfirmasi' : 'Kirim WA Penolakan' }}">
                                            <i class="bi bi-whatsapp"></i>
                                            <span class="d-none d-xxl-inline">{{ $row->status_verifikasi === 'diterima' ? 'WA Konfirmasi' : 'WA Penolakan' }}</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 54px; height: 54px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-wallet2 fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Catatan Pembayaran Sewa</h6>
                            <p class="small text-muted mb-0">Pembayaran sewa dari penghuni atau input manual admin akan tercatat di sini.</p>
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
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> transaksi
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif
@endsection
