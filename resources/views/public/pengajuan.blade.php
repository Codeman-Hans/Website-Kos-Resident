@extends('layouts.public')
@section('title', 'Ajukan Sewa Kamar – Kos Residen')
@section('content')

@php
    $selectedKamarObj = null;
    $selectedKamarId = (string) old('kamar_id', $kamarDipilih);
    if (!empty($selectedKamarId) && !$kamars->isEmpty()) {
        $selectedKamarObj = $kamars->firstWhere('id', (int) $selectedKamarId);
    }
@endphp

<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2 small">
            <li class="breadcrumb-item">
                <a href="{{ route('public.kamar') }}" class="text-decoration-none" style="color: var(--primary-bata);">
                    <i class="bi bi-arrow-left me-1"></i> Katalog Kamar
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Form Pengajuan Sewa</li>
        </ol>
    </nav>
    <h3 class="mb-1 fw-bold" style="color: var(--text-dark);">Form Pengajuan Sewa Kamar</h3>
    <p class="text-muted mb-0 small">Lengkapi data diri calon penghuni di bawah ini. Pengelola kos akan memverifikasi dan menghubungi Anda langsung melalui WhatsApp.</p>
</div>

@if(session('kode_pelacakan'))
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #FAF6F0 0%, #F5EDE4 100%); border: 2px solid var(--primary-bata) !important; border-radius: 16px;">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="rounded-circle d-flex align-items-center justify-content-center p-2" style="width: 38px; height: 38px; background: #E8F5E9; color: #2E7D32;">
                    <i class="bi bi-check-lg fs-5"></i>
                </div>
                <h5 class="fw-bold mb-0" style="color: var(--primary-bata);">Pengajuan Sewa Berhasil Terkirim!</h5>
            </div>
            <p class="text-secondary small mb-3">
                Simpan <strong>Kode Pelacakan Rahasia</strong> Anda di bawah ini untuk memeriksa status pengajuan sewa Anda secara mandiri sewaktu-waktu.
            </p>

            <div class="bg-white p-3 rounded-3 border d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-3 mb-3" style="border-color: var(--border-krem) !important;">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Kode Pelacakan Anda:</div>
                    <code class="fs-5 fw-bold text-dark text-break" id="kodePelacakanText">{{ session('kode_pelacakan') }}</code>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm px-3 py-2 text-nowrap d-flex align-items-center gap-2" id="btnSalinKode" onclick="salinKodePelacakan()">
                    <i class="bi bi-clipboard" id="btnSalinIcon"></i>
                    <span id="btnSalinText">Salin Kode</span>
                </button>
            </div>

            <div class="alert alert-warning small mb-3 border-0 d-flex align-items-start gap-2 py-2 px-3" style="background-color: #FFF3CD; color: #856404; border-radius: 10px;">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0"></i>
                <div>
                    <strong>PENTING:</strong> Kode ini hanya ditampilkan <strong>satu kali</strong> pada layar ini dan di-hash demi keamanan. Harap catat atau salin kode ini sebelum menutup halaman.
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('public.pengajuan.lacak') }}" class="btn btn-primary btn-sm px-3 py-2 d-flex align-items-center gap-2">
                    <i class="bi bi-search"></i> Lacak Status Pengajuan Sekarang
                </a>
                <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary btn-sm px-3 py-2">
                    Kembali ke Katalog Kamar
                </a>
            </div>
        </div>
    </div>

    <script>
    function salinKodePelacakan() {
        const text = document.getElementById('kodePelacakanText').innerText;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function() {
                const btnText = document.getElementById('btnSalinText');
                const btnIcon = document.getElementById('btnSalinIcon');
                if (btnText) btnText.innerText = 'Tersalin!';
                if (btnIcon) btnIcon.className = 'bi bi-check-all';
                setTimeout(function() { 
                    if (btnText) btnText.innerText = 'Salin Kode';
                    if (btnIcon) btnIcon.className = 'bi bi-clipboard';
                }, 3000);
            }).catch(function() {
                alert('Silakan salin kode secara manual: ' + text);
            });
        } else {
            alert('Silakan salin kode secara manual: ' + text);
        }
    }
    </script>
@endif

@if($errors->has('kamar_id') && count($errors) === 1)
    <div class="alert alert-warning mb-4 shadow-sm d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill text-warning fs-5"></i>
        <div>{{ $errors->first('kamar_id') }}</div>
    </div>
@elseif($errors->any())
    <div class="alert alert-danger mb-4 shadow-sm d-flex align-items-center gap-2">
        <i class="bi bi-x-circle-fill text-danger fs-5"></i>
        <div><strong>Pengajuan belum dapat dikirim.</strong> Periksa kembali kolom formulir yang bertanda merah di bawah.</div>
    </div>
@endif

