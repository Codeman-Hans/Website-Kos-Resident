@extends('layouts.public')
@section('title', 'Katalog Kamar Kos – Pilihan Kamar Nyaman & Siap Huni')
@section('content')

@php
    $hasFilter = request()->filled('q') || ($hargaMin ?? null) !== null || ($hargaMax ?? null) !== null || (request()->filled('status') && request('status') !== 'tersedia');
@endphp

{{-- Hero Section Properti --}}
<section class="hero-property-section mb-5">
    <div class="card border-0 overflow-hidden shadow-lg" style="border-radius: 20px; background: #FFFFFF;">
        <div class="row g-0 align-items-stretch">
            {{-- Kolom Kiri: Copywriting & Value Proposition --}}
            <div class="col-lg-7 p-4 p-md-5 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-light border mb-3" style="border-color: var(--border-krem) !important;">
                        <span class="badge bg-success rounded-circle p-1"> </span>
                        <span class="small fw-semibold text-secondary">Kos Residen &bull; Siap Huni</span>
                    </div>

                    <h1 class="display-6 fw-bold mb-3" style="color: var(--text-dark); line-height: 1.2;">
                        Hunian Kos Nyaman, Modern &amp; <span style="color: var(--primary-bata);">Bebas Ribet</span>
                    </h1>

                    <p class="text-muted fs-6 mb-4 leading-relaxed" style="max-width: 580px;">
                        Temukan pilihan kamar kos yang tersedia sesuai kebutuhan Anda. Informasi harga sewa, fasilitas tercatat, dan pengajuan sewa dapat diakses langsung secara online tanpa biaya perantara.
                    </p>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                    <i class="bi bi-door-open fs-6"></i>
                                </div>
                                <div class="small">
                                    <div class="fw-bold text-dark">Info Kamar Jelas</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">Status Terkini</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                    <i class="bi bi-file-earmark-check fs-6"></i>
                                </div>
                                <div class="small">
                                    <div class="fw-bold text-dark">Pengajuan Online</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">Lacak Status Mudah</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                                    <i class="bi bi-cash-coin fs-6"></i>
                                </div>
                                <div class="small">
                                    <div class="fw-bold text-dark">Tarif Transparan</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">Tanpa Perantara</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3 pt-3 border-top" style="border-color: var(--border-subtle) !important;">
                    <a href="#katalogKamar" class="btn btn-primary px-4 py-2.5 d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-down-circle"></i> Lihat Pilihan Kamar
                    </a>
                    <a href="{{ route('public.pengajuan.form') }}" class="btn btn-outline-primary px-4 py-2.5 d-flex align-items-center gap-2">
                        <i class="bi bi-pencil-square"></i> Ajukan Sewa Langsung
                    </a>
                </div>
            </div>

            {{-- Kolom Kanan: Foto Asli Properti atau Ilustrasi Showcase Properti --}}
            @php
                $heroProperti = \App\Helpers\KamarFotoHelper::getFotoPropertiHero();
            @endphp
            <div class="col-lg-5 position-relative overflow-hidden d-flex flex-column justify-content-between" style="min-height: 340px; background-color: #FBF9F5;">
                @if($heroProperti['has_foto'] ?? false)
                    <img src="{{ $heroProperti['url'] }}" 
                         alt="{{ $heroProperti['caption'] }}" 
                         class="w-100 h-100 d-block position-absolute top-0 start-0" 
                         style="object-fit: cover; object-position: center;">
                    <div class="position-absolute top-0 start-0 w-100 h-100" 
                         style="background: linear-gradient(180deg, rgba(0,0,0,0.18) 0%, rgba(0,0,0,0.45) 100%); pointer-events: none;"></div>
                    <div class="position-relative p-3">
                        <span class="badge bg-dark bg-opacity-75 text-white backdrop-blur border border-white border-opacity-25 px-3 py-2">
                            <i class="bi bi-building me-1"></i> {{ $heroProperti['badge'] }}
                        </span>
                    </div>
                @else
                    <img src="{{ asset('images/showcase/hero-property-illustration.webp') }}" 
                         alt="Ilustrasi properti Kos Residen" 
                         class="w-100 h-100 d-block position-absolute top-0 start-0" 
                         style="object-fit: cover; object-position: center;">
                    <div class="position-absolute top-0 start-0 w-100 h-100" 
                         style="background: linear-gradient(180deg, rgba(0,0,0,0.28) 0%, rgba(0,0,0,0.52) 100%); pointer-events: none;"></div>
                    <div class="position-relative p-3 d-flex flex-column align-items-start gap-1">
                        <span class="badge bg-dark bg-opacity-75 text-white backdrop-blur border border-white border-opacity-25 px-3 py-2">
                            <i class="bi bi-image me-1"></i> Ilustrasi properti
                        </span>
                        <span class="badge bg-white bg-opacity-90 text-dark border px-2 py-1" style="font-size: 0.7rem; font-weight: 500;">
                            Dokumentasi foto asli properti belum tersedia
                        </span>
                    </div>
                @endif

                {{-- Floating Card Status Kamar --}}
                <div class="position-relative m-3 mt-auto p-3 bg-white bg-opacity-95 backdrop-blur rounded-3 shadow-sm border" style="border-color: var(--border-krem) !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">Kamar Siap Huni</div>
                            <div class="fs-4 fw-bold" style="color: var(--primary-bata);">
                                {{ $totalKamarTersedia ?? $kamars->total() }} <span class="fs-6 fw-normal text-muted">Kamar Tersedia</span>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-success px-2.5 py-1.5">
                                <i class="bi bi-check-circle me-1"></i> Terbuka untuk Sewa
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Panel Filter & Pencarian Kamar --}}
<section class="filter-section mb-4" id="katalogKamar">
    <div class="card border-0 shadow-sm" style="border-radius: 16px; border: 1px solid var(--border-krem) !important;">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('public.kamar') }}" class="row g-3 align-items-end" id="formFilterKamar">
                {{-- 1. Input Pencarian --}}
                <div class="col-12 col-md-4 col-lg-3">
                    <label for="q" class="form-label">
                        <i class="bi bi-search me-1 text-muted"></i> Nomor / Tipe Kamar
                    </label>
                    <input type="text"
                           name="q"
                           id="q"
                           class="form-control"
                           placeholder="Contoh: A01, VIP, AC..."
                           value="{{ request('q') }}">
                </div>

                {{-- 2. Input Harga Min --}}
                <div class="col-6 col-md-4 col-lg-2">
                    <label for="harga_min" class="form-label">
                        <i class="bi bi-tag me-1 text-muted"></i> Harga Min (Rp)
                    </label>
                    <input type="number"
                           name="harga_min"
                           id="harga_min"
                           class="form-control"
                           placeholder="Min misal: 500000"
                           min="0"
                           step="50000"
                           value="{{ $hargaMin ?? '' }}">
                </div>

                {{-- 3. Input Harga Max --}}
                <div class="col-6 col-md-4 col-lg-2">
                    <label for="harga_max" class="form-label">
                        <i class="bi bi-tag-fill me-1 text-muted"></i> Harga Maks (Rp)
                    </label>
                    <input type="number"
                           name="harga_max"
                           id="harga_max"
                           class="form-control"
                           placeholder="Maks misal: 1500000"
                           min="0"
                           step="50000"
                           value="{{ $hargaMax ?? '' }}">
                </div>

                {{-- 4. Status Ketersediaan --}}
                <div class="col-12 col-md-6 col-lg-3">
                    <label for="status" class="form-label">
                        <i class="bi bi-funnel me-1 text-muted"></i> Status Ketersediaan
                    </label>
                    <select name="status" id="status" class="form-select">
                        <option value="tersedia" {{ request('status', 'tersedia') === 'tersedia' ? 'selected' : '' }}>🟢 Hanya Tersedia (Default)</option>
                        <option value="semua" {{ request('status') === 'semua' ? 'selected' : '' }}>Semua Status Kamar</option>
                        <option value="terisi" {{ request('status') === 'terisi' ? 'selected' : '' }}>⚪ Kamar Terisi</option>
                        <option value="maintenance" {{ request('status') === 'maintenance' ? 'selected' : '' }}>🟡 Dalam Perbaikan</option>
                    </select>
                </div>

                {{-- 5. Tombol Aksi --}}
                <div class="col-12 col-md-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-sliders me-1"></i> Terapkan
                    </button>
                    <a href="{{ route('public.kamar') }}" class="btn btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>

            {{-- Indikator Filter Aktif --}}
            @if($hasFilter)
                <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center gap-2 small" style="border-color: var(--border-subtle) !important;">
                    <span class="fw-semibold text-secondary"><i class="bi bi-funnel-fill me-1"></i> Filter Aktif:</span>
                    @if(request()->filled('q'))
                        <span class="badge bg-white text-dark border px-2.5 py-1.5" style="border-color: var(--border-krem) !important;">
                            Kata Kunci: "{{ request('q') }}"
                        </span>
                    @endif
                    @if(($hargaMin ?? null) !== null)
                        <span class="badge bg-white text-dark border px-2.5 py-1.5" style="border-color: var(--border-krem) !important;">
                            Min: Rp {{ number_format((int) $hargaMin, 0, ',', '.') }}
                        </span>
                    @endif
                    @if(($hargaMax ?? null) !== null)
                        <span class="badge bg-white text-dark border px-2.5 py-1.5" style="border-color: var(--border-krem) !important;">
                            Maks: Rp {{ number_format((int) $hargaMax, 0, ',', '.') }}
                        </span>
                    @endif
                    @if(request()->filled('status') && request('status') !== 'tersedia')
                        <span class="badge bg-white text-dark border px-2.5 py-1.5" style="border-color: var(--border-krem) !important;">
                            Status: {{ ucfirst(request('status')) }}
                        </span>
                    @endif
                    <a href="{{ route('public.kamar') }}" class="text-decoration-none ms-auto small text-danger fw-semibold">
                        <i class="bi bi-x-circle me-1"></i> Hapus Semua Filter
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- Header List Kamar --}}
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-2">
    <div>
        <h3 class="mb-1 fw-bold" style="color: var(--text-dark);">
            @if(request('status') === 'semua')
                Semua Pilihan Kamar Kos
            @elseif(request('status') === 'terisi')
                Kamar Kos Terisi &bull; Kamar Sedang Terisi
            @elseif(request('status') === 'maintenance')
                Kamar Dalam Pemeliharaan &bull; Sedang Dalam Perbaikan
            @else
                Pilihan Kamar Siap Huni
            @endif
        </h3>
        <p class="text-muted mb-0 small">Klik pada kartu kamar untuk melihat galeri foto lengkap, fasilitas detail, atau kirim pengajuan sewa.</p>
    </div>
    @if($kamars->total() > 0)
        <div class="badge bg-white text-muted border px-3 py-2 shadow-xs" style="border-color: var(--border-krem) !important;">
            Menampilkan <strong>{{ $kamars->count() }}</strong> dari <strong>{{ $kamars->total() }}</strong> kamar
        </div>
    @endif
