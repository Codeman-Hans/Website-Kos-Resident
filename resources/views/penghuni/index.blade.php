@extends('layouts.main') 
@section('title', 'Data Penghuni')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Kelola Data Penghuni</h3>
        <p class="text-muted small mb-0">Daftar biodata penghuni kos, NIK, kontak darurat, dan relasi akun login.</p>
    </div>
    <a href="{{ route('penghuni.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Penghuni
    </a>
</div>

@if(session('reset_password_info'))
@php $rp = session('reset_password_info'); @endphp
<div class="card border-warning shadow mb-4" id="panelResetPassword">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
        <span><i class="bi bi-shield-lock-fill me-1"></i> Password Berhasil Direset — {{ $rp['nama'] }}</span>
        <button type="button" class="btn-close" onclick="document.getElementById('panelResetPassword').remove()"></button>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            <strong>⚠️ Penting:</strong> Password baru hanya ditampilkan sekali. Catat dan sampaikan langsung ke penghuni.
            Penghuni wajib ganti password saat login berikutnya.
        </p>
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="form-label text-muted small mb-1">ID Login (Email)</label>
                <div class="input-group">
                    <input type="text" class="form-control form-control-sm" id="rpEmail" value="{{ $rp['id_login'] }}" readonly>
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="salinTeks('rpEmail', this)" title="Salin ID Login">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
            </div>
            <div class="col-sm-6">
                <label class="form-label text-muted small mb-1">Password Baru</label>
                <div class="input-group">
                    <input type="password" class="form-control form-control-sm" id="rpPassword" value="{{ $rp['password_baru'] }}" readonly>
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="togglePasswordVisibility('rpPassword', this)" title="Tampilkan/Sembunyikan">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="salinTeks('rpPassword', this)" title="Salin Password">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
            </div>
        </div>
        @if($rp['no_hp'])
        @php
            $rpDigits = preg_replace('/\D/', '', $rp['no_hp']);
            if (str_starts_with($rpDigits, '0')) { $rpDigits = '62' . substr($rpDigits, 1); }
            $rpAppUrl = config('app.url', 'http://localhost');
            $rpPesan  = "Halo {$rp['nama']},%0A%0APassword akun Anda telah direset oleh Admin.%0A%0ASilakan login di:{$rpAppUrl}/login%0A%0AHubungi Admin untuk mendapatkan password baru Anda. Anda akan diminta mengganti password setelah login.%0A%0ATerima kasih!";
        @endphp
        <a href="https://wa.me/{{ $rpDigits }}?text={{ $rpPesan }}" target="_blank" class="btn btn-warning btn-sm">
            <i class="bi bi-whatsapp me-1"></i> Beritahu via WhatsApp
        </a>
        <span class="text-muted small ms-2">Password <strong>tidak</strong> disertakan dalam pesan WA.</span>
        @endif
    </div>
</div>
@endif

<div class="card shadow-sm border-0 overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-compact mb-0 align-middle">
                <thead style="background-color: var(--cream);">
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Nama Lengkap</th>
                        <th>NIK</th>
                        <th>No. HP</th>
                        <th>Akun Login</th>
                        <th>Kontak Darurat</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td>{{ $data->firstItem() + $loop->index }}</td>
                        <td><strong class="fs-6">{{ $row->nama_lengkap }}</strong></td>
                        <td>
                            @if(str_starts_with($row->nik, 'BELUM-ISI-'))
                                <span class="badge bg-warning text-dark">Placeholder (Belum Dilengkapi)</span>
                            @else
                                <code>{{ $row->nik }}</code>
                            @endif
                        </td>
                        <td>{{ $row->no_hp }}</td>
                        <td style="max-width: 190px;">
                            @if($row->user)
                                <div class="text-truncate" title="{{ $row->user->email }}">{{ $row->user->email }}</div>
                                @if(!$row->user->is_active)
                                    <span class="badge bg-danger mt-1">Non-aktif</span>
                                @endif
                            @else
                                <span class="text-muted small">Tanpa Akun</span>
                            @endif
                        </td>
                        <td class="small" style="max-width: 150px;">{{ $row->kontak_darurat ?: '-' }}</td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Aksi penghuni {{ $row->nama_lengkap }}">
                                <a href="{{ route('penghuni.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center" title="Detail Penghuni" aria-label="Detail Penghuni">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('penghuni.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center" title="Edit Penghuni" aria-label="Edit Penghuni">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if($row->user && $row->user->role === 'penghuni')
                                <form action="{{ route('penghuni.reset-password', $row->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Reset password {{ $row->nama_lengkap }}? Password baru akan dibuat dan penghuni wajib ganti saat login berikutnya.')">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm rounded-0 d-inline-flex align-items-center" title="Reset Password" aria-label="Reset Password">
                                        <i class="bi bi-key"></i>
                                    </button>
                                </form>
                                @endif
                                <form action="{{ route('penghuni.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data penghuni {{ $row->nama_lengkap }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center" title="Hapus Penghuni" aria-label="Hapus Penghuni">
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
                                <i class="bi bi-people fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Data Penghuni</h6>
                            <p class="small text-muted mb-3">Biodata penghuni yang disetujui atau ditambahkan akan terdaftar di sini.</p>
                            <a href="{{ route('penghuni.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Penghuni Baru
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
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> penghuni
    </div>
    <div>
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
function salinTeks(inputId, btn) {
    const input = document.getElementById(inputId);
    navigator.clipboard.writeText(input.value).then(function () {
        const icon = btn.querySelector('i');
        icon.className = 'bi bi-check-lg text-success';
        setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 2000);
    }).catch(function () {
        input.select();
        document.execCommand('copy');
    });
}

function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
@endpush
