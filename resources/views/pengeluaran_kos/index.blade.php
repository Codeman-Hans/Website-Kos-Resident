@extends('layouts.main') 
@section('title', 'Pengeluaran Kos')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Data Pengeluaran Operasional Kos</h3>
        <p class="text-muted small mb-0">Pencatatan seluruh biaya operasional, perawatan, dan pengeluaran kos.</p>
    </div>
    <a href="{{ route('pengeluaran_kos.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Pengeluaran
    </a>
</div>

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--cream);">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                        <th>Dicatat Oleh</th>
                        <th class="text-end" style="width: 190px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td>{{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}</td>
                        <td>{{ \Carbon\Carbon::parse($row->tanggal)->format('d M Y') }}</td>
                        <td><span class="badge bg-secondary">{{ $row->kategori }}</span></td>
                        <td><strong>Rp {{ number_format($row->nominal, 0, ',', '.') }}</strong></td>
                        <td>{{ $row->keterangan ?: '-' }}</td>
                        <td><small class="text-muted">{{ $row->user->nama ?? '-' }}</small></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Aksi pengeluaran">
                                <a href="{{ route('pengeluaran_kos.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Pengeluaran">
                                    <i class="bi bi-eye"></i>
                                    <span class="d-none d-xl-inline">Detail</span>
                                </a>
                                <a href="{{ route('pengeluaran_kos.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Pengeluaran">
                                    <i class="bi bi-pencil"></i>
                                    <span class="d-none d-xl-inline">Edit</span>
                                </a>
                                <form action="{{ route('pengeluaran_kos.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus pengeluaran ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center" title="Hapus Pengeluaran" aria-label="Hapus Pengeluaran">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 54px; height: 54px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-receipt fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Catatan Pengeluaran</h6>
                            <p class="small text-muted mb-3">Catatan operasional, pemeliharaan, dan biaya fasilitas akan terdata di sini.</p>
                            <a href="{{ route('pengeluaran_kos.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i>Catat Pengeluaran Baru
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
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> pengeluaran
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif
@endsection
