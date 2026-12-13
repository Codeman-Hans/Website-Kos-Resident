{{-- Placeholder Profesional Kos Residen untuk kamar yang belum memiliki foto asli --}}
@php
    $compact = $compact ?? false;
    $size = $size ?? 'md'; // 'sm', 'md', 'lg'
    $aspect = $aspect ?? '16/10';
@endphp

@if($compact)
    <div class="d-flex flex-column align-items-center justify-content-center text-center w-100 h-100 rounded-3"
         style="background-color: #FBF9F5; border: 1px dashed #DED5C8; color: #8A7F75;"
         title="Dokumentasi foto asli kamar belum tersedia">
        <i class="bi bi-camera" style="color: #B85042; font-size: 1.05rem;"></i>
    </div>
@else
    <div class="d-flex flex-column align-items-center justify-content-center text-center w-100 h-100 px-3 py-4"
         style="background-color: #FBF9F5; border-bottom: 1px solid #EAE2D6; aspect-ratio: {{ $aspect }};">
        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2"
             style="width: {{ $size === 'lg' ? '56px' : '44px' }}; height: {{ $size === 'lg' ? '56px' : '44px' }}; background-color: #FDF0EE; color: #B85042; border: 1px solid rgba(184, 80, 66, 0.18);">
            <i class="bi bi-camera {{ $size === 'lg' ? 'fs-4' : 'fs-5' }}"></i>
        </div>
        <div class="fw-semibold text-dark {{ $size === 'lg' ? 'fs-6' : 'small' }}" style="max-width: 280px;">
            Dokumentasi foto asli kamar belum tersedia
        </div>
        <div class="text-muted mt-1" style="font-size: 0.74rem;">
            Kos Residen &bull; Foto unit akan ditampilkan setelah diunggah
        </div>
    </div>
@endif