</div>

{{-- Grid Katalog Kamar --}}
<div class="row g-4 mb-5">
    @forelse($kamars as $k)
    <div class="col-12 col-md-6 col-lg-4 col-xl-3">
        <div class="card room-card h-100 border-0 shadow-sm d-flex flex-column overflow-hidden" style="border: 1px solid var(--border-krem) !important; border-radius: 16px;">
            
            {{-- Header Foto Kamar Sungguhan / Showcase --}}
            @include('public.partials.kamar-illustration', ['kamar' => $k])

            {{-- Card Body --}}
            <div class="card-body d-flex flex-column p-4">
                {{-- Judul Kamar & Tipe --}}
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h5 class="fw-bold mb-1">
                            <a href="{{ route('public.kamar.detail', $k->id) }}" class="text-decoration-none text-dark hover-primary">
                                Kamar {{ $k->nomor_kamar }}
                            </a>
                        </h5>
                        <span class="text-muted small">Tipe {{ $k->tipe_kamar }}</span>
                    </div>
                    <div class="text-end">
                        <div class="fs-5 fw-bold" style="color: var(--primary-bata);">
                            Rp {{ number_format($k->harga_per_bulan, 0, ',', '.') }}
                        </div>
                        <span class="text-muted" style="font-size: 0.72rem;">per bulan</span>
                    </div>
                </div>

                {{-- Fasilitas Ringkas --}}
                <div class="my-3 py-2 border-top border-bottom" style="border-color: var(--border-subtle) !important;">
                    @php
                        $fasilitasArray = array_filter(array_map('trim', preg_split('/[,;\n\r]+/', $k->fasilitas ?? '')));
                        $topFasilitas = array_slice($fasilitasArray, 0, 3);
                    @endphp
                    @if(!empty($topFasilitas))
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($topFasilitas as $f)
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.73rem; border-color: var(--border-krem) !important;">
                                    <i class="bi bi-check2 text-success me-1"></i>{{ $f }}
                                </span>
                            @endforeach
                            @if(count($fasilitasArray) > 3)
                                <span class="badge bg-light text-muted border fw-normal" style="font-size: 0.73rem; border-color: var(--border-krem) !important;">
                                    +{{ count($fasilitasArray) - 3 }} lainnya
                                </span>
                            @endif
                        </div>
                    @else
                        <span class="text-muted small fst-italic">Fasilitas standar hunian kos</span>
                    @endif
                </div>

                {{-- Action Buttons --}}
                <div class="mt-auto d-flex gap-2 pt-2">
                    <a href="{{ route('public.kamar.detail', $k->id) }}" class="btn btn-outline-secondary btn-sm flex-fill">
                        <i class="bi bi-info-circle me-1"></i> Lihat Detail
                    </a>
                    
                    @if($k->status_kamar === 'tersedia')
                        <a href="{{ route('public.pengajuan.form', ['kamar' => $k->id]) }}" class="btn btn-primary btn-sm flex-fill">
                            <i class="bi bi-send me-1"></i> Ajukan
                        </a>
                    @else
                        <button class="btn btn-light btn-sm flex-fill text-muted border" disabled>
                            Tidak Tersedia
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card border-0 shadow-sm text-center p-5" style="border: 1px dashed var(--border-krem) !important; border-radius: 16px;">
            <div class="my-3">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center p-3 mb-3" style="width: 64px; height: 64px; background: var(--primary-bata-soft); color: var(--primary-bata);">
                    <i class="bi bi-search fs-3"></i>
                </div>
                <h5 class="fw-bold mb-2">Tidak Ada Kamar yang Sesuai</h5>
                <p class="text-muted small mb-4" style="max-width: 480px; margin-inline: auto;">
                    Kamar dengan kriteria pencarian atau filter yang Anda pilih saat ini tidak ditemukan. Coba ubah rentang harga atau status kamar.
                </p>
                <a href="{{ route('public.kamar') }}" class="btn btn-primary px-4">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Seluruh Filter
                </a>
            </div>
        </div>
    </div>
    @endforelse
