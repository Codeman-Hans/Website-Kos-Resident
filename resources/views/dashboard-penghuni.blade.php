@extends('layouts.main')
@section('title', 'Dashboard Penghuni')
@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $fotoKamar = null;
    $nextCycle = null;
    if ($sewa) {
        $fotoKamar = \App\Helpers\KamarFotoHelper::resolveFoto($sewa->kamar);
        try {
            $nextCycle = app(\App\Services\SiklusSewaService::class)->suggestNextCycle($sewa);
        } catch (\Throwable $e) {
            $nextCycle = null;
        }
    }
@endphp

<!-- Header Sambutan -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                <i class="bi bi-person-check-fill me-1"></i>Portal Penghuni
            </span>
        </div>
        <h3 class="fw-bold mb-1" style="color: #2D3748;">Selamat Datang, {{ auth()->user()->nama }}</h3>
        <p class="text-muted small mb-0">Pantau status sewa kamar, tagihan listrik, serta riwayat pembayaran Anda dengan mudah.</p>
    </div>
</div>

@if(!$penghuni)
    <!-- Profil Belum Terdaftar -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
        <div class="card-body text-center py-5">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; background-color: var(--brand-subtle); color: var(--brand); font-size: 2rem;">
                <i class="bi bi-person-exclamation"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Biodata Penghuni Belum Terdaftar</h5>
            <p class="text-muted small mb-0 mx-auto" style="max-width: 500px;">
                Profil penghuni Anda belum terdata lengkap di sistem. Silakan hubungi staf pengelola atau admin kos untuk melengkapi biodata dan mengaktifkan kamar Anda.
            </p>
        </div>
    </div>
@elseif(!$sewa)
    <!-- Kontrak Belum Aktif -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
        <div class="card-body text-center py-5">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; background-color: var(--brand-subtle); color: var(--brand); font-size: 2rem;">
                <i class="bi bi-door-closed"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Belum Ada Kontrak Sewa Aktif</h5>
            <p class="text-muted small mb-0 mx-auto" style="max-width: 520px;">
                Akun Anda belum memiliki kontrak sewa kamar yang aktif. Jika pengajuan sewa Anda baru saja disetujui, silakan tunggu staf admin menerbitkan kontrak sewa Anda.
            </p>
        </div>
    </div>
