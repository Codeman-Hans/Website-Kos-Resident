@extends('layouts.main') 
@section('title', 'Komplain Fasilitas')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Data Komplain Fasilitas</h3>
        <p class="text-muted small mb-0">Daftar keluhan kerusakan fasilitas kos dari penghuni dan status perbaikannya.</p>
    </div>
    <a href="{{ route('komplain_fasilitas.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Komplain
    </a>
</div>

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--cream);">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Kamar &amp; Penghuni</th>
                        <th>Tanggal Lapor</th>
                        <th>Deskripsi Masalah</th>
                        <th>Foto Bukti</th>
                        <th>Status Penanganan</th>
                        <th class="text-end" style="min-width: 210px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td>{{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}</td>
                        <td>
                            <strong>Kamar {{ $row->sewa->kamar->nomor_kamar ?? '-' }}</strong>
                            <br><small class="text-muted">{{ $row->sewa->penghuni->nama_lengkap ?? $row->sewa->penghuni->user->nama ?? '-' }}</small>
                        </td>
                        <td>{{ \Carbon\Carbon::parse($row->tanggal_lapor)->format('d M Y') }}</td>
                        <td>{{ Str::limit($row->deskripsi_masalah, 60) }}</td>
                        <td>
                            @include('partials.berkas', ['path' => $row->foto_bukti, 'url' => $row->foto_bukti ? route('berkas.foto-komplain', $row->id) : null])
                        </td>
                        <td>
                            @if($row->status_penanganan === 'selesai')
                                <span class="badge bg-success">Selesai</span>
                            @elseif($row->status_penanganan === 'diproses')
                                <span class="badge bg-info text-dark">Diproses</span>
                            @else
                                <span class="badge bg-warning text-dark">Dilaporkan</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 align-items-center justify-content-end">
                                @if($row->status_penanganan === 'dilaporkan')
                                <form action="{{ route('komplain_fasilitas.status', $row->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_penanganan" value="diproses">
                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Mulai proses penanganan">Proses</button>
                                </form>
                                @elseif($row->status_penanganan === 'diproses')
                                <form action="{{ route('komplain_fasilitas.status', $row->id) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_penanganan" value="selesai">
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Tandai sudah selesai">Selesaikan</button>
                                </form>
                                @endif

                                <div class="btn-group btn-group-sm" role="group" aria-label="Aksi komplain">
                                    <a href="{{ route('komplain_fasilitas.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Komplain">
                                        <i class="bi bi-eye"></i>
                                        <span class="d-none d-xl-inline">Detail</span>
                                    </a>
                                    <a href="{{ route('komplain_fasilitas.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Komplain">
                                        <i class="bi bi-pencil"></i>
                                        <span class="d-none d-xl-inline">Edit</span>
                                    </a>
                                    <form action="{{ route('komplain_fasilitas.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus komplain ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center" title="Hapus Komplain" aria-label="Hapus Komplain">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 54px; height: 54px; background: #FEE2E2; color: #DC2626;">
                                <i class="bi bi-tools fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Tidak Ada Komplain Fasilitas</h6>
                            <p class="small text-muted mb-0">Semua fasilitas kos berjalan normal dan belum ada keluhan perbaikan yang dilaporkan.</p>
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
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> komplain
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif
@endsection
