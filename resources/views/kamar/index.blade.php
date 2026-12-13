@extends('layouts.main') 
@section('title', 'Kelola Kamar Kos')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Kelola Data Kamar</h3>
        <p class="text-muted small mb-0">Daftar seluruh kamar kos, tipe hunian, fasilitas, harga sewa per bulan, dan status ketersediaan.</p>
    </div>
    <a href="{{ route('kamar.create') }}" class="btn btn-primary d-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Kamar Baru
    </a>
</div>

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Nomor Kamar</th>
                        <th>Tipe Kamar</th>
                        <th>Fasilitas</th>
                        <th>Harga per Bulan</th>
                        <th>Status Kamar</th>
                        <th style="width: 200px;" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td class="text-muted small">{{ $data->firstItem() + $loop->index }}</td>
                        <td>
                            <strong class="fs-6 text-dark">Kamar {{ $row->nomor_kamar }}</strong>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $row->tipe_kamar }}
                            </span>
                        </td>
                        <td style="min-width: 210px; max-width: 280px;">
                            @php
                                $fasilitasList = collect(preg_split('/[,;\n]+/', (string) $row->fasilitas))
                                    ->map(fn ($item) => trim($item))
                                    ->filter()
                                    ->values();
                            @endphp
                            @if($fasilitasList->isEmpty())
                                <span class="badge bg-light text-muted border fw-normal">Fasilitas standar</span>
                            @else
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    @foreach($fasilitasList->take(3) as $fasilitasItem)
                                        <span class="badge bg-light text-dark border fw-normal" style="font-size: 0.74rem; padding: 0.32em 0.58em;">
                                            {{ Str::limit($fasilitasItem, 20) }}
                                        </span>
                                    @endforeach
                                    @if($fasilitasList->count() > 3)
                                        <button type="button"
                                            class="badge border-0 fw-semibold"
                                            style="background-color: var(--primary-bata-soft); color: var(--primary-bata); font-size: 0.74rem; padding: 0.32em 0.58em; cursor: pointer;"
                                            data-bs-toggle="popover"
                                            data-bs-trigger="focus"
                                            data-bs-placement="top"
                                            title="Fasilitas Kamar {{ $row->nomor_kamar }}"
                                            data-bs-content="{{ $row->fasilitas }}">
                                            +{{ $fasilitasList->count() - 3 }} lainnya
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <strong style="color: var(--primary-bata);">
                                Rp {{ number_format($row->harga_per_bulan, 0, ',', '.') }}
                            </strong>
                            <span class="text-muted small">/ bln</span>
                        </td>
                        <td>
                            @if($row->status_kamar === 'tersedia')
                                <span class="badge bg-success">Tersedia</span>
                            @elseif($row->status_kamar === 'terisi')
                                <span class="badge bg-secondary">Terisi</span>
                            @else
                                <span class="badge bg-warning text-dark">Maintenance</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Aksi kamar {{ $row->nomor_kamar }}">
                                <a href="{{ route('kamar.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Kamar">
                                    <i class="bi bi-eye"></i>
                                    <span class="d-none d-xl-inline">Detail</span>
                                </a>
                                <a href="{{ route('kamar.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Kamar">
                                    <i class="bi bi-pencil"></i>
                                    <span class="d-none d-xl-inline">Edit</span>
                                </a>
                                <form action="{{ route('kamar.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus kamar {{ $row->nomor_kamar }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center gap-1" title="Hapus Kamar" aria-label="Hapus Kamar {{ $row->nomor_kamar }}">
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
                                <i class="bi bi-door-closed fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Data Kamar</h6>
                            <p class="small text-muted mb-3">Data kamar kos belum ditambahkan ke dalam database sistem.</p>
                            <a href="{{ route('kamar.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Kamar Sekarang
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
<div class="d-flex justify-content-between align-items-center mt-3">
    <div class="small text-muted">
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> kamar
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
        new bootstrap.Popover(el);
    });
});
</script>
@endpush

@endsection
