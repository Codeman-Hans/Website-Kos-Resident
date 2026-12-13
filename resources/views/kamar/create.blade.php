@extends('layouts.main') 
@section('title', 'Tambah Kamar')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-1">Tambah Kamar</h4>
                <p class="text-muted small mb-4">Input data kamar kos baru ke dalam sistem.</p>

                <form action="{{ route('kamar.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor Kamar <span class="text-danger">*</span></label>
                        <input type="text" name="nomor_kamar" class="form-control @error('nomor_kamar') is-invalid @enderror" value="{{ old('nomor_kamar') }}" placeholder="Contoh: K-101" required>
                        @error('nomor_kamar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipe Kamar <span class="text-danger">*</span></label>
                        <input type="text" name="tipe_kamar" class="form-control @error('tipe_kamar') is-invalid @enderror" value="{{ old('tipe_kamar') }}" placeholder="Contoh: Standar AC / VIP" required>
                        @error('tipe_kamar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fasilitas</label>
                        <textarea name="fasilitas" class="form-control @error('fasilitas') is-invalid @enderror" rows="3" placeholder="Contoh: Kasur, Lemari, Meja Belajar, Kamar Mandi Dalam">{{ old('fasilitas') }}</textarea>
                        @error('fasilitas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Harga per Bulan (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="harga_per_bulan" class="form-control @error('harga_per_bulan') is-invalid @enderror" value="{{ old('harga_per_bulan') }}" placeholder="Contoh: 1000000" min="1" required>
                        @error('harga_per_bulan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Kamar <span class="text-danger">*</span></label>
                        <select name="status_kamar" class="form-select @error('status_kamar') is-invalid @enderror" required>
                            <option value="">-- Pilih Status Kamar --</option>
                            <option value="tersedia" {{ old('status_kamar') == 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                            <option value="terisi" {{ old('status_kamar') == 'terisi' ? 'selected' : '' }}>Terisi</option>
                            <option value="maintenance" {{ old('status_kamar') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        </select>
                        @error('status_kamar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-4 p-3 rounded-3" style="background-color: var(--cream); border: 1px solid var(--border-krem);">
                        <label for="foto_kamars" class="form-label fw-semibold mb-1">
                            <i class="bi bi-camera me-1" style="color: var(--primary-bata);"></i>Galeri Foto Asli Kamar (Opsional, Bisa Multi-Foto)
                        </label>
                        <p class="small text-muted mb-2">
                            Unggah satu atau beberapa foto asli unit kamar (JPG, PNG, WebP, maks. 2 MB per foto). Foto pertama otomatis menjadi foto utama.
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
                                <input type="text" name="keterangan_foto" class="form-control form-control-sm" placeholder="Keterangan singkat (opsional)">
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
                        <button class="btn btn-primary px-4">Simpan Kamar</button>
                        <a href="{{ route('kamar.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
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
                col.className = 'col-4 col-sm-3';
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