@else
    <!-- Kartu Informasi Kamar Aktif -->
    <div class="card shadow-sm border-0 mb-4 overflow-hidden" style="border-radius: 14px; border-left: 5px solid var(--brand) !important;">
        <div class="card-body p-3 p-md-4">
            <div class="row g-3 g-lg-4 align-items-center">
                <!-- Foto Thumbnail Kamar -->
                <div class="col-12 col-sm-4 col-md-3 col-lg-2">
                    <div class="position-relative rounded-3 overflow-hidden shadow-sm mx-auto" style="aspect-ratio: 4/3; max-width: 220px; background-color: #FBF9F5;">
                        @if($fotoKamar['has_foto'] ?? false)
                            <img src="{{ $fotoKamar['url'] }}" alt="Kamar {{ $sewa->kamar->nomor_kamar }}" class="w-100 h-100 object-fit-cover">
                            <span class="position-absolute bottom-0 start-0 end-0 py-1 text-center text-white" style="background: rgba(0,0,0,0.58); font-size: 0.68rem; font-weight: 500;">
                                {{ $fotoKamar['label'] }}
                            </span>
                        @else
                            @include('partials.kamar-placeholder', ['compact' => true])
                        @endif
                    </div>
                </div>

                <!-- Info Kamar & Kontrak -->
                <div class="col-12 col-sm-8 col-md-9 col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600;">
                            Kamar Aktif Anda
                        </span>
                        <span class="badge bg-light text-dark border" style="font-size: 0.75rem;">
                            {{ $sewa->kamar->tipe_kamar }}
                        </span>
                        <span class="badge bg-success" style="font-size: 0.75rem;">
                            <i class="bi bi-check-circle me-1"></i>Sewa Aktif
                        </span>
                    </div>

                    <h4 class="card-title text-dark fw-bold mb-3">
                        Kamar {{ $sewa->kamar->nomor_kamar }}
                    </h4>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-4">
                            <div class="p-2 rounded-3 h-100" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-tag-fill me-1" style="color: var(--brand);"></i>Tarif Sewa</div>
                                <div class="fw-bold text-dark small">Rp {{ number_format($sewa->harga_sewa, 0, ',', '.') }} <span class="fw-normal text-muted">/ {{ ucfirst($sewa->pola_bayar) }}</span></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4">
                            <div class="p-2 rounded-3 h-100" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-calendar-check me-1 text-primary"></i>Mulai Sewa</div>
                                <div class="fw-bold text-dark small">{{ \Carbon\Carbon::parse($sewa->tanggal_mulai)->format('d M Y') }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4">
                            <div class="p-2 rounded-3 h-100" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                                <div class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-calendar-x me-1 text-danger"></i>Berakhir</div>
                                <div class="fw-bold text-dark small">{{ $sewa->tanggal_selesai ? \Carbon\Carbon::parse($sewa->tanggal_selesai)->format('d M Y') : 'Tanpa Batas' }}</div>
                            </div>
                        </div>
                    </div>

                    @if($sewa->kamar->fasilitas)
                        @php
                            $fasilitasChips = collect(preg_split('/[,;\n]+/', (string) $sewa->kamar->fasilitas))
                                ->map(fn ($item) => trim($item))
                                ->filter()
                                ->values();
                        @endphp
                        @if($fasilitasChips->isNotEmpty())
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <span class="text-muted small me-1"><i class="bi bi-stars text-warning me-1"></i>Fasilitas:</span>
                                @foreach($fasilitasChips->take(4) as $chip)
                                    <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.74rem; padding: 0.3em 0.55em;">{{ Str::limit($chip, 22) }}</span>
                                @endforeach
                                @if($fasilitasChips->count() > 4)
                                    <button type="button"
                                        class="badge border-0 fw-semibold"
                                        style="background-color: var(--brand-subtle); color: var(--brand); font-size: 0.74rem; padding: 0.3em 0.55em; cursor: pointer;"
                                        data-bs-toggle="popover"
                                        data-bs-trigger="focus"
                                        data-bs-placement="top"
                                        title="Fasilitas Kamar {{ $sewa->kamar->nomor_kamar }}"
                                        data-bs-content="{{ $sewa->kamar->fasilitas }}">
                                        +{{ $fasilitasChips->count() - 4 }} lainnya
                                    </button>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>

                <!-- Status Pembayaran / Siklus Terdekat & Quick Action -->
                <div class="col-12 col-lg-3">
                    <div class="p-3 rounded-3" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                        <div class="text-muted small mb-1" style="font-size: 0.76rem;">Status Siklus Berikutnya</div>
                        @if($nextCycle)
                            <div class="fw-bold text-dark small mb-2">
                                {{ \Carbon\Carbon::parse($nextCycle['periode_mulai'])->format('d M') }} &ndash; {{ \Carbon\Carbon::parse($nextCycle['periode_selesai'])->format('d M Y') }}
                            </div>
                            <div class="mb-3">
                                @if($nextCycle['status'] === \App\Services\SiklusSewaService::STATUS_JATUH_TEMPO_HARI_INI)
                                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Jatuh Tempo Hari Ini</span>
                                @elseif(str_starts_with($nextCycle['status'], \App\Services\SiklusSewaService::STATUS_MENUNGGAK))
                                    <span class="badge bg-danger"><i class="bi bi-exclamation-circle me-1"></i>{{ $nextCycle['status'] }}</span>
                                @else
                                    <span class="badge bg-info text-dark">{{ $nextCycle['status'] }}</span>
                                @endif
                            </div>
                        @else
                            <div class="mb-3">
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Semua Siklus Lunas</span>
                            </div>
                        @endif
                        <a href="{{ route('portal.pembayaran.create') }}" class="btn btn-sm w-100 text-white shadow-sm" style="background-color: var(--brand); font-weight: 600; border-radius: 8px;">
                            <i class="bi bi-upload me-1"></i>Bayar Sewa Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigasi Tab / Section Penghuni -->
    <div class="row g-4">
        <!-- Kolom Kiri: Riwayat Pembayaran Sewa & Tagihan Listrik -->
        <div class="col-lg-12">
            <!-- 1. Riwayat Pembayaran Sewa -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2" style="border-bottom: 1px solid var(--border-color);">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Riwayat Pembayaran Sewa</h5>
                            <small class="text-muted">Daftar bukti pembayaran sewa kamar yang telah Anda ajukan</small>
                        </div>
                    </div>
                    <a href="{{ route('portal.pembayaran.create') }}" class="btn btn-sm text-white" style="background-color: var(--brand); border-radius: 8px;">
                        <i class="bi bi-upload me-1"></i>Unggah Bukti Bayar Sewa
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($pembayaran->isEmpty())
                        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3 py-4 px-4">
                            <div class="d-flex align-items-center gap-3 text-center text-sm-start flex-column flex-sm-row">
                                <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: var(--brand-subtle); color: var(--brand); font-size: 1.2rem;">
                                    <i class="bi bi-credit-card"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-1">Belum Ada Riwayat Pembayaran</h6>
                                    <p class="small text-muted mb-0">Bukti transfer sewa yang Anda unggah akan dipantau status verifikasinya di sini.</p>
                                </div>
                            </div>
                            <a href="{{ route('portal.pembayaran.create') }}" class="btn btn-sm text-white text-nowrap px-3" style="background-color: var(--brand); border-radius: 8px;">
                                <i class="bi bi-upload me-1"></i>Unggah Bukti
                            </a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <tr>
                                        <th class="ps-4">Tgl Bayar</th>
                                        <th>Periode Sewa</th>
                                        <th>Nominal</th>
                                        <th>Bukti Transfer</th>
                                        <th>Status Verifikasi</th>
                                        <th class="pe-4">Catatan Admin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pembayaran as $p)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($p->tanggal_bayar)->format('d M Y') }}</div>
                                            <small class="text-muted">{{ \Carbon\Carbon::parse($p->tanggal_bayar)->diffForHumans() }}</small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($p->periode_mulai)->format('d M Y') }}</div>
                                            <small class="text-muted">s/d {{ \Carbon\Carbon::parse($p->periode_selesai)->format('d M Y') }}</small>
                                        </td>
                                        <td>
                                            <strong style="color: var(--brand);">Rp {{ number_format($p->nominal, 0, ',', '.') }}</strong>
                                        </td>
                                        <td>
                                            @include('partials.berkas', ['path' => $p->bukti_transfer, 'url' => $p->bukti_transfer ? route('berkas.bukti-sewa', $p->id) : null])
                                        </td>
                                        <td>
                                            @if($p->status_verifikasi === 'diterima')
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Diterima</span>
                                            @elseif($p->status_verifikasi === 'ditolak')
                                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                            @else
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Verifikasi</span>
                                            @endif
                                        </td>
                                        <td class="pe-4">
                                            @if($p->catatan_admin)
                                                <div class="p-2 rounded bg-light border border-danger-subtle small text-danger">
                                                    <i class="bi bi-info-circle me-1"></i>{{ $p->catatan_admin }}
                                                </div>
                                                @if($p->status_verifikasi === 'ditolak')
                                                    <div class="mt-2">
                                                        <a href="{{ route('portal.pembayaran.create') }}" class="btn btn-outline-danger btn-sm py-1 px-2" style="font-size: 0.75rem;">
                                                            <i class="bi bi-arrow-repeat me-1"></i>Ajukan Ulang Pembayaran
                                                        </a>
                                                    </div>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 2. Tagihan Listrik -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2" style="border-bottom: 1px solid var(--border-color);">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle p-2 d-inline-flex" style="background-color: #FEF3C7; color: #D97706;">
                            <i class="bi bi-lightning-charge-fill"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Tagihan Listrik Bulanan</h5>
                            <small class="text-muted">Pembayaran pemakaian listrik bulanan kamar Anda</small>
                        </div>
                    </div>

                    <!-- Transfer Instruction Panel Toggle (Listrik) -->
                    <div>
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#transferInfoListrik" aria-expanded="false" aria-controls="transferInfoListrik" style="border-radius: 8px;">
                            <i class="bi bi-info-circle me-1"></i>Instruksi Transfer Listrik
                        </button>
                    </div>
                </div>

                <!-- Transfer Info Collapse -->
                <div class="collapse" id="transferInfoListrik">
                    <div class="p-3 m-3 rounded-3" style="background-color: var(--cream); border: 1px dashed var(--border-color);">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-bank fs-5 text-primary mt-1"></i>
                            <div>
                                <h6 class="fw-bold text-dark mb-2">Rekening Tujuan Pembayaran Listrik</h6>
                                @if (config('payment.bank_name') && config('payment.account_number') && config('payment.account_holder'))
                                    <p class="mb-1"><strong>Bank:</strong> {{ config('payment.bank_name') }}</p>
                                    <p class="mb-1"><strong>No. Rekening:</strong> {{ config('payment.account_number') }}</p>
                                    <p class="mb-2"><strong>Atas Nama:</strong> {{ config('payment.account_holder') }}</p>
                                    <p class="small text-muted mb-0">Silakan transfer sesuai nominal tagihan listrik yang tertera pada tabel di atas, kemudian unggah bukti transfer.</p>
                                @else
                                    <p class="text-muted mb-0">Informasi pembayaran belum tersedia. Hubungi admin untuk detail.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    @if($tagihan->isEmpty())
                        <div class="d-flex align-items-center gap-3 py-4 px-4">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #FEF3C7; color: #D97706; font-size: 1.2rem;">
                                <i class="bi bi-lightning-charge"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-1">Belum Ada Tagihan Listrik</h6>
                                <p class="small text-muted mb-0">Tagihan pemakaian listrik bulanan yang diterbitkan admin akan muncul di sini.</p>
                            </div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <tr>
                                        <th class="ps-4">Periode</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                        <th>Bukti</th>
                                        <th class="pe-4" style="min-width: 260px;">Aksi Pembayaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tagihan as $t)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $namaBulan[$t->bulan] ?? 'Bulan ' . $t->bulan }} {{ $t->tahun }}</div>
                                            @if($t->meteran_awal !== null && $t->meteran_akhir !== null)
                                                <small class="text-muted">Meter: {{ $t->meteran_awal }} &rarr; {{ $t->meteran_akhir }} ({{ $t->meteran_akhir - $t->meteran_awal }} kWh)</small>
                                            @endif
                                        </td>
                                        <td>
                                            <strong style="color: var(--brand);">Rp {{ number_format($t->nominal_tagihan, 0, ',', '.') }}</strong>
                                        </td>
                                        <td>
                                            @if($t->status_tagihan === 'lunas')
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Lunas</span>
                                            @elseif($t->status_tagihan === 'menunggu_verifikasi')
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Verifikasi</span>
                                            @elseif($t->status_tagihan === 'ditolak')
                                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                                @if($t->catatan_admin)
                                                    <div class="small text-danger mt-1 p-1 rounded bg-light border border-danger-subtle">Alasan: {{ $t->catatan_admin }}</div>
                                                @endif
                                            @else
                                                <span class="badge bg-secondary"><i class="bi bi-dash-circle me-1"></i>Belum Bayar</span>
                                            @endif
                                        </td>
                                        <td>
                                            @include('partials.berkas', ['path' => $t->bukti_transfer, 'url' => $t->bukti_transfer ? route('berkas.bukti-listrik', $t->id) : null])
                                        </td>
                                        <td class="pe-4">
                                            @if(in_array($t->status_tagihan, ['belum_bayar', 'ditolak'], true))
                                                <form action="{{ route('portal.tagihan.bayar', $t->id) }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2 align-items-stretch align-items-sm-center">
                                                    @csrf
                                                    <input type="file" name="bukti_transfer" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required style="border-radius: 6px;">
                                                    <button type="submit" class="btn btn-sm text-nowrap text-white" style="background-color: var(--brand); border-radius: 6px;">
                                                        <i class="bi bi-upload me-1"></i>{{ $t->status_tagihan === 'ditolak' ? 'Unggah Ulang' : 'Unggah Bukti' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small"><i class="bi bi-dash"></i> Tidak ada aksi</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 3. Komplain Fasilitas -->
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2" style="border-bottom: 1px solid var(--border-color);">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle p-2 d-inline-flex" style="background-color: #FEE2E2; color: #DC2626;">
                            <i class="bi bi-tools"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Komplain Fasilitas</h5>
                            <small class="text-muted">Pantau status penanganan laporan kerusakan fasilitas kos</small>
                        </div>
                    </div>
                    <a href="{{ route('portal.komplain.create') }}" class="btn btn-sm btn-outline-danger" style="border-radius: 8px;">
                        <i class="bi bi-plus-lg me-1"></i>Lapor Komplain Fasilitas
                    </a>
                </div>
                <div class="card-body p-0">
                    @if($komplain->isEmpty())
                        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3 py-4 px-4">
                            <div class="d-flex align-items-center gap-3 text-center text-sm-start flex-column flex-sm-row">
                                <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #FEE2E2; color: #DC2626; font-size: 1.2rem;">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-1">Belum Ada Laporan Komplain</h6>
                                    <p class="small text-muted mb-0">Jika ada kendala fasilitas kamar, sampaikan laporan Anda agar segera ditangani.</p>
                                </div>
                            </div>
                            <a href="{{ route('portal.komplain.create') }}" class="btn btn-sm btn-outline-danger text-nowrap px-3" style="border-radius: 8px;">
                                <i class="bi bi-plus-lg me-1"></i>Buat Laporan
                            </a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <tr>
                                        <th class="ps-4">Tanggal Lapor</th>
                                        <th>Deskripsi Masalah</th>
                                        <th>Foto Bukti</th>
                                        <th class="pe-4">Status Penanganan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($komplain as $k)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($k->tanggal_lapor)->format('d M Y') }}</div>
                                            <small class="text-muted">{{ \Carbon\Carbon::parse($k->tanggal_lapor)->diffForHumans() }}</small>
                                        </td>
                                        <td>
                                            <div class="text-dark">{{ $k->deskripsi_masalah }}</div>
                                            @if($k->catatan_penanganan)
                                                <div class="small text-muted mt-1 p-2 rounded bg-light border">
                                                    <i class="bi bi-chat-left-dots me-1 text-primary"></i><strong>Tanggapan Admin:</strong> {{ $k->catatan_penanganan }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @include('partials.berkas', ['path' => $k->foto_bukti, 'url' => $k->foto_bukti ? route('berkas.foto-komplain', $k->id) : null])
                                        </td>
                                        <td class="pe-4">
                                            @if($k->status_penanganan === 'selesai')
                                                <span class="badge bg-success"><i class="bi bi-check-all me-1"></i>Selesai</span>
                                            @elseif($k->status_penanganan === 'diproses')
                                                <span class="badge bg-info text-dark"><i class="bi bi-gear-wide-connected me-1"></i>Diproses</span>
                                            @else
                                                <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Dilaporkan</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
        new bootstrap.Popover(el);
    });
});
</script>
@endpush
