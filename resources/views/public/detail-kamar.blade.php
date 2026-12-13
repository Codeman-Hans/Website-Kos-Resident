@extends('layouts.public')
@section('title', 'Kamar ' . $kamar->nomor_kamar . ' (' . $kamar->tipe_kamar . ')')
@section('content')

@php
    $galeri = \App\Helpers\KamarFotoHelper::getGaleriFoto($kamar);
    $fotoUtama = $galeri[0];
@endphp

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
                Detail Kamar {{ $kamar->nomor_kamar }}
            </li>
        </ol>
    </nav>
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
        <div>
            <h2 class="mb-1 fw-bold" style="color: var(--text-dark);">
                Detail Kamar {{ $kamar->nomor_kamar }} <span class="badge bg-white text-dark border ms-2 fs-6 fw-normal" style="border-color: var(--border-krem) !important;">Tipe {{ $kamar->tipe_kamar }}</span>
            </h2>
            <p class="text-muted mb-0 small">Spesifikasi lengkap, fasilitas hunian, dokumentasi visual, dan pengajuan sewa.</p>
        </div>
        <div>
            @if($kamar->status_kamar === 'tersedia')
                <span class="badge bg-success shadow-xs px-3 py-2 fs-6">
                    <i class="bi bi-check-circle-fill me-1"></i> Siap Huni
                </span>
            @elseif($kamar->status_kamar === 'terisi')
                <span class="badge bg-secondary shadow-xs px-3 py-2 fs-6">
                    <i class="bi bi-person-fill-check me-1"></i> Kamar Sedang Terisi
                </span>
            @else
                <span class="badge bg-warning text-dark shadow-xs px-3 py-2 fs-6">
                    <i class="bi bi-tools me-1"></i> Sedang Dalam Perbaikan (Dalam Perbaikan)
                </span>
            @endif
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Kolom Kiri: Galeri Foto, Spesifikasi & Fasilitas --}}
    <div class="col-lg-8">
        {{-- Galeri Foto Unit Kamar --}}
        <div class="card shadow-sm border-0 mb-4 overflow-hidden" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            @if($fotoUtama['has_foto'] ?? false)
                {{-- Foto Utama Asli Unit --}}
                <div class="position-relative overflow-hidden w-100" style="aspect-ratio: 16/10; background-color: #EFECE6;">
                    <img id="mainGalleryImage" 
                         src="{{ $fotoUtama['url'] }}" 
                         alt="{{ $fotoUtama['caption'] }}" 
                         class="w-100 h-100 d-block" 
                         style="object-fit: cover; object-position: center; transition: opacity 0.25s ease;">
                    
                    <div class="position-absolute top-0 start-0 w-100 h-100" 
                         style="background: linear-gradient(180deg, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0) 40%, rgba(0,0,0,0.5) 100%); pointer-events: none;"></div>

                    <div class="position-absolute top-0 start-0 m-3">
                        <span id="mainGalleryBadge" class="badge bg-dark bg-opacity-75 text-white backdrop-blur border border-white border-opacity-25 px-3 py-2">
                            <i class="bi bi-camera me-1"></i> {{ $fotoUtama['badge'] }}
                        </span>
                    </div>

                    <div class="position-absolute bottom-0 start-0 end-0 p-3 text-white">
                        <div id="mainGalleryCaption" class="fw-semibold fs-6 text-shadow">
                            {{ $fotoUtama['caption'] }}
                        </div>
                    </div>
                </div>

                @if(count($galeri) > 1)
                <div class="card-body p-3 bg-white border-top" style="border-color: var(--border-krem) !important;">
                    <div class="row g-2">
                        @foreach($galeri as $idx => $item)
                            @if($item['has_foto'] ?? false)
                            <div class="col-3">
                                <button type="button" 
                                        class="btn p-0 w-100 border-0 rounded-3 overflow-hidden gallery-thumb-btn {{ $idx === 0 ? 'ring-active' : '' }}" 
                                        onclick="switchMainGallery('{{ $item['url'] }}', '{{ addslashes($item['caption']) }}', '{{ addslashes($item['badge']) }}', this)"
                                        style="aspect-ratio: 16/10; position: relative;">
                                    <img src="{{ $item['url'] }}" 
                                         alt="{{ $item['caption'] }}" 
                                         class="w-100 h-100 d-block" 
                                         style="object-fit: cover;">
                                </button>
                            </div>
                            @endif
                        @endforeach
                    </div>
                    <div class="text-muted small mt-2 d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                        <span><i class="bi bi-info-circle me-1"></i> Klik thumbnail untuk mengganti foto.</span>
                        <span class="badge bg-light text-muted border">{{ count($galeri) }} Foto Tersedia</span>
                    </div>
                </div>
                @endif
            @else
                {{-- Placeholder Profesional Opsi A --}}
                <div class="position-relative w-100">
                    @include('partials.kamar-placeholder', ['aspect' => '16/10', 'size' => 'lg'])
                    <div class="position-absolute top-0 start-0 m-3">
                        <span class="badge bg-white text-dark border px-3 py-2" style="border-color: var(--border-krem) !important;">
                            <i class="bi bi-camera-video-off me-1 text-muted"></i> {{ $fotoUtama['badge'] }}
                        </span>
                    </div>
                </div>
            @endif
        </div>

        {{-- Spesifikasi Kamar --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-header bg-white py-3 border-bottom" style="border-color: var(--border-krem) !important;">
                <h5 class="card-title mb-0 fw-bold" style="color: var(--text-dark);">
                    <i class="bi bi-layout-text-window-reverse me-2" style="color: var(--primary-bata);"></i> Rincian Spesifikasi Kamar
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-center gap-3" style="border-color: var(--border-krem) !important;">
                            <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-door-open fs-5"></i>
                            </div>
                            <div>
                                <div class="text-muted small">Nomor &amp; Unit</div>
                                <div class="fw-bold text-dark fs-6">Kamar {{ $kamar->nomor_kamar }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-center gap-3" style="border-color: var(--border-krem) !important;">
                            <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-stars fs-5"></i>
                            </div>
                            <div>
                                <div class="text-muted small">Kategori Tipe</div>
                                <div class="fw-bold text-dark fs-6">{{ $kamar->tipe_kamar }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-center gap-3" style="border-color: var(--border-krem) !important;">
                            <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-cash-stack fs-5"></i>
                            </div>
                            <div>
                                <div class="text-muted small">Biaya Sewa Pokok</div>
                                <div class="fw-bold fs-6" style="color: var(--primary-bata);">
                                    Rp {{ number_format($kamar->harga_per_bulan, 0, ',', '.') }} <span class="text-muted small fw-normal">/ bln</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-center gap-3" style="border-color: var(--border-krem) !important;">
                            <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                <i class="bi bi-clock-history fs-5"></i>
                            </div>
                            <div>
                                <div class="text-muted small">Status Ketersediaan</div>
                                <div class="fw-bold text-dark fs-6">
                                    @if($kamar->status_kamar === 'tersedia')
                                        <span class="text-success">🟢 Siap Langsung Huni</span>
                                    @elseif($kamar->status_kamar === 'terisi')
                                        <span class="text-secondary">⚪ Sedang Dihuni</span>
                                    @else
                                        <span class="text-warning">🟡 Dalam Pemeliharaan</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Fasilitas & Kelengkapan --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-header bg-white py-3 border-bottom" style="border-color: var(--border-krem) !important;">
                <h5 class="card-title mb-0 fw-bold" style="color: var(--text-dark);">
                    <i class="bi bi-check2-all me-2" style="color: var(--primary-bata);"></i> Fasilitas &amp; Kelengkapan Kamar
                </h5>
            </div>
            <div class="card-body p-4">
                @if(!empty($fasilitasItems))
                    <div class="row g-3">
                        @foreach($fasilitasItems as $item)
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px; background: #E8F5E9; color: #2E7D32;">
                                        <i class="bi bi-check" style="font-size: 1.1rem;"></i>
                                    </div>
                                    <span class="text-dark fw-medium small">{{ $item }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-0">Informasi rincian fasilitas kamar belum dilengkapi oleh pengelola.</p>
                @endif
            </div>
        </div>

        {{-- Ketentuan & Tata Tertib --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-header bg-white py-3 border-bottom" style="border-color: var(--border-krem) !important;">
                <h5 class="card-title mb-0 fw-bold" style="color: var(--text-dark);">
                    <i class="bi bi-journal-text me-2" style="color: var(--primary-bata);"></i> Tata Tertib &amp; Kebijakan Hunian
                </h5>
            </div>
            <div class="card-body p-4 small text-muted">
                <ul class="mb-0 ps-3 d-flex flex-column gap-2">
                    <li>Kamar disewa untuk keperluan tempat tinggal yang sah dan tertib.</li>
                    <li>Waktu tenang berlaku mulai pukul 22.00 WIB untuk menjaga kenyamanan seluruh penghuni.</li>
                    <li>Tamu lawan jenis tidak diperkenankan menginap di dalam kamar.</li>
                    <li>Pembayaran sewa dilakukan secara bulanan sesuai siklus tanggal mulai sewa yang disepakati.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Sticky Booking Card & Aksi --}}
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 sticky-top" style="top: 90px; border-radius: 16px; border: 1px solid var(--border-krem) !important;">
            <div class="card-body p-4">
                {{-- Harga Sewa Card Header --}}
                <div class="mb-3">
                    <span class="text-muted small">Tarif Sewa Kamar</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <span class="fs-2 fw-bold" style="color: var(--primary-bata);">
                            Rp {{ number_format($kamar->harga_per_bulan, 0, ',', '.') }}
                        </span>
                        <span class="text-muted small">/ bulan</span>
                    </div>
                </div>

                {{-- Status Box --}}
                <div class="p-3 rounded-3 mb-4 {{ $kamar->status_kamar === 'tersedia' ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : 'bg-light border' }}">
                    <div class="d-flex align-items-center gap-2">
                        @if($kamar->status_kamar === 'tersedia')
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                            <div>
                                <div class="fw-bold text-success small">Kamar Siap Huni</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Dapat langsung diajukan sewa hari ini</div>
                            </div>
                        @elseif($kamar->status_kamar === 'terisi')
                            <i class="bi bi-lock-fill text-secondary fs-5"></i>
                            <div>
                                <div class="fw-bold text-dark small">Kamar Sedang Terisi</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Saat ini sedang ditempati oleh penghuni</div>
                            </div>
                        @else
                            <i class="bi bi-tools text-warning fs-5"></i>
                            <div>
                                <div class="fw-bold text-dark small">Dalam Pemeliharaan</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Sedang perbaikan fasilitas kamar</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Action CTA Buttons --}}
                <div class="d-grid gap-2 mb-3">
                    @if($kamar->status_kamar === 'tersedia')
                        <a href="{{ route('public.pengajuan.form', ['kamar' => $kamar->id]) }}" class="btn btn-primary py-2.5 fw-bold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-send-fill"></i> Ajukan Sewa Kamar Ini
                        </a>
                    @else
                        <button class="btn btn-secondary py-2.5 fw-semibold" disabled>
                            <i class="bi bi-dash-circle me-1"></i> Kamar Tidak Dapat Disewa
                        </button>
                    @endif
                    
                    <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary py-2 small">
                        <i class="bi bi-arrow-left me-1"></i> Lihat Kamar Lainnya
                    </a>
                </div>

                {{-- Jaminan & Informasi --}}
                <div class="pt-3 border-top small text-muted" style="border-color: var(--border-subtle) !important;">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-shield-check text-success"></i>
                        <span>Tanpa biaya administrasi awal</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-chat-dots text-primary"></i>
                        <span>Konfirmasi resmi pengelola via WhatsApp</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-key text-warning"></i>
                        <span>Serah terima kunci setelah verifikasi</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
function switchMainGallery(url, caption, badge, btnElement) {
    const mainImg = document.getElementById('mainGalleryImage');
    const mainCaption = document.getElementById('mainGalleryCaption');
    const mainBadge = document.getElementById('mainGalleryBadge');

    if (mainImg) {
        mainImg.style.opacity = '0.4';
        setTimeout(() => {
            mainImg.src = url;
            mainImg.alt = caption;
            mainImg.style.opacity = '1';
        }, 150);
    }
    if (mainCaption) mainCaption.textContent = caption;
    if (mainBadge) mainBadge.innerHTML = '<i class="bi bi-camera me-1"></i> ' + badge;

    // Highlight active thumbnail
    document.querySelectorAll('.gallery-thumb-btn').forEach(btn => {
        btn.classList.remove('ring-active');
        btn.style.boxShadow = 'none';
        btn.style.opacity = '0.7';
    });
    if (btnElement) {
        btnElement.classList.add('ring-active');
        btnElement.style.boxShadow = '0 0 0 2px var(--primary-bata)';
        btnElement.style.opacity = '1';
    }
}

// Initial setup for thumbnails
document.addEventListener('DOMContentLoaded', () => {
    const firstThumb = document.querySelector('.gallery-thumb-btn');
    if (firstThumb) {
        firstThumb.style.boxShadow = '0 0 0 2px var(--primary-bata)';
        firstThumb.style.opacity = '1';
    }
    document.querySelectorAll('.gallery-thumb-btn').forEach((btn, idx) => {
        if (idx !== 0) btn.style.opacity = '0.75';
    });
});
</script>
<style>
.gallery-thumb-btn:hover {
    opacity: 1 !important;
}
.text-shadow {
    text-shadow: 0 1px 3px rgba(0,0,0,0.8);
}
</style>
@endsection
