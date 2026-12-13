@extends('layouts.public')
@section('title', 'Lacak Status Pengajuan Sewa – Kos Residen')
@section('content')

{{-- Breadcrumb Navigasi --}}
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2 small">
            <li class="breadcrumb-item">
                <a href="{{ route('public.kamar') }}" class="text-decoration-none" style="color: var(--primary-bata);">
                    <i class="bi bi-arrow-left me-1"></i> Katalog Kamar
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                Lacak Status Pengajuan
            </li>
        </ol>
    </nav>
    <h3 class="mb-1 fw-bold" style="color: var(--text-dark);">Lacak Status Pengajuan Sewa</h3>
    <p class="text-muted mb-0 small">Pantau perkembangan status pengajuan sewa kos Anda secara mandiri menggunakan kode pelacakan rahasia.</p>
</div>

{{-- Pesan Kesalahan Pencarian --}}
@if(!empty($errorLacak))
    <div class="alert alert-danger shadow-sm mb-4 d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
        <div><strong>Pencarian Tidak Berhasil:</strong> {{ $errorLacak }}</div>
    </div>
@endif

<div class="row g-4">
    {{-- Kolom Kiri: Formulir Pencarian Kode --}}
    <div class="col-lg-5 col-xl-4">
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-header bg-white py-3 border-bottom" style="border-color: var(--border-krem) !important;">
                <h6 class="card-title mb-0 fw-bold" style="color: var(--text-dark);">
                    <i class="bi bi-key me-1" style="color: var(--primary-bata);"></i> Masukkan Kode Pelacakan
                </h6>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('public.pengajuan.proses-lacak') }}" method="POST" novalidate id="formLacakPengajuan">
                    @csrf

                    <div class="mb-3">
                        <label for="kode_pelacakan" class="form-label">Kode Pelacakan Rahasia <span class="text-danger">*</span></label>
                        {{-- Keamanan Wajib: Input tidak menggunakan old('kode_pelacakan'), selalu kosong setelah error --}}
                        <input type="text"
                               name="kode_pelacakan"
                               id="kode_pelacakan"
                               class="form-control form-control-lg font-monospace text-uppercase @if(!empty($errorLacak)) is-invalid @enderror"
                               placeholder="Contoh: PENG-8F3A..."
                               value=""
                               maxlength="37"
                               autocomplete="off"
                               spellcheck="false"
                               required>
                        <div class="form-text small mt-2">
                            Format: <code>PENG-</code> diikuti 32 karakter kode unik yang Anda terima saat mengirim formulir.
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-search"></i> Periksa Status Pengajuan
                        </button>
                        <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary py-2 small">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog Kamar
                        </a>
                    </div>
                </form>
            </div>
            <div class="card-footer bg-light border-top p-3 small text-secondary" style="border-color: var(--border-krem) !important; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                <div class="fw-bold mb-1 text-dark"><i class="bi bi-question-circle me-1"></i> Butuh Bantuan?</div>
                <p class="mb-0 text-muted" style="line-height: 1.5;">
                    Jika kehilangan kode pelacakan, Anda dapat menghubungi admin kos via WhatsApp untuk verifikasi nama dan nomor kontak.
                </p>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Hasil Pelacakan atau Panduan Awal --}}
    <div class="col-lg-7 col-xl-8">
        @if($pengajuan)
            {{-- Kartu Hasil Pelacakan Pengajuan --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2" style="border-color: var(--border-krem) !important;">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Hasil Pelacakan</span>
                        <h5 class="card-title mb-0 fw-bold" style="color: var(--text-dark);">
                            Pengajuan Sewa Kamar {{ $pengajuan->kamar->nomor_kamar ?? '-' }}
                        </h5>
                    </div>
                    <div>
                        @if($pengajuan->status_pengajuan === 'tersedia' || $pengajuan->status_pengajuan === 'menunggu')
                            <span class="badge bg-warning text-dark px-3 py-2 fs-6">
                                <i class="bi bi-hourglass-split me-1"></i> Menunggu Peninjauan
                            </span>
                        @elseif($pengajuan->status_pengajuan === 'disetujui')
                            <span class="badge bg-success px-3 py-2 fs-6">
                                <i class="bi bi-check-circle-fill me-1"></i> Disetujui
                            </span>
                        @else
                            <span class="badge bg-danger px-3 py-2 fs-6">
                                <i class="bi bi-x-circle me-1"></i> Tidak Diterima
                            </span>
                        @endif
                    </div>
                </div>
                <div class="card-body p-4">
                    {{-- Alert Status Deskriptif --}}
                    @if($pengajuan->status_pengajuan === 'menunggu')
                        <div class="alert alert-warning border-0 small mb-4 py-3 px-3 d-flex align-items-start gap-2" style="background-color: #FFF8E1; color: #8D6E63; border-radius: 12px;">
                            <i class="bi bi-clock-history fs-5 text-warning flex-shrink-0"></i>
                            <div>
                                <strong>Pengajuan Dalam Antrean:</strong> Formulir sewa Anda telah diterima sistem dan sedang dalam antrean verifikasi admin. Pengelola akan segera menghubungi nomor WhatsApp Anda.
                            </div>
                        </div>
                    @elseif($pengajuan->status_pengajuan === 'disetujui')
                        <div class="alert alert-success border-0 small mb-4 py-3 px-3 d-flex align-items-start gap-2" style="background-color: #EBF7EE; color: #1E6B30; border-radius: 12px;">
                            <i class="bi bi-check-circle-fill fs-5 text-success flex-shrink-0"></i>
                            <div>
                                <strong>Pengajuan Disetujui!</strong> Selamat, pengajuan sewa Anda telah disetujui. Kamar telah dipersiapkan dan akun portal penghuni Anda telah dibuatkan. Pengelola akan berkoordinasi untuk penyerahan kunci kamar.
                            </div>
                        </div>
                    @else
                        <div class="alert alert-secondary border-0 small mb-4 py-3 px-3 d-flex align-items-start gap-2" style="background-color: #ECEFF1; color: #455A64; border-radius: 12px;">
                            <i class="bi bi-info-circle-fill fs-5 text-secondary flex-shrink-0"></i>
                            <div>
                                <strong>Pengajuan Tidak Dapat Diterima:</strong> Mohon maaf, saat ini pengajuan sewa Anda belum dapat disetujui. Anda dipersilakan melihat ketersediaan kamar lainnya di katalog publik kami.
                            </div>
                        </div>
                    @endif

                    {{-- Spesifikasi Data Pelacakan --}}
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered mb-0 align-middle">
                            <tbody>
                                <tr>
                                    <th style="width: 220px; background-color: #FAF8F5;" class="text-secondary small fw-semibold">Kode Referensi</th>
                                    <td>
                                        <code class="fw-bold text-dark">{{ $maskedRef ?? 'PENG-••••••••••••••••••••••••' }}</code>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Status Pengajuan</th>
                                    <td>
                                        @if($pengajuan->status_pengajuan === 'menunggu')
                                            <span class="badge bg-warning text-dark">Menunggu Peninjauan Admin</span>
                                        @elseif($pengajuan->status_pengajuan === 'disetujui')
                                            <span class="badge bg-success">Disetujui</span>
                                        @else
                                            <span class="badge bg-danger">Ditolak</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Kamar yang Diajukan</th>
                                    <td>
                                        <strong>Kamar {{ $pengajuan->kamar->nomor_kamar ?? '-' }}</strong> &bull; Tipe {{ $pengajuan->kamar->tipe_kamar ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Tarif Sewa</th>
                                    <td>
                                        <span class="fw-bold fs-6" style="color: var(--primary-bata);">
                                            Rp {{ number_format($pengajuan->kamar->harga_per_bulan ?? 0, 0, ',', '.') }}
                                        </span>
                                        <span class="text-muted small">/ bulan</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Nama Calon Penghuni</th>
                                    <td>
                                        <span class="text-dark">{{ $pengajuan->masked_nama }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Kontak WhatsApp</th>
                                    <td>
                                        <span class="text-muted font-monospace">{{ $pengajuan->masked_no_hp }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Waktu Pengajuan</th>
                                    <td>
                                        {{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->translatedFormat('d F Y') }}
                                    </td>
                                </tr>
                                @if($pengajuan->rencana_masuk)
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Rencana Tanggal Masuk</th>
                                    <td>
                                        {{ \Carbon\Carbon::parse($pengajuan->rencana_masuk)->translatedFormat('d F Y') }}
                                    </td>
                                </tr>
                                @endif
                                @if($pengajuan->diproses_at)
                                <tr>
                                    <th style="background-color: #FAF8F5;" class="text-secondary small fw-semibold">Waktu Pemrosesan</th>
                                    <td>
                                        {{ \Carbon\Carbon::parse($pengajuan->diproses_at)->translatedFormat('d F Y, H:i') }} WIB
                                    </td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    {{-- Tombol Aksi Tambahan --}}
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top" style="border-color: var(--border-subtle) !important;">
                        <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary btn-sm px-3 py-2">
                            <i class="bi bi-grid me-1"></i> Katalog Kamar Lainnya
                        </a>
                        <a href="{{ route('public.pengajuan.form') }}" class="btn btn-outline-primary btn-sm px-3 py-2">
                            <i class="bi bi-pencil-square me-1"></i> Form Pengajuan Baru
                        </a>
                    </div>
                </div>
            </div>
        @else
            {{-- Panduan Awal Ketika Belum Melakukan Pencarian --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
                <div class="card-body p-4 text-center py-5">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-3" style="width: 64px; height: 64px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                        <i class="bi bi-search fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--text-dark);">Pantau Progres Pengajuan Sewa Secara Mandiri</h5>
                    <p class="text-muted mx-auto mb-4 small" style="max-width: 480px;">
                        Gunakan kode pelacakan rahasia yang Anda dapatkan saat mengirimkan formulir sewa untuk memeriksa status peninjauan pengelola secara real-time.
                    </p>

                    <div class="row g-3 text-start mx-auto" style="max-width: 560px;">
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-3 border bg-light h-100" style="border-color: var(--border-krem) !important;">
                                <div class="fw-bold text-dark small mb-1"><i class="bi bi-1-circle text-primary me-1"></i> Kode Rahasia</div>
                                <div class="text-muted" style="font-size: 0.78rem;">Diberikan 1 kali saat formulir pengajuan sewa berhasil dikirimkan.</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-3 border bg-light h-100" style="border-color: var(--border-krem) !important;">
                                <div class="fw-bold text-dark small mb-1"><i class="bi bi-2-circle text-primary me-1"></i> Cek Kapan Saja</div>
                                <div class="text-muted" style="font-size: 0.78rem;">Masukkan kode di sebelah kiri untuk melihat status verifikasi.</div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-3 border bg-light h-100" style="border-color: var(--border-krem) !important;">
                                <div class="fw-bold text-dark small mb-1"><i class="bi bi-3-circle text-primary me-1"></i> Tanpa Login</div>
                                <div class="text-muted" style="font-size: 0.78rem;">Privasi terlindungi, data nama dan nomor kontak disamarkan.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@endsection
