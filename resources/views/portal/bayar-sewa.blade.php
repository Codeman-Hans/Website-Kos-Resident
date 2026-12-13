@extends('layouts.main')
@section('title', 'Unggah Bukti Bayar Sewa')
@section('content')
@php
    $fotoKamar = \App\Helpers\KamarFotoHelper::resolveFoto($sewa->kamar);
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">
        <!-- Breadcrumb / Back button -->
        <div class="mb-3">
            <a href="{{ route('dashboard') }}" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard Penghuni
            </a>
        </div>

        <!-- Room Information Card -->
        <div class="card shadow-sm border-0 mb-4 overflow-hidden" style="border-radius: 14px; border-left: 5px solid var(--brand) !important;">
            <div class="card-body p-4">
                <div class="row g-3 align-items-center">
                    <div class="col-sm-3 col-md-2">
                        <div class="position-relative rounded-3 overflow-hidden shadow-sm" style="aspect-ratio: 4/3; background-color: #FBF9F5;">
                            @if($fotoKamar['has_foto'] ?? false)
                                <img src="{{ $fotoKamar['url'] }}" alt="Kamar {{ $sewa->kamar->nomor_kamar }}" class="w-100 h-100 object-fit-cover">
                            @else
                                @include('partials.kamar-placeholder', ['compact' => true])
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-9 col-md-10">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600;">
                                Kontrak Sewa Aktif
                            </span>
                            <span class="badge bg-secondary">{{ $sewa->kamar->tipe_kamar }}</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Kamar {{ $sewa->kamar->nomor_kamar }} &mdash; {{ $sewa->kamar->tipe_kamar }}</h5>
                        <div class="small text-muted">
                            Tarif Sewa Tetap: <strong class="text-dark">Rp {{ number_format($sewa->harga_sewa, 0, ',', '.') }}</strong> / {{ ucfirst($sewa->pola_bayar) }} &bull;
                            Pola Tagihan: <span class="badge bg-light text-dark border">{{ ucfirst($sewa->pola_bayar) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Form Card -->
        <div class="card shadow-sm border-0" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2" style="border-bottom: 1px solid var(--border-color);">
                <div>
                    <h4 class="mb-0 fw-bold text-dark">Unggah Bukti Pembayaran Sewa</h4>
                    <p class="text-muted small mb-0">Isi tanggal, konfirmasi periode siklus sewa, dan lampirkan bukti transfer bank</p>
                </div>
                <div>
                    @if(config('payment.bank_name') && config('payment.account_number') && config('payment.account_holder'))
                        <a class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" href="#transferInfo" role="button" aria-expanded="false" aria-controls="transferInfo" style="border-radius: 8px;">
                            <i class="bi bi-bank me-1"></i>Petunjuk Transfer
                        </a>
                    @else
                        <span class="text-muted small">Informasi pembayaran belum tersedia.</span>
                    @endif
                </div>
            </div>

            <!-- Transfer Instruction Collapse Panel -->
            <div class="collapse" id="transferInfo">
                <div class="p-3 m-4 mb-0 rounded-3" style="background-color: var(--cream); border: 1px dashed var(--border-color);">
                    @if(config('payment.bank_name') && config('payment.account_number') && config('payment.account_holder'))
                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-credit-card-2-front me-2 text-primary"></i>Rekening Resmi Pembayaran Kos</h6>
                        <div class="row g-2 mb-2">
                            <div class="col-sm-4">
                                <p class="mb-0"><strong>Bank:</strong> {{ config('payment.bank_name') }}</p>
                            </div>
                            <div class="col-sm-4">
                                <p class="mb-0"><strong>Rekening:</strong> {{ config('payment.account_number') }}</p>
                            </div>
                            <div class="col-sm-4">
                                <p class="mb-0"><strong>Atas Nama:</strong> {{ config('payment.account_holder') }}</p>
                            </div>
                        </div>
                        <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i>Silakan transfer sesuai nominal dan periode di atas, kemudian unggah bukti.</p>
                    @else
                        <p class="text-muted mb-0"><i class="bi bi-info-circle me-1"></i>Informasi pembayaran belum tersedia. Silakan hubungi admin.</p>
                    @endif
                </div>
            </div>

            <div class="card-body p-4">
                <!-- Informative Banner about Cycle & Strict Rules -->
                <div class="alert alert-info border-0 shadow-none d-flex align-items-start gap-2 mb-4" style="background-color: #EFF6FF; color: #1E40AF; border-radius: 10px;">
                    <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
                    <div>
                        Pembayaran harus sesuai siklus tagihan ({{ ucfirst($sewa->pola_bayar) }}) dengan nominal tepat sebesar <strong>Rp {{ number_format($sewa->harga_sewa, 0, ',', '.') }}</strong>.
                        @if(!empty($suggestedCycle))
                            <br>Siklus disarankan: <strong>{{ \Carbon\Carbon::parse($suggestedCycle['periode_mulai'])->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($suggestedCycle['periode_selesai'])->format('d M Y') }}</strong>.
                        @endif
                    </div>
                </div>

                <form action="{{ route('portal.pembayaran.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Tanggal Transfer -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Tanggal Transfer <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-calendar-event"></i></span>
                            <input type="date" name="tanggal_bayar" class="form-control border-start-0 @error('tanggal_bayar') is-invalid @enderror" value="{{ old('tanggal_bayar', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="form-text small text-muted">Pilih tanggal aktual transfer bank dilakukan (tidak boleh tanggal masa depan).</div>
                        @error('tanggal_bayar') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Periode Mulai & Selesai -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">Periode Mulai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-calendar-play"></i></span>
                                <input type="date" name="periode_mulai" class="form-control border-start-0 @error('periode_mulai') is-invalid @enderror" value="{{ old('periode_mulai', $suggestedCycle['periode_mulai'] ?? '') }}" required>
                            </div>
                            @error('periode_mulai') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">Periode Selesai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-calendar-check"></i></span>
                                <input type="date" name="periode_selesai" class="form-control border-start-0 @error('periode_selesai') is-invalid @enderror" value="{{ old('periode_selesai', $suggestedCycle['periode_selesai'] ?? '') }}" required>
                            </div>
                            @error('periode_selesai') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <!-- Nominal Transfer -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Nominal Transfer (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0 fw-bold">Rp</span>
                            <input type="number" name="nominal" class="form-control border-start-0 @error('nominal') is-invalid @enderror" value="{{ old('nominal', $sewa->harga_sewa) }}" min="1" required readonly style="background-color: #FAFAFA;">
                        </div>
                        <div class="form-text small text-muted">Nominal terkunci sesuai harga sewa satu siklus kontrak. Pengajuan harus nominal penuh.</div>
                        @error('nominal') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Bukti Transfer File Input -->
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark">File Bukti Transfer <span class="text-muted fw-normal">(JPG, PNG, atau PDF, maks. 2 MB)</span> <span class="text-danger">*</span></label>
                        <input type="file" name="bukti_transfer" id="inputBuktiTransfer" class="form-control @error('bukti_transfer') is-invalid @enderror" accept=".jpg,.jpeg,.png,.pdf" required>
                        <div class="form-text small text-muted">Unggah struk ATM, screenshot m-banking, atau slip bukti setoran bank yang jelas.</div>
                        @error('bukti_transfer') <div class="invalid-feedback">{{ $message }}</div> @enderror

                        <!-- Client-side image preview container -->
                        <div id="previewContainer" class="mt-3 p-3 rounded-3 d-none border" style="background-color: var(--cream); max-width: 320px;">
                            <div class="small fw-bold text-muted mb-2">Pratinjau Berkas:</div>
                            <img id="imagePreview" src="#" alt="Pratinjau Bukti" class="img-fluid rounded shadow-sm d-none mb-2" style="max-height: 200px; width: auto;">
                            <div id="pdfNotice" class="d-none alert alert-secondary py-2 px-3 small mb-0">
                                <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>Dokumen PDF dipilih.
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="submit" class="btn text-white px-4 py-2 shadow-sm" style="background-color: var(--brand); border-radius: 8px; font-weight: 600;">
                            <i class="bi bi-send-fill me-1"></i>Kirim Bukti Pembayaran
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
    const fileInput = document.getElementById('inputBuktiTransfer');
    const previewContainer = document.getElementById('previewContainer');
    const imagePreview = document.getElementById('imagePreview');
    const pdfNotice = document.getElementById('pdfNotice');

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) {
                previewContainer.classList.add('d-none');
                return;
            }

            previewContainer.classList.remove('d-none');
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.classList.remove('d-none');
                    pdfNotice.classList.add('d-none');
                };
                reader.readAsDataURL(file);
            } else if (file.type === 'application/pdf') {
                imagePreview.classList.add('d-none');
                pdfNotice.classList.remove('d-none');
            } else {
                imagePreview.classList.add('d-none');
                pdfNotice.classList.add('d-none');
            }
        });
    }
});
</script>
@endsection
