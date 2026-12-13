@extends('layouts.main')
@section('title', 'Kelola Akun Admin')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                <i class="bi bi-person-gear me-1"></i>Akses Staf
            </span>
        </div>
        <h3 class="fw-bold mb-1" style="color: #2D3748;">Kelola Akun Admin Kos</h3>
        <p class="text-muted small mb-0">Manajemen akun staf/admin pengelola operasional kos.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pemilik.admin.create') }}" class="btn text-white btn-sm px-3 shadow-sm" style="background-color: var(--brand); border-radius: 8px;">
            <i class="bi bi-person-plus-fill me-1"></i>+ Tambah Admin Baru
        </a>
        <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm px-3" style="border-radius: 8px;">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
    </div>
</div>

<div class="card shadow-sm border-0" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Daftar Akun Administrator</h5>
                <small class="text-muted">Total {{ $admins->total() }} akun staf operasional kos</small>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>Nama Admin</th>
                        <th>Email</th>
                        <th>Status Akun</th>
                        <th>Wajib Ganti Password</th>
                        <th>Dibuat Pada</th>
                        <th class="pe-4" style="width: 200px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($admins as $a)
                    <tr>
                        <td class="ps-4">{{ ($admins->currentPage() - 1) * $admins->perPage() + $loop->iteration }}</td>
                        <td>
                            <strong class="text-dark">{{ $a->nama }}</strong>
                        </td>
                        <td>
                            <i class="bi bi-envelope me-1 text-muted"></i>{{ $a->email }}
                        </td>
                        <td>
                            @if($a->is_active)
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>
                            @else
                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            @if($a->force_change_password)
                                <span class="badge bg-warning text-dark"><i class="bi bi-key me-1"></i>Wajib</span>
                            @else
                                <span class="badge bg-light text-muted border">Sudah Diganti</span>
                            @endif
                        </td>
                        <td>{{ $a->created_at ? $a->created_at->format('d M Y') : '-' }}</td>
                        <td class="pe-4">
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="{{ route('pemilik.admin.edit', $a->id) }}" class="btn btn-sm btn-outline-warning" style="border-radius: 6px;">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </a>

                                <form action="{{ route('pemilik.admin.toggle-active', $a->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status aktif akun {{ $a->nama }}?')">
                                    @csrf @method('PATCH')
                                    @if($a->is_active)
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 6px;">
                                            <i class="bi bi-slash-circle me-1"></i>Nonaktifkan
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-sm btn-outline-success" style="border-radius: 6px;">
                                            <i class="bi bi-check-circle me-1"></i>Aktifkan
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <div class="fs-2 mb-2">👤</div>
                            <h6 class="fw-semibold text-secondary mb-1">Belum Ada Akun Admin</h6>
                            <p class="small text-muted mb-3">Akun staf pengelola operasional kos yang dibuat pemilik akan tercatat di sini.</p>
                            <a href="{{ route('pemilik.admin.create') }}" class="btn btn-sm text-white px-3" style="background-color: var(--brand); border-radius: 8px;">
                                <i class="bi bi-plus-lg me-1"></i>+ Tambah Admin Baru
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-4">
    {{ $admins->links() }}
</div>
@endsection
