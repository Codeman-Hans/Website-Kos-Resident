@extends('layouts.main')
@section('title', 'Lapor Komplain Fasilitas')
@section('content')
@php
    $fotoKamar = \App\Helpers\KamarFotoHelper::resolveFoto($sewa->kamar);
    $adminWa = config('payment.admin_whatsapp');
    $waUrl = null;
    if ($adminWa) {
        $cleanPhone = preg_replace('/[^0-9]/', '', $adminWa);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }
        $pesanDarurat = rawurlencode("Halo Admin, saya penghuni Kamar {$sewa->kamar->nomor_kamar} ingin mengabarkan kendala mendesak.");
        $waUrl = "https://wa.me/{$cleanPhone}?text={$pesanDarurat}";
    }
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- Breadcrumb / Back button -->
        <div class="mb-3">
            <a href="{{ route('dashboard') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard Penghuni
            </a>
        </div>

        <!-- Header -->
        <div class="mb-4">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge" style="background-color: #FEE2E2; color: #DC2626; font-weight: 600; font-size: 0.75rem;">
                    <i class="bi bi-tools me-1"></i>Layanan Perbaikan
                </span>
            </div>
            <h3 class="mb-1 fw-bold text-dark">Lapor Kerusakan / Komplain Fasilitas</h3>
            <p class="text-muted small mb-0">Kamar {{ $sewa->kamar->nomor_kamar }} &bull; Jelaskan kerusakan fasilitas yang Anda temukan agar segera diperbaiki oleh pengelola kos.</p>
        </div>

        <!-- Emergency Alert Banner if urgent -->
        @if($waUrl)
            <div class="alert alert-warning border-0 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 p-3 shadow-none" style="background-color: #FEF3C7; color: #92400E; border-radius: 12px;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>
                        <strong class="d-block">Kendala Darurat / Mendesak?</strong>
                        <span class="small">Untuk kebocoran air deras, mati listrik mendadak, atau kerusakan darurat, Anda dapat langsung menghubungi Admin.</span>
                    </div>
                </div>
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm text-white px-3" style="background-color: #059669; border-radius: 8px;">
                    <i class="bi bi-whatsapp me-1"></i>WhatsApp Cepat
                </a>
            </div>
        @endif

        <!-- Card Form -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid var(--border-color);">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                        <i class="bi bi-clipboard-pulse"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Formulir Laporan Kendala</h5>
                        <small class="text-muted">Kamar {{ $sewa->kamar->nomor_kamar }} ({{ $sewa->kamar->tipe_kamar }})</small>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('portal.komplain.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Deskripsi Masalah -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Deskripsi Masalah <span class="text-danger">*</span></label>
                        <textarea name="deskripsi_masalah" id="deskripsiMasalah" rows="4" class="form-control @error('deskripsi_masalah') is-invalid @enderror" placeholder="Contoh: AC tidak dingin, keran air kamar mandi bocor, stop kontak meja belajar mati, dsb." required maxlength="1000">{{ old('deskripsi_masalah') }}</textarea>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <div class="form-text small text-muted">Jelaskan lokasi detail dan gejala kerusakan yang Anda temui.</div>
                            <div class="small text-muted" id="charCounter">0/1000</div>
                        </div>
                        @error('deskripsi_masalah')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Foto Bukti Kerusakan -->
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">Foto Bukti Kerusakan <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="file" name="foto_bukti" id="inputFotoBukti" class="form-control @error('foto_bukti') is-invalid @enderror" accept=".jpg,.jpeg,.png">
                        <div class="form-text small text-muted">Format yang didukung: JPG, JPEG, PNG. Ukuran maksimal: 2 MB. Foto yang jelas akan mempercepat penanganan teknisi.</div>
                        @error('foto_bukti')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        <!-- Preview Image Container -->
                        <div id="previewContainerKomplain" class="mt-3 p-3 rounded-3 d-none border" style="background-color: var(--cream); max-width: 300px;">
                            <div class="small fw-bold text-muted mb-2">Pratinjau Foto Kerusakan:</div>
                            <img id="imagePreviewKomplain" src="#" alt="Pratinjau Bukti" class="img-fluid rounded shadow-sm" style="max-height: 200px; width: auto;">
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="submit" class="btn text-white px-4 py-2 shadow-sm" style="background-color: var(--brand); border-radius: 8px; font-weight: 600;">
                            <i class="bi bi-send-fill me-1"></i>Kirim Komplain
                        </button>
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary px-4 py-2" style="border-radius: 8px;">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Character counter
    const textarea = document.getElementById('deskripsiMasalah');
    const counter = document.getElementById('charCounter');
    if (textarea && counter) {
        const updateCount = () => {
            counter.textContent = `${textarea.value.length}/1000`;
        };
        textarea.addEventListener('input', updateCount);
        updateCount();
    }

    // Photo preview
    const fileInput = document.getElementById('inputFotoBukti');
    const previewContainer = document.getElementById('previewContainerKomplain');
    const imagePreview = document.getElementById('imagePreviewKomplain');

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file || !file.type.startsWith('image/')) {
                previewContainer.classList.add('d-none');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                previewContainer.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endsection
