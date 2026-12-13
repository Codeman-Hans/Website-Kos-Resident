@php
    $fotoData = \App\Helpers\KamarFotoHelper::getFotoUtama($kamar ?? null);
@endphp

<div class="kamar-photo-wrapper position-relative overflow-hidden w-100" style="aspect-ratio: 16/10; background-color: #FBF9F5;">
    @if($fotoData['has_foto'] ?? false)
        {{-- Foto Asli Kamar --}}
        <img src="{{ $fotoData['url'] }}" 
             alt="{{ $fotoData['caption'] }}" 
             class="w-100 h-100 room-img-hover d-block" 
             style="object-fit: cover; object-position: center;"
             loading="lazy">

        {{-- Gradient Overlay Halus untuk Kontras Teks --}}
        <div class="position-absolute top-0 start-0 w-100 h-100" 
             style="background: linear-gradient(180deg, rgba(0,0,0,0.3) 0%, rgba(0,0,0,0) 40%, rgba(0,0,0,0.45) 100%); pointer-events: none;"></div>
    @else
        {{-- Placeholder Profesional Opsi A --}}
        @include('partials.kamar-placeholder', ['aspect' => '16/10', 'size' => 'md'])
    @endif

    {{-- Floating Badges Atas --}}
    <div class="position-absolute top-0 start-0 m-3 d-flex flex-column gap-1">
        @if(($kamar->status_kamar ?? '') === 'tersedia')
            <span class="badge bg-success shadow-sm">
                <i class="bi bi-check-circle-fill me-1"></i> Siap Huni
            </span>
        @elseif(($kamar->status_kamar ?? '') === 'terisi')
            <span class="badge bg-secondary shadow-sm">
                <i class="bi bi-person-fill-check me-1"></i> Terisi
            </span>
        @else
            <span class="badge bg-warning text-dark shadow-sm">
                <i class="bi bi-tools me-1"></i> Perbaikan
            </span>
        @endif
    </div>

    <div class="position-absolute top-0 end-0 m-3">
        <span class="badge bg-white text-dark border shadow-sm px-2.5 py-1.5 fw-semibold" style="border-color: rgba(0,0,0,0.08) !important;">
            {{ $kamar->tipe_kamar ?? 'Standar' }}
        </span>
    </div>

    {{-- Label Keaslian Foto Transparan di Bawah (hanya saat foto asli ada) --}}
    @if($fotoData['has_foto'] ?? false)
        <div class="position-absolute bottom-0 start-0 end-0 p-2 px-3 d-flex justify-content-between align-items-center text-white" style="font-size: 0.75rem;">
            <span class="badge bg-dark bg-opacity-75 text-white backdrop-blur border border-white border-opacity-25 py-1 px-2">
                <i class="bi bi-camera me-1"></i> {{ $fotoData['badge'] }}
            </span>
            <span class="small text-white-50 fw-medium d-none d-sm-inline">
                No. {{ $kamar->nomor_kamar ?? '-' }}
            </span>
        </div>
    @endif
</div>