@if($kamars->isEmpty())
    <div class="alert alert-warning shadow-sm py-4 text-center" style="border-radius: 16px;">
        <i class="bi bi-door-closed fs-1 text-warning d-block mb-2"></i>
        <h5 class="alert-heading fw-bold mb-2">Saat ini belum ada kamar kos yang siap huni</h5>
        <p class="mb-3 small">Semua kamar kos sedang terisi atau dalam masa pemeliharaan. Silakan cek kembali di lain waktu atau hubungi pengelola kos.</p>
        <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Daftar Kamar</a>
    </div>
@else
<div class="row g-4">
    {{-- Kolom Kiri: Formulir Pengajuan --}}
    <div class="col-lg-7 col-xl-8">
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-header bg-white py-3 border-bottom" style="border-color: var(--border-krem) !important;">
                <h5 class="card-title mb-0 fw-bold" style="color: var(--text-dark);">
                    <i class="bi bi-person-lines-fill me-2" style="color: var(--primary-bata);"></i> Identitas Calon Penghuni &amp; Rencana Sewa
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('public.pengajuan.kirim') }}" method="POST" novalidate id="formPengajuanSewa">
                    @csrf

                    {{-- 1. Pilihan Kamar --}}
                    <div class="mb-4">
                        <label for="kamar_id" class="form-label">Pilih Kamar yang Diminati <span class="text-danger">*</span></label>
                        <select name="kamar_id" id="kamar_id" class="form-select py-2 @error('kamar_id') is-invalid @enderror" required>
                            <option value="">-- Pilih salah satu kamar siap huni --</option>
                            @foreach($kamars as $k)
                                <option value="{{ $k->id }}"
                                        data-nomor="{{ $k->nomor_kamar }}"
                                        data-tipe="{{ $k->tipe_kamar }}"
                                        data-harga="Rp {{ number_format($k->harga_per_bulan, 0, ',', '.') }} / bulan"
                                        data-fasilitas="{{ $k->fasilitas ?: 'Fasilitas standar kos' }}"
                                        {{ (string) old('kamar_id', $kamarDipilih) === (string) $k->id ? 'selected' : '' }}>
                                    Kamar {{ $k->nomor_kamar }} &bull; Tipe {{ $k->tipe_kamar }} &bull; Rp {{ number_format($k->harga_per_bulan, 0, ',', '.') }}/bln
                                </option>
                            @endforeach
                        </select>
                        @error('kamar_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text small">Hanya kamar dengan status <strong>Tersedia</strong> yang ditampilkan pada pilihan di atas.</div>
                    </div>

                    {{-- 2. Data Calon Penghuni --}}
                    <div class="mb-3">
                        <label for="nama_calon" class="form-label">Nama Lengkap Calon Penghuni <span class="text-danger">*</span></label>
                        <input type="text" name="nama_calon" id="nama_calon"
                               class="form-control @error('nama_calon') is-invalid @enderror"
                               value="{{ old('nama_calon') }}"
                               placeholder="Nama sesuai KTP / Identitas Resmi" required>
                        @error('nama_calon')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label for="no_hp" class="form-label">Nomor WhatsApp / HP Aktif <span class="text-danger">*</span></label>
                            <input type="tel" name="no_hp" id="no_hp"
                                   class="form-control @error('no_hp') is-invalid @enderror"
                                   value="{{ old('no_hp') }}"
                                   placeholder="Contoh: 081234567890" required>
                            @error('no_hp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text small">Admin akan menghubungi Anda via WhatsApp ke nomor ini.</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Alamat Email <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="email" name="email" id="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}"
                                   placeholder="Contoh: nama@gmail.com">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text small">Digunakan untuk akun portal penghuni jika pengajuan disetujui.</div>
                        </div>
                    </div>

                    {{-- 3. Rencana Masuk & Keterangan --}}
                    <div class="mb-3">
                        <label for="rencana_masuk" class="form-label">Rencana Tanggal Mulai Menempati <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="date" name="rencana_masuk" id="rencana_masuk"
                               class="form-control @error('rencana_masuk') is-invalid @enderror"
                               value="{{ old('rencana_masuk') }}"
                               min="{{ now()->toDateString() }}">
                        @error('rencana_masuk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text small">Minimal tanggal hari ini ({{ now()->translatedFormat('d F Y') }}).</div>
                    </div>

                    <div class="mb-4">
                        <label for="keterangan" class="form-label">Catatan Tambahan / Permintaan Khusus <span class="text-muted fw-normal">(Opsional)</span></label>
                        <textarea name="keterangan" id="keterangan" rows="3"
                                  class="form-control @error('keterangan') is-invalid @enderror"
                                  placeholder="Contoh: Bawa kendaraan bermotor roda dua, rencana sewa 6 bulan...">{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="d-flex flex-wrap gap-2 pt-3 border-top" style="border-color: var(--border-subtle) !important;">
                        <button type="submit" class="btn btn-primary px-4 py-2.5 d-flex align-items-center gap-2">
                            <i class="bi bi-send-fill"></i> Kirim Pengajuan Sewa
                        </button>
                        <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary px-4 py-2.5">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Pratinjau Kamar & Alur Pendaftaran --}}
    <div class="col-lg-5 col-xl-4">
        <div class="card shadow-sm border-0 mb-4 sticky-top" style="top: 90px; border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center" style="border-color: var(--border-krem) !important;">
                <h6 class="card-title mb-0 fw-bold">
                    <i class="bi bi-door-open me-1" style="color: var(--primary-bata);"></i> Kamar Terpilih
                </h6>
                <span class="badge bg-success" id="badge_status_preview">Tersedia</span>
            </div>

            {{-- Box jika kamar sudah dipilih --}}
            @php
                $selectedFoto = $selectedKamarObj ? \App\Helpers\KamarFotoHelper::getFotoUtama($selectedKamarObj) : null;
            @endphp
            <div id="preview_kamar_box" class="{{ $selectedKamarObj ? '' : 'd-none' }}">
                <div class="p-0 overflow-hidden" style="border-bottom: 1px solid var(--border-krem);">
                    @if($selectedFoto && ($selectedFoto['has_foto'] ?? false))
                        <img id="preview_foto_img" 
                             src="{{ $selectedFoto['url'] }}" 
                             alt="Foto Kamar" 
                             class="w-100 d-block" 
                             style="aspect-ratio: 16/10; object-fit: cover;">
                    @else
                        @include('partials.kamar-placeholder', ['aspect' => '16/10', 'size' => 'md'])
                    @endif
                </div>
                <div class="card-body p-3">
                    <h5 class="fw-bold mb-1" id="preview_nomor">
                        Kamar {{ $selectedKamarObj->nomor_kamar ?? '' }}
                    </h5>
                    <div class="text-muted small mb-2" id="preview_tipe">
                        Tipe {{ $selectedKamarObj->tipe_kamar ?? '' }}
                    </div>
                    <div class="fs-5 fw-bold mb-3" style="color: var(--primary-bata);" id="preview_harga">
                        Rp {{ number_format($selectedKamarObj->harga_per_bulan ?? 0, 0, ',', '.') }} / bulan
                    </div>
                    <div class="border-top pt-2" style="border-color: var(--border-subtle) !important;">
                        <div class="small fw-semibold text-secondary mb-1">Fasilitas Tercatat:</div>
                        <p class="small text-muted mb-0" id="preview_fasilitas">
                            {{ $selectedKamarObj->fasilitas ?? 'Fasilitas standar kos' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Box jika belum memilih kamar --}}
            <div id="empty_kamar_box" class="card-body text-center py-4 {{ $selectedKamarObj ? 'd-none' : '' }}">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 52px; height: 52px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                    <i class="bi bi-door-open fs-4"></i>
                </div>
                <h6 class="fw-semibold text-dark mb-1">Belum Ada Kamar Terpilih</h6>
                <p class="text-muted small mb-0">
                    Pilih salah satu kamar pada formulir untuk melihat rincian biaya dan foto kamar.
                </p>
            </div>

            {{-- Info Alur Pengajuan --}}
            <div class="card-footer bg-light border-top p-3 small" style="border-color: var(--border-krem) !important; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                <div class="fw-bold text-dark mb-2"><i class="bi bi-diagram-3 me-1"></i> Alur Proses Pengajuan:</div>
                <ol class="text-muted ps-3 mb-0" style="line-height: 1.6;">
                    <li><strong>Kirim Formulir:</strong> Data tersimpan aman di sistem.</li>
                    <li><strong>Verifikasi Admin:</strong> Admin menghubungi via WhatsApp.</li>
                    <li><strong>Survei &amp; Aktivasi:</strong> Akad sewa dan serah terima kunci.</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectKamar = document.getElementById('kamar_id');
    const previewBox = document.getElementById('preview_kamar_box');
    const emptyBox = document.getElementById('empty_kamar_box');
    const previewNomor = document.getElementById('preview_nomor');
    const previewTipe = document.getElementById('preview_tipe');
    const previewHarga = document.getElementById('preview_harga');
    const previewFasilitas = document.getElementById('preview_fasilitas');

    if (selectKamar) {
        selectKamar.addEventListener('change', function () {
            const selectedOption = selectKamar.options[selectKamar.selectedIndex];
            if (selectedOption && selectedOption.value) {
                const nomor = selectedOption.getAttribute('data-nomor') || '';
                const tipe = selectedOption.getAttribute('data-tipe') || '';
                const harga = selectedOption.getAttribute('data-harga') || '';
                const fasilitas = selectedOption.getAttribute('data-fasilitas') || 'Fasilitas standar kos';

                if (previewNomor) previewNomor.textContent = 'Kamar ' + nomor;
                if (previewTipe) previewTipe.textContent = 'Tipe ' + tipe;
                if (previewHarga) previewHarga.textContent = harga;
                if (previewFasilitas) previewFasilitas.textContent = fasilitas;

                if (previewBox) previewBox.classList.remove('d-none');
                if (emptyBox) emptyBox.classList.add('d-none');
            } else {
                if (previewBox) previewBox.classList.add('d-none');
                if (emptyBox) emptyBox.classList.remove('d-none');
            }
        });
    }
});
</script>
@endsection