</div>

{{-- Pagination --}}
@if($kamars->hasPages())
    <div class="d-flex justify-content-center mb-5">
        {{ $kamars->links('pagination::bootstrap-5') }}
    </div>
@endif

{{-- Galeri Properti & Fasilitas Bersama (Terpisah dari Galeri Unit Kamar) --}}
@php
    $galeriProperti = \App\Helpers\KamarFotoHelper::getGaleriProperti();
    $galeriFasilitas = \App\Helpers\KamarFotoHelper::getGaleriFasilitasBersama();
@endphp
@if(!empty($galeriProperti) || !empty($galeriFasilitas))
<section class="mb-5 pt-3 border-top" style="border-color: var(--border-subtle) !important;">
    @if(!empty($galeriProperti))
        <div class="mb-4">
            <h4 class="fw-bold mb-1" style="color: var(--text-dark);">Dokumentasi Bangunan Properti</h4>
            <p class="text-muted small mb-3">Foto asli bangunan dan area properti Kos Residen.</p>
            <div class="row g-3">
                @foreach($galeriProperti as $gp)
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card border-0 shadow-sm overflow-hidden h-100" style="border-radius: 12px;">
                            <div style="aspect-ratio: 16/10; background-color: #EFECE6;">
                                <img src="{{ $gp['url'] }}" alt="{{ $gp['judul'] }}" class="w-100 h-100 object-fit-cover" loading="lazy">
                            </div>
                            <div class="card-body p-2 px-3">
                                <div class="small fw-semibold text-dark text-truncate">{{ $gp['judul'] }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $gp['badge'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(!empty($galeriFasilitas))
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--text-dark);">Fasilitas Umum Bersama</h4>
            <p class="text-muted small mb-3">Dokumentasi area bersama yang dapat digunakan penghuni (terpisah dari unit kamar).</p>
            <div class="row g-3">
                @foreach($galeriFasilitas as $gf)
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card border-0 shadow-sm overflow-hidden h-100" style="border-radius: 12px;">
                            <div style="aspect-ratio: 16/10; background-color: #EFECE6;">
                                <img src="{{ $gf['url'] }}" alt="{{ $gf['judul'] }}" class="w-100 h-100 object-fit-cover" loading="lazy">
                            </div>
                            <div class="card-body p-2 px-3">
                                <div class="small fw-semibold text-dark text-truncate">{{ $gf['judul'] }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $gf['kategori'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endif

{{-- Cara Mengajukan Sewa --}}
@php
    $langkahSewa = [
        [
            'nomor' => '01',
            'judul' => 'Pilih Kamar',
            'ikon'  => 'bi-grid-1x2',
            'teks'  => 'Lihat kamar yang tersedia beserta detail fasilitas dan harganya.',
        ],
        [
            'nomor' => '02',
            'judul' => 'Ajukan Sewa',
            'ikon'  => 'bi-pencil-square',
            'teks'  => 'Lengkapi formulir pengajuan sewa sesuai informasi yang diminta.',
        ],
        [
            'nomor' => '03',
            'judul' => 'Lacak Pengajuan',
            'ikon'  => 'bi-search',
            'teks'  => 'Gunakan kode pengajuan untuk memeriksa perkembangan dan status permohonan.',
        ],
    ];
@endphp
<section class="mb-5 pt-4 border-top" style="border-color: var(--border-subtle) !important;">
    <div class="card border-0 shadow-sm p-4 p-lg-5" style="border-radius: 16px; background-color: #FFFFFF; border: 1px solid var(--border-krem) !important;">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--text-dark);">Cara Mengajukan Sewa</h4>
                <p class="text-muted small mb-0">Temukan kamar yang sesuai dan ajukan permohonan sewa dengan mudah melalui Kos Residen.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('public.kamar') }}" class="btn btn-primary btn-sm px-3 py-2 fw-semibold">
                    <i class="bi bi-grid me-1"></i> Lihat Kamar
                </a>
                <a href="{{ route('public.pengajuan.lacak') }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold">
                    <i class="bi bi-search me-1"></i> Lacak Pengajuan
                </a>
            </div>
        </div>

        <div class="row g-3 g-lg-4">
            @foreach($langkahSewa as $langkah)
                <div class="col-12 col-lg-4">
                    <div class="h-100 p-4 rounded-4" style="background-color: #FBF9F5; border: 1px solid var(--border-krem);">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="badge fw-bold px-2 py-1" style="background-color: rgba(184, 80, 66, 0.12); color: #B85042; font-size: 0.78rem;">
                                {{ $langkah['nomor'] }}
                            </span>
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background-color: #FFFFFF; color: #B85042; border: 1px solid var(--border-krem);">
                                <i class="bi {{ $langkah['ikon'] }}"></i>
                            </div>
                        </div>
                        <h6 class="fw-bold mb-2" style="color: var(--text-dark);">{{ $langkah['nomor'] }} &mdash; {{ $langkah['judul'] }}</h6>
                        <p class="text-muted small mb-0">{{ $langkah['teks'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

@endsection
