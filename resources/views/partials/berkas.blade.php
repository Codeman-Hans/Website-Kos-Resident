{{-- Menampilkan berkas upload (bukti transfer / foto) dengan aman. Param: $path, $url (opsional) --}}
@php
    $link = $url ?? null;
    if (!$link && $path) {
        // Fallback jika ada file di disk public (misal foto komplain)
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            $link = asset('storage/' . $path);
        }
    }
    $gambar = $path && preg_match('/\.(jpe?g|png)$/i', $path);
@endphp
@if($link)
    @if($gambar)
        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" title="Klik untuk melihat berkas ukuran penuh" class="d-inline-flex align-items-center gap-2 text-decoration-none">
            <img src="{{ $link }}" alt="Bukti berkas" style="width: 56px; height: 42px; object-fit: cover; border-radius: 8px;" class="border shadow-sm bg-light" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none'); this.nextElementSibling.classList.add('d-inline-flex');">
            <span class="d-none btn btn-sm btn-outline-secondary align-items-center gap-1 text-nowrap py-1 px-2" style="font-size: 0.75rem; border-radius: 6px;">
                <i class="bi bi-image"></i>
                <span>Lihat Bukti</span>
            </span>
        </a>
    @else
        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-nowrap py-1 px-2" style="font-size: 0.75rem; border-radius: 6px;">
            <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
            <span>Lihat Berkas (PDF)</span>
        </a>
    @endif
@elseif($path)
    <span class="badge bg-light text-muted border fw-normal" title="{{ basename($path) }}">
        <i class="bi bi-file-earmark-x me-1"></i>Berkas belum tersedia
    </span>
@else
    <span class="badge bg-light text-muted border fw-normal">Tidak ada bukti</span>
@endif
