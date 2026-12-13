@extends('layouts.main')
@section('title', 'Laporan Keuangan Laba-Rugi')
@section('content')
<style>
@media print {
    .no-print { display: none !important; }
    body { font-size: 12px; }
    .card { border: none !important; box-shadow: none !important; }
    .table { width: 100% !important; border-collapse: collapse !important; }
    .table th, .table td { border: 1px solid #dee2e6 !important; padding: 4px 8px !important; }
}
</style>

<!-- Header & Navigasi Layar -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-2 no-print">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i>Pembukuan Kas
            </span>
        </div>
        <h3 class="fw-bold mb-1" style="color: #2D3748;">Laporan Keuangan Laba-Rugi Kos</h3>
        <p class="text-muted small mb-0">Pembukuan resmi arus kas masuk (sewa &amp; listrik terealisasi) dan arus kas keluar operasional.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-outline-dark btn-sm px-3" style="border-radius: 8px;">
            <i class="bi bi-printer me-1"></i>Cetak Laporan
        </button>
        <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm px-3" style="border-radius: 8px;">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
    </div>
</div>

<!-- Header Cetak Resmi (Hanya saat dicetak) -->
<div class="d-none d-print-block mb-4 text-center border-bottom pb-3">
    <div class="small fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 1px;">Kos Residen</div>
    <h4 class="mb-1 fw-bold text-uppercase" style="letter-spacing: 0.5px;">Laporan Keuangan &amp; Laba-Rugi Kos</h4>
    <div class="small text-muted">
        Periode Pembukuan: <strong>{{ $bulan === 'semua' ? 'Tahun ' . $tahun : $namaBulan[$bulan] . ' ' . $tahun }}</strong> &bull;
        Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->nama }}
    </div>
</div>

