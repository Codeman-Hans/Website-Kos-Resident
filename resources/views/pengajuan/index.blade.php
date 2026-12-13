@extends('layouts.main') 
@section('title', 'Data Pengajuan Sewa')
@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Kelola Pengajuan Sewa</h3>
        <p class="text-muted small mb-0">Daftar pengajuan calon penghuni kos, verifikasi persetujuan (ACC), dan penolakan.</p>
    </div>
    <a href="{{ route('pengajuan.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Pengajuan
    </a>
</div>

@if(session('akun_baru'))
@php $akun = session('akun_baru'); @endphp
<div class="card border-success shadow mb-4" id="panelAkunBaru">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-check-fill me-1"></i> Akun Penghuni Berhasil Dibuat — Kamar {{ $akun['nomor_kamar'] }}</span>
        <button type="button" class="btn-close btn-close-white" onclick="document.getElementById('panelAkunBaru').remove()"></button>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            <strong>⚠️ Penting:</strong> Password hanya ditampilkan sekali di sini. Catat dan sampaikan ke penghuni secara langsung.
            Jangan kirim password melalui teks/WA — gunakan tombol WA di bawah untuk pesan panduan login.
        </p>
        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label class="form-label text-muted small mb-1">Nama Penghuni</label>
                <div class="input-group">
                    <input type="text" class="form-control form-control-sm" id="akunNama" value="{{ $akun['nama'] }}" readonly>
                </div>
            </div>
            <div class="col-sm-6">
                <label class="form-label text-muted small mb-1">
                    {{ $akun['is_dummy_email'] ? 'ID Login (dibuat otomatis dari nomor HP)' : 'ID Login (Email)' }}
                </label>
                <div class="input-group">
                    <input type="text" class="form-control form-control-sm" id="akunEmail" value="{{ $akun['email'] }}" readonly>
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="salinTeks('akunEmail', this)" title="Salin ID Login">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
                @if($akun['is_dummy_email'])
                <div class="form-text text-warning">Email ini dibuat otomatis. Penghuni login menggunakan ID ini, bukan email pribadi.</div>
                @endif
            </div>
            <div class="col-sm-6">
                <label class="form-label text-muted small mb-1">Password Sementara</label>
                <div class="input-group">
                    <input type="password" class="form-control form-control-sm" id="akunPassword" value="{{ $akun['password'] }}" readonly>
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="togglePasswordVisibility('akunPassword', this)" title="Tampilkan/Sembunyikan">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" onclick="salinTeks('akunPassword', this)" title="Salin Password">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
                <div class="form-text">Penghuni wajib ganti password saat login pertama kali.</div>
            </div>
            <div class="col-sm-6">
                <label class="form-label text-muted small mb-1">Nomor HP Penghuni</label>
                <div class="input-group">
                    <input type="text" class="form-control form-control-sm" id="akunNoHp" value="{{ $akun['no_hp'] }}" readonly>
                </div>
            </div>
        </div>
        <hr>
        <p class="small text-muted mb-2">
            Klik tombol di bawah untuk membuka draf WhatsApp kepada penghuni.
            Pesan berisi panduan login — <strong>tanpa password</strong>. Sampaikan password secara terpisah.
        </p>
        @php
            $digits = preg_replace('/\D/', '', $akun['no_hp']);
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }
            $appUrl  = config('app.url', 'http://localhost');
            $waNama  = rawurlencode($akun['nama']);
            $waKamar = rawurlencode($akun['nomor_kamar']);
            $waUrl   = rawurlencode($appUrl . '/login');
            $waPesan = "Halo {$akun['nama']},%0A%0APengajuan sewa Kamar {$akun['nomor_kamar']} Anda telah *disetujui*. 🎉%0A%0ASilakan login ke aplikasi kos kami:%0A{$appUrl}/login%0A%0AID Login Anda sudah disiapkan. Hubungi Admin untuk mendapatkan ID Login dan password sementara Anda (akan diminta ganti password saat pertama login).%0A%0ATerima kasih!";
        @endphp
        <a href="https://wa.me/{{ $digits }}?text={{ $waPesan }}"
           target="_blank"
           class="btn btn-success btn-sm"
           id="waLink">
            <i class="bi bi-whatsapp me-1"></i> Kirim Panduan Login via WhatsApp
        </a>
        <span class="text-muted small ms-2">Password <strong>tidak</strong> disertakan dalam pesan WA.</span>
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
                        <th>Calon Penghuni</th>
                        <th>Kontak</th>
                        <th>Kamar</th>
                        <th>Tgl Pengajuan</th>
                        <th>Status</th>
                        <th>Pemroses</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr>
                        <td>{{ $data->firstItem() + $loop->index }}</td>
                        <td>
                            <strong class="fs-6">{{ $row->nama_calon }}</strong>
                            @if($row->email)<div class="small text-muted">{{ $row->email }}</div>@endif
                        </td>
                        <td>{{ $row->no_hp }}</td>
                        <td>
                            @if($row->kamar)
                                <strong>Kamar {{ $row->kamar->nomor_kamar }}</strong>
                                <div class="small text-muted">{{ $row->kamar->tipe_kamar }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($row->tanggal_pengajuan)->format('d M Y') }}</td>
                        <td>
                            @if($row->status_pengajuan === 'menunggu')
                                <span class="badge bg-warning text-dark">Menunggu</span>
                            @elseif($row->status_pengajuan === 'disetujui')
                                <span class="badge bg-success">Disetujui</span>
                            @else
                                <span class="badge bg-danger">Ditolak</span>
                            @endif
                        </td>
                        <td class="small">
                            @if($row->diprosesOleh)
                                <span>{{ $row->diprosesOleh->nama }}</span>
                                <div class="text-muted">{{ $row->diproses_at ? \Carbon\Carbon::parse($row->diproses_at)->format('d/m/y H:i') : '' }}</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex flex-column align-items-end gap-1">
                                @if($row->status_pengajuan === 'menunggu')
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Verifikasi pengajuan">
                                        <form action="{{ route('pengajuan.acc', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Setujui (ACC) pengajuan {{ $row->nama_calon }}? Akun login, data penghuni, dan kontrak sewa aktif akan dibuat otomatis.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success rounded-end-0 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-check-lg"></i> ACC
                                            </button>
                                        </form>
                                        <form action="{{ route('pengajuan.tolak', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Tolak pengajuan {{ $row->nama_calon }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-start-0 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-x-lg"></i> Tolak
                                            </button>
                                        </form>
                                    </div>
                                @endif
                                <div class="btn-group btn-group-sm" role="group" aria-label="Aksi pengajuan">
                                    <a href="{{ route('pengajuan.show', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Detail Pengajuan">
                                        <i class="bi bi-eye"></i>
                                        <span class="d-none d-xxl-inline">Detail</span>
                                    </a>
                                    @if($row->status_pengajuan !== 'disetujui')
                                        <a href="{{ route('pengajuan.edit', $row->id) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" title="Edit Pengajuan">
                                            <i class="bi bi-pencil"></i>
                                            <span class="d-none d-xxl-inline">Edit</span>
                                        </a>
                                        <form action="{{ route('pengajuan.destroy', $row->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data pengajuan ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-start-0 d-inline-flex align-items-center" title="Hapus Pengajuan" aria-label="Hapus Pengajuan">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 54px; height: 54px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-file-earmark-person fs-3"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Pengajuan Sewa</h6>
                            <p class="small text-muted mb-0">Pengajuan dari calon penghuni akan muncul di sini untuk diperiksa dan disetujui (ACC).</p>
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
        Menampilkan <strong>{{ $data->firstItem() }}</strong> - <strong>{{ $data->lastItem() }}</strong> dari <strong>{{ $data->total() }}</strong> pengajuan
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
    const teks = input.type === 'password' ? input.value : input.value;
    navigator.clipboard.writeText(teks).then(function () {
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