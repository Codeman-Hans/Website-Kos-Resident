@extends('layouts.main') 
@section('title', 'Edit Kamar')
@section('content')
@php
    $fotoSaatIni = \App\Helpers\KamarFotoHelper::getFotoUtama($item);
    $daftarFoto = \Illuminate\Support\Facades\Schema::hasTable('kamar_fotos')
        ? $item->fotos()->get()
        : collect();
    $legacyFotoExists = false;
    $nomorClean = preg_replace('/[^a-zA-Z0-9_-]/', '', $item->nomor_kamar);
    foreach ([$item->id . '.jpg', $item->id . '.png', $item->id . '.webp', $nomorClean . '.jpg', $nomorClean . '.png', $nomorClean . '.webp'] as $cand) {
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists('kamar/' . $cand)) {
            $legacyFotoExists = true;
            break;
        }
    }
@endphp

<div class="row justify-content-center g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h4 class="mb-1">Edit Data Kamar</h4>
                <p class="text-muted small mb-4">Perbarui spesifikasi kamar <strong>{{ $item->nomor_kamar }}</strong> dan unggah foto tambahan.</p>

                <form action="{{ route('kamar.update', $item->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor Kamar <span class="text-danger">*</span></label>
                        <input type="text" name="nomor_kamar" class="form-control @error('nomor_kamar') is-invalid @enderror" value="{{ old('nomor_kamar', $item->nomor_kamar ?? '') }}" required>
                        @error('nomor_kamar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipe Kamar <span class="text-danger">*</span></label>
                        <input type="text" name="tipe_kamar" class="form-control @error('tipe_kamar') is-invalid @enderror" value="{{ old('tipe_kamar', $item->tipe_kamar ?? '') }}" required>
                        @error('tipe_kamar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fasilitas</label>
                        <textarea name="fasilitas" class="form-control @error('fasilitas') is-invalid @enderror" rows="3">{{ old('fasilitas', $item->fasilitas ?? '') }}</textarea>
                        @error('fasilitas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Harga per Bulan (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="harga_per_bulan" class="form-control @error('harga_per_bulan') is-invalid @enderror" value="{{ old('harga_per_bulan', $item->harga_per_bulan ?? '') }}" min="1" required>
                        @error('harga_per_bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Kamar <span class="text-danger">*</span></label>
                        <select name="status_kamar" class="form-select @error('status_kamar') is-invalid @enderror" required>
                            <option value="">-- Pilih Status Kamar --</option>
                            <option value="tersedia" {{ old('status_kamar', $item->status_kamar ?? '') == 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                            <option value="terisi" {{ old('status_kamar', $item->status_kamar ?? '') == 'terisi' ? 'selected' : '' }}>Terisi</option>
                            <option value="maintenance" {{ old('status_kamar', $item->status_kamar ?? '') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        </select>
                        @error('status_kamar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-4 p-3 rounded-3" style="background-color: var(--cream); border: 1px solid var(--border-krem);">
                        <label for="foto_kamars" class="form-label fw-semibold mb-1">
                            <i class="bi bi-camera me-1" style="color: var(--primary-bata);"></i>Tambah Foto Asli Kamar (Bisa Multi-Foto)
                        </label>
                        <p class="small text-muted mb-2">
                            Format JPG, PNG, WebP (maks. 2 MB per foto). Foto tambahan tidak menimpa foto utama yang sudah ada.
                        </p>
                        <div class="row g-2 mb-2">
                            <div class="col-sm-5">
                                <select name="kategori_foto" class="form-select form-select-sm">
                                    @foreach(\App\Models\KamarFoto::KATEGORI_LABELS as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-7">
                                <input type="text" name="keterangan_foto" class="form-control form-control-sm" placeholder="Keterangan foto (opsional)">
                            </div>
                        </div>
                        <input type="file" name="foto_kamars[]" id="foto_kamars" multiple accept=".jpg,.jpeg,.png,.webp" class="form-control @error('foto_kamars.*') is-invalid @enderror">
                        @error('foto_kamars.*') <div class="invalid-feedback">{{ $message }}</div> @enderror

                        <div id="previewFotoWrapper" class="mt-3 d-none">
                            <div class="small fw-semibold text-secondary mb-1">Pratinjau Foto Baru:</div>
                            <div id="previewFotoGrid" class="row g-2"></div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-primary px-4">Simpan Perubahan</button>
                        <a href="{{ route('kamar.index') }}" class="btn btn-outline-secondary">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Kelola Galeri Foto Kamar --}}
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">Galeri Foto Kamar {{ $item->nomor_kamar }}</h5>
                    <small class="text-muted">Atur foto utama, urutan tampilan, atau hapus foto tertentu.</small>
                </div>
                <span class="badge bg-light text-dark border">{{ $daftarFoto->count() }} Foto</span>
            </div>
            <div class="card-body p-4">
                @if($daftarFoto->isEmpty())
                    <div class="mb-3 rounded-3 overflow-hidden border">
                        @if($fotoSaatIni['has_foto'] ?? false)
                            <img src="{{ $fotoSaatIni['url'] }}" alt="Foto Kamar {{ $item->nomor_kamar }}" class="w-100 d-block" style="max-height: 220px; object-fit: cover;">
                        @else
                            @include('partials.kamar-placeholder', ['aspect' => '16/9', 'size' => 'sm'])
                        @endif
                    </div>

                    @if($legacyFotoExists)
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border mb-2">
                            <span class="small text-muted">Foto tunggal (Prioritas 5C) terdeteksi.</span>
                            <form action="{{ route('kamar.foto.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus foto kamar {{ $item->nomor_kamar }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash me-1"></i>Hapus Foto
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="row g-3">
                        @foreach($daftarFoto as $foto)
                            <div class="col-12 col-sm-6">
                                <div class="card h-100 border {{ $foto->is_utama ? 'border-danger' : '' }}" style="border-radius: 12px; overflow: hidden;">
                                    <div class="position-relative" style="aspect-ratio: 16/10; background-color: #EEE;">
                                        <img src="{{ asset('storage/' . $foto->path) }}" alt="Foto {{ $item->nomor_kamar }}" class="w-100 h-100 object-fit-cover">
                                        @if($foto->is_utama)
                                            <span class="position-absolute top-0 start-0 m-2 badge bg-danger">
                                                <i class="bi bi-star-fill me-1"></i>Utama
                                            </span>
                                        @endif
                                    </div>
                                    <div class="card-body p-2">
                                        <div class="small fw-semibold text-dark text-truncate">
                                            {{ \App\Models\KamarFoto::KATEGORI_LABELS[$foto->kategori] ?? 'Foto Kamar' }}
                                        </div>
                                        @if($foto->keterangan)
                                            <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $foto->keterangan }}</div>
                                        @endif

                                        <div class="d-flex flex-wrap gap-1 align-items-center justify-content-between mt-2 pt-2 border-top">
                                            <form action="{{ route('kamar.foto.urutan', [$item->id, $foto->id]) }}" method="POST" class="d-inline-flex align-items-center gap-1">
                                                @csrf @method('PATCH')
                                                <input type="number" name="urutan" value="{{ $foto->urutan }}" min="0" max="999" class="form-control form-control-sm" style="width: 56px;" title="Urutan">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Simpan urutan">Urut</button>
                                            </form>
                                            <div class="d-inline-flex gap-1">
                                                @if(!$foto->is_utama)
                                                    <form action="{{ route('kamar.foto.utama', [$item->id, $foto->id]) }}" method="POST" class="d-inline">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="Jadikan Foto Utama">Utama</button>
                                                    </form>
                                                @endif
                                                <form action="{{ route('kamar.foto.item.destroy', [$item->id, $foto->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus foto ini?')">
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
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('foto_kamars');
    const wrapper = document.getElementById('previewFotoWrapper');
    const grid = document.getElementById('previewFotoGrid');
    if (input && wrapper && grid) {
        input.addEventListener('change', function () {
            grid.innerHTML = '';
            const files = Array.from(this.files || []).filter(f => f.type.startsWith('image/'));
            if (files.length === 0) {
                wrapper.classList.add('d-none');
                return;
            }
            wrapper.classList.remove('d-none');
            files.forEach(function (file) {
                const col = document.createElement('div');
                col.className = 'col-4';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                img.className = 'w-100 rounded-2 border shadow-sm';
                img.style.aspectRatio = '16/10';
                img.style.objectFit = 'cover';
                col.appendChild(img);
                grid.appendChild(col);
            });
        });
    }
});
</script>
@endpush
