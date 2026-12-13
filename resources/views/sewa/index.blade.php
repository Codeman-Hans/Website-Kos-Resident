@extends('layouts.main') 
@section('title', 'Data Kontrak Sewa')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Kelola Kontrak Sewa</h3>
        <p class="text-muted small mb-0">Daftar kontrak sewa aktif dan riwayat sewa kamar kos.</p>
    </div>
    <a href="{{ route('sewa.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Kontrak Sewa
    </a>
</div>

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background-color: var(--cream);">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Kamar</th>
                        <th>Penghuni</th>
                        <th>Periode Kontrak</th>
                        <th>Harga Sewa</th>
                        <th>Pola Bayar</th>
                        <th>Status Sewa</th>
                        <th class="text-end" style="width: 190px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td>{{ $data->firstItem() + $loop->index }}</td>
                        <td>
                            @if($row->kamar)
                                <strong>Kamar {{ $row->kamar->nomor_kamar }}</strong>
                                <div class="small text-muted">{{ $row->kamar->tipe_kamar }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($row->penghuni)
                                <strong>{{ $row->penghuni->nama_lengkap }}</strong>
                                <div class="small text-muted">{{ $row->penghuni->no_hp }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div>Mulai: {{ \Carbon\Carbon::parse($row->tanggal_mulai)->format('d M Y') }}</div>
                            <div class="small text-muted">
                                Selesai: {{ $row->tanggal_selesai ? \Carbon\Carbon::parse($row->tanggal_selesai)->format('d M Y') : 'Berjalan' }}
                            </div>
                        </td>
                        <td><strong>Rp {{ number_format($row->harga_sewa, 0, ',', '.') }}</strong></td>
                        <td><span class="badge bg-light text-dark border">{{ ucfirst($row->pola_bayar) }}</span></td>
                        <td>
                            @if($row->status_sewa === 'aktif')
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary">Selesai</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Aksi kontrak sewa">
                                <a href="{{ route('sewa.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Sewa">
                                    <i class="bi bi-eye"></i>
                                    <span class="d-none d-xl-inline">Detail</span>
                                </a>
                                <a href="{{ route('sewa.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Sewa">
                                    <i class="bi bi-pencil"></i>
                                    <span class="d-none d-xl-inline">Edit</span>
                                </a>
                                <form action="{{ route('sewa.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus kontrak sewa ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center" title="Hapus Sewa" aria-label="Hapus Sewa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 54px; height: 54px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-key fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Kontrak Sewa</h6>
                            <p class="small text-muted mb-3">Kontrak sewa terbentuk otomatis saat pengajuan disetujui atau ditambah manual.</p>
                            <a href="{{ route('sewa.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Kontrak Sewa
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
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> kontrak
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif
@endsection