<!-- Filter Periode (Layar Saja) -->
<div class="card shadow-sm border-0 mb-4 no-print" style="background-color: var(--cream); border-radius: 12px; border: 1px solid var(--border-color) !important;">
    <div class="card-body py-3 px-4">
        <form method="GET" action="{{ route('pemilik.laporan') }}" class="row g-2 align-items-center">
            <div class="col-12 col-sm-auto d-flex align-items-center gap-2">
                <i class="bi bi-funnel-fill text-muted"></i>
                <span class="fw-semibold text-secondary small">Filter Periode:</span>
            </div>
            <div class="col-6 col-sm-auto">
                <select name="bulan" class="form-select form-select-sm" style="border-radius: 6px;">
                    <option value="semua" {{ $bulan === 'semua' ? 'selected' : '' }}>-- Semua Bulan (Tahunan) --</option>
                    @foreach($namaBulan as $num => $nama)
                        <option value="{{ $num }}" {{ (string)$bulan === (string)$num ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-auto">
                <select name="tahun" class="form-select form-select-sm" style="border-radius: 6px;">
                    @for($y = date('Y') + 1; $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ (int)$tahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-12 col-sm-auto">
                <button type="submit" class="btn text-white btn-sm w-100 w-sm-auto px-3" style="background-color: var(--brand); border-radius: 6px;">
                    <i class="bi bi-search me-1"></i>Tampilkan
                </button>
            </div>
            <div class="col-12 col-sm-auto ms-sm-auto text-end">
                <span class="badge" style="background-color: #E2E8F0; color: #4A5568; font-size: 0.8rem; padding: 6px 10px;">
                    <i class="bi bi-calendar3 me-1"></i>Periode: {{ $bulan === 'semua' ? 'Tahun ' . $tahun : $namaBulan[$bulan] . ' ' . $tahun }}
                </span>
            </div>
        </form>
    </div>
</div>

@if($listrikTanpaTanggalCount > 0)
<div class="alert alert-warning d-flex align-items-center mb-4 py-2 border-0 shadow-none" role="alert" style="background-color: #FEF3C7; color: #92400E; border-radius: 10px;">
    <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
    <div>
        <strong>Catatan Data Historis:</strong> Terdapat {{ $listrikTanpaTanggalCount }} tagihan listrik berstatus lunas (total Rp {{ number_format($listrikTanpaTanggalNominal, 0, ',', '.') }}) yang tidak memiliki tanggal bayar tercatat. Sesuai prinsip kas terealisasi, tagihan tanpa tanggal bayar tidak dimasukkan ke dalam perhitungan periode tertentu.
    </div>
</div>
@endif

<!-- Ringkasan Eksekutif Keuangan -->
<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center gap-2" style="border-bottom: 1px solid var(--border-color);">
        <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
            <i class="bi bi-cash-stack"></i>
        </div>
        <div>
            <h5 class="mb-0 fw-bold text-dark">Ringkasan Arus Kas Masuk &amp; Keluar</h5>
            <small class="text-muted">Ikhtisar laba / rugi bersih operasional pada periode terpilih</small>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <tbody>
                    <tr style="background-color: var(--cream);">
                        <th colspan="2" class="fw-bold ps-4 text-dark">A. Pemasukan Kas (Terealisasi)</th>
                        <th class="text-end pe-4" style="width: 240px;">Jumlah</th>
                    </tr>
                    <tr>
                        <td style="width: 50px;" class="text-center text-muted">1</td>
                        <td>Pemasukan Pembayaran Sewa Kamar <span class="text-muted small">(Status: Diterima)</span></td>
                        <td class="text-end pe-4 fw-bold text-nowrap" style="color: #059669;">Rp {{ number_format($totalSewa, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-center text-muted">2</td>
                        <td>Pemasukan Pembayaran Tagihan Listrik <span class="text-muted small">(Status: Lunas)</span></td>
                        <td class="text-end pe-4 fw-bold text-nowrap" style="color: #0284C7;">Rp {{ number_format($totalListrik, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="fw-bold" style="background-color: #F8FAFC;">
                        <td colspan="2" class="text-end ps-4">Total Pemasukan Kas (A):</td>
                        <td class="text-end pe-4 text-success fs-6 text-nowrap">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</td>
                    </tr>

                    <tr style="background-color: var(--cream);">
                        <th colspan="2" class="fw-bold ps-4 text-dark">B. Pengeluaran Operasional</th>
                        <th class="text-end pe-4">Jumlah</th>
                    </tr>
                    <tr>
                        <td class="text-center text-muted">1</td>
                        <td>Total Biaya Operasional, Perawatan &amp; Fasilitas Kos</td>
                        <td class="text-end pe-4 fw-bold text-nowrap" style="color: var(--brand);">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="fw-bold" style="background-color: #F8FAFC;">
                        <td colspan="2" class="text-end ps-4">Total Pengeluaran Kas (B):</td>
                        <td class="text-end pe-4 text-danger fs-6 text-nowrap">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</td>
                    </tr>

                    <tr class="fw-bold {{ $labaRugi >= 0 ? 'table-success' : 'table-danger' }}">
                        <td colspan="2" class="fs-6 text-end ps-4">
                            LABA / RUGI BERSIH (A &minus; B):
                            <span class="badge {{ $labaRugi >= 0 ? 'bg-success' : 'bg-danger' }} ms-2" style="font-size: 0.78rem;">
                                {{ $labaRugi >= 0 ? 'SURPLUS' : 'DEFISIT' }}
                            </span>
                        </td>
                        <td class="text-end pe-4 fs-5 text-nowrap {{ $labaRugi >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $labaRugi < 0 ? '-' : '' }}Rp {{ number_format(abs($labaRugi), 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Rincian Transaksi Pemasukan Sewa -->
<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: #D1FAE5; color: #059669;">
                <i class="bi bi-wallet2"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Rincian Pemasukan Sewa Kamar</h5>
                <small class="text-muted">Transaksi sewa kamar terverifikasi pada periode ini</small>
            </div>
        </div>
        <span class="badge bg-success px-3 py-2" style="border-radius: 6px;">{{ count($daftarSewa) }} Transaksi</span>
    </div>
    <div class="card-body p-0">
        @if($daftarSewa->isEmpty())
            <div class="d-flex align-items-center gap-3 py-3 px-4 text-muted">
                <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #D1FAE5; color: #059669;">
                    <i class="bi bi-wallet2"></i>
                </span>
                <span class="small">Tidak ada pemasukan sewa pada periode ini.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4" style="width: 40px;">#</th>
                            <th>Tgl Bayar</th>
                            <th>Kamar &amp; Penghuni</th>
                            <th>Periode Sewa</th>
                            <th class="text-end">Nominal</th>
                            <th class="pe-4">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarSewa as $s)
                        <tr>
                            <td class="ps-4">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($s->tanggal_bayar)->format('d M Y') }}</div>
                            </td>
                            <td>
                                <strong>Kamar {{ $s->sewa->kamar->nomor_kamar ?? '-' }}</strong>
                                <br><small class="text-muted">{{ $s->sewa->penghuni->nama_lengkap ?? $s->sewa->penghuni->user->nama ?? '-' }}</small>
                            </td>
                            <td>
                                <small class="text-muted">
                                    {{ \Carbon\Carbon::parse($s->periode_mulai)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($s->periode_selesai)->format('d M Y') }}
                                </small>
                            </td>
                            <td class="text-end fw-bold text-nowrap" style="color: #059669;">Rp {{ number_format($s->nominal, 0, ',', '.') }}</td>
                            <td class="pe-4">
                                @include('partials.berkas', ['path' => $s->bukti_transfer, 'url' => $s->bukti_transfer ? route('berkas.bukti-sewa', $s->id) : null])
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Rincian Transaksi Pemasukan Listrik -->
<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: #E0F2FE; color: #0284C7;">
                <i class="bi bi-lightning-charge-fill"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Rincian Pemasukan Tagihan Listrik (Lunas)</h5>
                <small class="text-muted">Tagihan pemakaian listrik yang telah lunas</small>
            </div>
        </div>
        <span class="badge bg-info text-dark px-3 py-2" style="border-radius: 6px;">{{ count($daftarListrik) }} Tagihan</span>
    </div>
    <div class="card-body p-0">
        @if($daftarListrik->isEmpty())
            <div class="d-flex align-items-center gap-3 py-3 px-4 text-muted">
                <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #E0F2FE; color: #0284C7;">
                    <i class="bi bi-lightning-charge-fill"></i>
                </span>
                <span class="small">Tidak ada pemasukan listrik pada periode ini.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4" style="width: 40px;">#</th>
                            <th>Tgl Bayar</th>
                            <th>Kamar &amp; Penghuni</th>
                            <th>Bulan Tagihan</th>
                            <th class="text-end">Nominal</th>
                            <th class="pe-4">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarListrik as $tl)
                        <tr>
                            <td class="ps-4">{{ $loop->iteration }}</td>
                            <td>{{ $tl->tanggal_bayar ? \Carbon\Carbon::parse($tl->tanggal_bayar)->format('d M Y') : '-' }}</td>
                            <td>
                                <strong>Kamar {{ $tl->sewa->kamar->nomor_kamar ?? '-' }}</strong>
                                <br><small class="text-muted">{{ $tl->sewa->penghuni->nama_lengkap ?? $tl->sewa->penghuni->user->nama ?? '-' }}</small>
                            </td>
                            <td>{{ $namaBulan[$tl->bulan] ?? 'Bulan ' . $tl->bulan }} {{ $tl->tahun }}</td>
                            <td class="text-end fw-bold text-dark text-nowrap">Rp {{ number_format($tl->nominal_tagihan, 0, ',', '.') }}</td>
                            <td class="pe-4">
                                @include('partials.berkas', ['path' => $tl->bukti_transfer, 'url' => $tl->bukti_transfer ? route('berkas.bukti-listrik', $tl->id) : null])
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Rincian Transaksi Pengeluaran Kos -->
<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                <i class="bi bi-journal-minus"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Rincian Pengeluaran Operasional Kos</h5>
                <small class="text-muted">Biaya operasional, pemeliharaan fisik, dan utilitas kos</small>
            </div>
        </div>
        <span class="badge bg-danger px-3 py-2" style="border-radius: 6px;">{{ count($daftarPengeluaran) }} Pengeluaran</span>
    </div>
    <div class="card-body p-0">
        @if($daftarPengeluaran->isEmpty())
            <div class="d-flex align-items-center gap-3 py-3 px-4 text-muted">
                <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--brand-subtle); color: var(--brand);">
                    <i class="bi bi-journal-minus"></i>
                </span>
                <span class="small">Tidak ada pengeluaran pada periode ini.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4" style="width: 40px;">#</th>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Dicatat Oleh</th>
                            <th class="text-end pe-4">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarPengeluaran as $p)
                        <tr>
                            <td class="ps-4">{{ $loop->iteration }}</td>
                            <td>{{ \Carbon\Carbon::parse($p->tanggal)->format('d M Y') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $p->kategori }}</span></td>
                            <td>{{ $p->keterangan ?: '-' }}</td>
                            <td><small class="text-muted">{{ $p->user->nama ?? '-' }}</small></td>
                            <td class="text-end pe-4 fw-bold text-nowrap" style="color: var(--brand);">Rp {{ number_format($p->nominal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Blok Pengesahan / Tanda Tangan Cetak (Hanya Tampil Saat Cetak) -->
<div class="d-none d-print-block mt-5 pt-3" style="page-break-inside: avoid;">
    <div class="row text-center">
        <div class="col-6">
            <div class="mb-1 text-muted small">Diperiksa Oleh,</div>
            <div class="fw-bold mb-5">Pemeriksa</div>
            <div class="text-muted small">_________________________</div>
            <div class="text-muted small">Tanggal: ..............................</div>
        </div>
        <div class="col-6">
            <div class="mb-1 text-muted small">Mengetahui &amp; Menyetujui,</div>
            <div class="fw-bold mb-5">Pemilik Kos</div>
            <div class="text-muted small">_________________________</div>
            <div class="text-muted small">Tanggal: ..............................</div>
        </div>
    </div>
</div>
@endsection
