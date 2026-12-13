@extends('layouts.main')
@section('title', 'Galeri Properti & Fasilitas Bersama')
@section('content')

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1" style="color: var(--text-dark);">Galeri Properti &amp; Fasilitas Bersama</h3>
        <p class="text-muted small mb-0">Kelola foto asli bangunan kos (terhubung ke Hero beranda) serta foto fasilitas umum bersama secara terpisah dari galeri kamar.</p>
    </div>
    <a href="{{ route('public.kamar') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-box-arrow-up-right"></i> Lihat Halaman Publik
    </a>
</div>

<div class="row g-4">
    {{-- BAGIAN 1: FOTO BANGUNAN & PROPERTI --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-building me-2" style="color: var(--primary-bata);"></i>Foto Bangunan &amp; Properti
                    </h5>
                    <small class="text-muted">Foto utama properti akan ditampilkan pada Hero halaman publik. Jika belum ada foto asli, publik menampilkan placeholder profesional.</small>
                </div>
                <span class="badge bg-light text-dark border">{{ $fotoProperti->count() }} Foto</span>
            </div>

            <div class="card-body p-4">
                {{-- Form Upload Foto Properti --}}
                <form action="{{ route('galeri_properti.store') }}" method="POST" enctype="multipart/form-data" class="p-3 rounded-3 mb-4" style="background-color: var(--cream); border: 1px solid var(--border-krem);">
                    @csrf
                    <input type="hidden" name="tipe" value="properti">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Kategori Foto</label>
                            <select name="kategori" class="form-select form-select-sm">
                                @foreach(\App\Models\GaleriProperti::KATEGORI_PROPERTI as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Judul / Keterangan (Opsional)</label>
                            <input type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Tampak Depan Kos Residen">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Pilih Foto (JPG, PNG, WebP, maks. 2 MB)</label>
                            <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm js-multi-preview" data-preview="previewProperti" required>
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_utama" value="1" id="propertiUtamaCheck">
                                <label class="form-check-label small fw-semibold" for="propertiUtamaCheck">
                                    Jadikan sebagai Foto Utama Hero Halaman Publik
                                </label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary px-3">
                                <i class="bi bi-upload me-1"></i>Unggah Foto Properti
                            </button>
                        </div>
                    </div>
                    <div id="previewProperti" class="row g-2 mt-2 d-none"></div>
                </form>

                {{-- Daftar Foto Properti --}}
                @if($fotoProperti->isEmpty())
                    <div class="text-center py-4 text-muted rounded-3" style="background-color: var(--cream); border: 1px dashed var(--border-krem);">
                        <i class="bi bi-building fs-3 d-block mb-1" style="color: var(--primary-bata);"></i>
                        <div class="fw-semibold text-dark small">Belum Ada Foto Asli Properti</div>
                        <div class="small text-muted">Unggah foto asli bangunan kos di atas agar Hero beranda menampilkan dokumentasi properti nyata.</div>
                    </div>
                @else
                    <div class="row g-3">
                        @foreach($fotoProperti as $fp)
                            <div class="col-12 col-sm-6 col-lg-4">
                                <div class="card h-100 border {{ $fp->is_utama ? 'border-danger' : '' }}" style="border-radius: 12px; overflow: hidden;">
                                    <div class="position-relative" style="aspect-ratio: 16/10; background-color: #EEE;">
                                        <img src="{{ asset('storage/' . $fp->path) }}" alt="{{ $fp->judul ?? 'Foto Properti' }}" class="w-100 h-100 object-fit-cover">
                                        @if($fp->is_utama)
                                            <span class="position-absolute top-0 start-0 m-2 badge bg-danger">
                                                <i class="bi bi-star-fill me-1"></i>Foto Utama Hero
                                            </span>
                                        @endif
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="small fw-bold text-dark mb-1">{{ $fp->judul ?: (\App\Models\GaleriProperti::KATEGORI_PROPERTI[$fp->kategori] ?? 'Foto Properti') }}</div>
                                        <div class="text-muted mb-2" style="font-size: 0.75rem;">
                                            Kategori: {{ \App\Models\GaleriProperti::KATEGORI_PROPERTI[$fp->kategori] ?? $fp->kategori }}
                                        </div>

                                        <div class="d-flex flex-wrap gap-1 align-items-center justify-content-between pt-2 border-top">
                                            <form action="{{ route('galeri_properti.urutan', $fp->id) }}" method="POST" class="d-inline-flex align-items-center gap-1">
                                                @csrf @method('PATCH')
                                                <input type="number" name="urutan" value="{{ $fp->urutan }}" min="0" max="999" class="form-control form-control-sm" style="width: 64px;" title="Urutan tampil">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Simpan urutan">Urut</button>
                                            </form>

                                            <div class="d-inline-flex gap-1">
                                                @if(!$fp->is_utama)
                                                    <form action="{{ route('galeri_properti.utama', $fp->id) }}" method="POST" class="d-inline">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Jadikan Foto Utama Hero">Utama</button>
                                                    </form>
                                                @endif
                                                <form action="{{ route('galeri_properti.destroy', $fp->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus foto properti ini?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus foto"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- BAGIAN 2: FOTO FASILITAS BERSAMA --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-grid-1x2 me-2" style="color: var(--primary-bata);"></i>Foto Fasilitas Bersama
                    </h5>
                    <small class="text-muted">Kelola foto area parkir, lobi/ruang bersama, dapur, atau fasilitas umum lainnya secara terpisah dari galeri pribadi tiap kamar.</small>
                </div>
                <span class="badge bg-light text-dark border">{{ $fotoFasilitas->count() }} Foto</span>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('galeri_properti.store') }}" method="POST" enctype="multipart/form-data" class="p-3 rounded-3 mb-4" style="background-color: var(--cream); border: 1px solid var(--border-krem);">
                    @csrf
                    <input type="hidden" name="tipe" value="fasilitas_bersama">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Kategori Fasilitas</label>
                            <select name="kategori" class="form-select form-select-sm">
                                @foreach(\App\Models\GaleriProperti::KATEGORI_FASILITAS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Judul / Keterangan (Opsional)</label>
                            <input type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Area Parkir Motor Penghuni">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Pilih Foto (JPG, PNG, WebP, maks. 2 MB)</label>
                            <input type="file" name="fotos[]" multiple accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm js-multi-preview" data-preview="previewFasilitas" required>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-sm btn-primary px-3">
                                <i class="bi bi-upload me-1"></i>Unggah Foto Fasilitas Bersama
                            </button>
                        </div>
                    </div>
                    <div id="previewFasilitas" class="row g-2 mt-2 d-none"></div>
                </form>

                @if($fotoFasilitas->isEmpty())
                    <div class="text-center py-4 text-muted rounded-3" style="background-color: var(--cream); border: 1px dashed var(--border-krem);">
                        <i class="bi bi-images fs-3 d-block mb-1" style="color: var(--primary-bata);"></i>
                        <div class="fw-semibold text-dark small">Belum Ada Foto Fasilitas Bersama</div>
                        <div class="small text-muted">Unggah foto asli area parkir, lobi, dapur, atau area umum kos jika tersedia.</div>
                    </div>
                @else
                    <div class="row g-3">
                        @foreach($fotoFasilitas as $ff)
                            <div class="col-12 col-sm-6 col-lg-4">
                                <div class="card h-100 border" style="border-radius: 12px; overflow: hidden;">
                                    <div style="aspect-ratio: 16/10; background-color: #EEE;">
                                        <img src="{{ asset('storage/' . $ff->path) }}" alt="{{ $ff->judul ?? 'Fasilitas Bersama' }}" class="w-100 h-100 object-fit-cover">
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="small fw-bold text-dark mb-1">{{ $ff->judul ?: (\App\Models\GaleriProperti::KATEGORI_FASILITAS[$ff->kategori] ?? 'Fasilitas Bersama') }}</div>
                                        <div class="text-muted mb-2" style="font-size: 0.75rem;">
                                            Kategori: {{ \App\Models\GaleriProperti::KATEGORI_FASILITAS[$ff->kategori] ?? $ff->kategori }}
                                        </div>

                                        <div class="d-flex flex-wrap gap-1 align-items-center justify-content-between pt-2 border-top">
                                            <form action="{{ route('galeri_properti.urutan', $ff->id) }}" method="POST" class="d-inline-flex align-items-center gap-1">
                                                @csrf @method('PATCH')
                                                <input type="number" name="urutan" value="{{ $ff->urutan }}" min="0" max="999" class="form-control form-control-sm" style="width: 64px;" title="Urutan tampil">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Urut</button>
                                            </form>

                                            <form action="{{ route('galeri_properti.destroy', $ff->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus foto fasilitas bersama ini?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus foto"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-multi-preview').forEach(function (input) {
        input.addEventListener('change', function () {
            const container = document.getElementById(this.dataset.preview);
            if (!container) return;
            container.innerHTML = '';
            const files = Array.from(this.files || []).filter(f => f.type.startsWith('image/'));
            if (files.length === 0) {
                container.classList.add('d-none');
                return;
            }
            container.classList.remove('d-none');
            files.forEach(function (file) {
                const col = document.createElement('div');
                col.className = 'col-4 col-md-2';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                img.className = 'w-100 rounded-2 border shadow-sm';
                img.style.aspectRatio = '16/10';
                img.style.objectFit = 'cover';
                col.appendChild(img);
                container.appendChild(col);
            });
        });
    });
});
</script>
@endpush
