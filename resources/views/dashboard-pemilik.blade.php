@extends('layouts.main')
@section('title', 'Dashboard Pemilik Kos')
@section('content')
<!-- Header Sambutan Eksekutif -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600; font-size: 0.75rem;">
                <i class="bi bi-briefcase-fill me-1"></i>Portal Pemilik
            </span>
        </div>
        <h3 class="fw-bold mb-1" style="color: #2D3748;">Dashboard Pemilik Kos</h3>
        <p class="text-muted small mb-0">Ringkasan eksekutif keuangan, arus kas terealisasi, tingkat okupansi, dan operasional bisnis kos.</p>
    </div>
</div>

<!-- Filter Periode Keuangan (Responsif Mobile & Desktop) -->
<div class="card shadow-sm border-0 mb-4" style="background-color: var(--cream); border-radius: 12px; border: 1px solid var(--border-color) !important;">
    <div class="card-body py-3 px-4">
        <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-center">
            <div class="col-12 col-sm-auto d-flex align-items-center gap-2">
                <i class="bi bi-funnel-fill text-muted"></i>
                <span class="fw-semibold text-secondary small">Filter Periode:</span>
            </div>
            <div class="col-6 col-sm-auto">
                <select name="bulan" class="form-select form-select-sm" style="border-radius: 6px;">
                    <option value="semua" {{ $bulan === 'semua' ? 'selected' : '' }}>-- Semua Bulan --</option>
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
                    <i class="bi bi-check-lg me-1"></i>Terapkan
                </button>
            </div>
            <div class="col-12 col-sm-auto ms-sm-auto text-sm-end">
                <span class="badge" style="background-color: #E2E8F0; color: #4A5568; font-size: 0.8rem; padding: 6px 10px;">
                    <i class="bi bi-calendar3 me-1"></i>Periode: {{ $bulan === 'semua' ? 'Tahun ' . $tahun : $namaBulan[$bulan] . ' ' . $tahun }}
                </span>
            </div>
        </form>
    </div>
</div>

<!-- Kartu Metrik Keuangan Utama (4 Kartu Eksekutif) -->
<div class="row g-3 mb-3">
    <!-- Pemasukan Sewa -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px; border-left: 4px solid #059669 !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Pemasukan Sewa</span>
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #D1FAE5; color: #059669;">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
                <div class="fs-4 fw-bold lh-sm mb-1" style="color: #059669;">Rp {{ number_format($totalSewa, 0, ',', '.') }}</div>
                <small class="text-muted">{{ count($daftarSewa) }} transaksi diterima</small>
            </div>
        </div>
    </div>

    <!-- Pemasukan Listrik -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px; border-left: 4px solid #0284C7 !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Pemasukan Listrik</span>
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: #E0F2FE; color: #0284C7;">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </div>
                </div>
                <div class="fs-4 fw-bold lh-sm mb-1 text-dark">Rp {{ number_format($totalListrik, 0, ',', '.') }}</div>
                <small class="text-muted">{{ count($daftarListrik) }} tagihan lunas</small>
            </div>
        </div>
    </div>

    <!-- Total Pengeluaran -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px; border-left: 4px solid var(--brand) !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Total Pengeluaran</span>
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background-color: var(--brand-subtle); color: var(--brand);">
                        <i class="bi bi-arrow-up-right-circle-fill"></i>
                    </div>
                </div>
                <div class="fs-4 fw-bold lh-sm mb-1" style="color: var(--brand);">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
                <small class="text-muted">{{ count($daftarPengeluaran) }} transaksi keluar</small>
            </div>
        </div>
    </div>

    <!-- Laba / Rugi Bersih -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100" style="border-radius: 12px; border-left: 4px solid {{ $labaRugi >= 0 ? '#059669' : '#DC2626' }} !important;">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-semibold">Laba / Rugi Bersih</span>
                    <span class="badge {{ $labaRugi >= 0 ? 'bg-success' : 'bg-danger' }}" style="font-size: 0.72rem;">
                        {{ $labaRugi >= 0 ? 'Surplus' : 'Defisit' }}
                    </span>
                </div>
                <div class="fs-4 fw-bold lh-sm mb-1 {{ $labaRugi >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $labaRugi < 0 ? '-' : '' }}Rp {{ number_format(abs($labaRugi), 0, ',', '.') }}
                </div>
                <small class="text-muted">Total Masuk: Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</small>
            </div>
        </div>
    </div>
</div>

<!-- Kartu Ringkasan Operasional & Okupansi (4 Mini Cards) -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-pie-chart me-1"></i>Tingkat Okupansi</div>
                <h5 class="mb-0 fw-bold text-dark">{{ $persentaseOkupansi }}%</h5>
                <small class="text-muted">{{ $kamarTerisi }} / {{ $totalKamar }} Kamar Terisi</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-people me-1"></i>Penghuni Aktif</div>
                <h5 class="mb-0 fw-bold text-dark">{{ $penghuniAktif }} Orang</h5>
                <small class="text-muted">Kontrak sewa berjalan</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-door-open me-1 text-success"></i>Kamar Tersedia</div>
                <h5 class="mb-0 fw-bold text-success">{{ $kamarTersedia }} Kamar</h5>
                <small class="text-muted">{{ $kamarMaintenance }} maintenance</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 text-center py-2 h-100" style="border-radius: 10px;">
            <div class="card-body py-2">
                <div class="text-muted small mb-1"><i class="bi bi-bell me-1 text-warning"></i>Menunggu Penanganan</div>
                <h5 class="mb-0 fw-bold {{ $verifikasiMenunggu + $komplainAktif > 0 ? 'text-warning' : 'text-muted' }}">
                    {{ $verifikasiMenunggu + $komplainAktif }} Hal
                </h5>
                <small class="text-muted">{{ $verifikasiMenunggu }} verif &bull; {{ $komplainAktif }} komplain</small>
            </div>
        </div>
    </div>
</div>

<!-- Visualisasi Grafik Keuangan & Okupansi -->
<div class="row g-3 mb-4">
    <!-- Grafik Keuangan Bulanan (12 Bulan) -->
    <div class="col-12 col-xl-8">
        <div class="card shadow-sm border-0 h-100 bg-white" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2" style="border-bottom: 1px solid var(--border-color);">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle p-2 d-inline-flex" style="background-color: var(--brand-subtle); color: var(--brand);">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">Grafik Tren Arus Kas &amp; Laba-Rugi (Tahun {{ $tahun }})</h6>
                        <small class="text-muted">Pemasukan sewa (terverifikasi), pemasukan listrik (lunas), pengeluaran, dan garis tren laba bersih 12 bulan</small>
                    </div>
                </div>
                @if($bulan !== 'semua')
                    <span class="badge px-2 py-1" style="background-color: var(--brand-subtle); color: var(--brand); font-weight: 600;">
                        Fokus Bulan: {{ $namaBulan[$bulan] ?? 'Bulan ' . $bulan }}
                    </span>
                @endif
            </div>
            <div class="card-body p-4">
                <div style="position: relative; height: 320px; width: 100%;">
                    <canvas id="chartKeuangan"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Diagram Okupansi Kamar -->
    <div class="col-12 col-xl-4">
        <div class="card shadow-sm border-0 h-100 bg-white" style="border-radius: 14px;">
            <div class="card-header bg-white py-3 px-4" style="border-bottom: 1px solid var(--border-color);">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle p-2 d-inline-flex" style="background-color: #E0F2FE; color: #0284C7;">
                        <i class="bi bi-pie-chart-fill"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">Diagram Okupansi Kamar</h6>
                        <small class="text-muted">Distribusi status dari total {{ $totalKamar }} kamar kos</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                @if($totalKamar == 0)
                    <div class="text-center py-5 text-muted">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px; background-color: var(--cream); color: var(--brand);">
                            <i class="bi bi-door-closed fs-4"></i>
                        </div>
                        <p class="small mb-0">Belum ada data kamar terdaftar di sistem.</p>
                    </div>
                @else
                    <div style="position: relative; height: 210px; width: 100%;">
                        <canvas id="chartOkupansi"></canvas>
                    </div>
                    <div class="border-top pt-3 mt-2">
                        <div class="d-flex justify-content-between align-items-center small mb-2">
                            <span><span class="d-inline-block rounded-circle me-2" style="width: 10px; height: 10px; background-color: var(--brand);"></span>Terisi</span>
                            <strong class="text-dark">{{ $kamarTerisi }} Kamar <span class="text-muted fw-normal">({{ round(($kamarTerisi / $totalKamar) * 100) }}%)</span></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small mb-2">
                            <span><span class="d-inline-block rounded-circle me-2" style="width: 10px; height: 10px; background-color: #059669;"></span>Tersedia</span>
                            <strong class="text-dark">{{ $kamarTersedia }} Kamar <span class="text-muted fw-normal">({{ round(($kamarTersedia / $totalKamar) * 100) }}%)</span></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small mb-3">
                            <span><span class="d-inline-block rounded-circle me-2" style="width: 10px; height: 10px; background-color: #D97706;"></span>Maintenance</span>
                            <strong class="text-dark">{{ $kamarMaintenance }} Kamar <span class="text-muted fw-normal">({{ round(($kamarMaintenance / $totalKamar) * 100) }}%)</span></strong>
                        </div>
                        <div class="text-muted small text-center p-2 rounded" style="background-color: var(--cream); border: 1px solid var(--border-color);">
                            Tingkat Okupansi: <strong class="text-dark">{{ $persentaseOkupansi }}%</strong> ({{ $kamarTerisi }} dari {{ $totalKamar }} Kamar)
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Rekapitulasi Arus Kas 12 Bulan (Tahun Terpilih) -->
<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
    <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2" style="border-bottom: 1px solid var(--border-color);">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle p-2 d-inline-flex" style="background-color: #D1FAE5; color: #059669;">
                <i class="bi bi-table"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold text-dark">Rekapitulasi Arus Kas Bulanan (Tahun {{ $tahun }})</h5>
                <small class="text-muted">Perbandingan bulanan pemasukan, pengeluaran, serta profitabilitas operasional</small>
            </div>
        </div>
        <a href="{{ route('pemilik.laporan', ['tahun' => $tahun]) }}" class="btn btn-sm text-white px-3" style="background-color: var(--brand); border-radius: 8px;">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Lihat Rincian Laporan
        </a>
    </div>
    <div class="card-body p-0">
        @if(empty($trenBulanan))
            <div class="text-center py-4 px-4 text-muted">
                <i class="bi bi-table fs-4 d-block mb-1"></i>
                <span class="small">Belum ada data arus kas bulanan untuk tahun {{ $tahun }}.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--cream); color: #4A5568; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px;">
                        <tr>
                            <th class="text-start ps-4" style="width: 150px;">Bulan</th>
                            <th class="text-end">Pemasukan Sewa</th>
                            <th class="text-end">Pemasukan Listrik</th>
                            <th class="text-end">Total Pemasukan</th>
                            <th class="text-end">Pengeluaran</th>
                            <th class="text-end">Laba / Rugi Bersih</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trenBulanan as $mNum => $m)
                        <tr class="{{ (string)$bulan === (string)$mNum ? 'table-warning fw-bold' : '' }}">
                            <td class="text-start ps-4">
                                <a href="{{ route('dashboard', ['tahun' => $tahun, 'bulan' => $mNum]) }}" class="text-decoration-none fw-semibold" style="color: var(--brand);">
                                    {{ $m['nama'] }}
                                </a>
                            </td>
                            <td class="text-end text-nowrap">Rp {{ number_format($m['pemasukan_sewa'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($m['pemasukan_listrik'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap fw-semibold text-dark">Rp {{ number_format($m['total_pemasukan'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap text-danger">Rp {{ number_format($m['pengeluaran'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap fw-bold {{ $m['laba_rugi'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $m['laba_rugi'] < 0 ? '-' : '' }}Rp {{ number_format(abs($m['laba_rugi']), 0, ',', '.') }}
                            </td>
                            <td class="text-center pe-4">
                                @if($m['total_pemasukan'] == 0 && $m['pengeluaran'] == 0)
                                    <span class="badge bg-light text-muted border fw-normal">Nihil</span>
                                @elseif($m['laba_rugi'] >= 0)
                                    <span class="badge bg-success"><i class="bi bi-graph-up me-1"></i>Surplus</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-graph-down me-1"></i>Defisit</span>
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
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/4.6.1/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @php
        $chartBulanLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $chartSewa = [];
        $chartListrik = [];
        $chartPengeluaran = [];
        $chartLabaRugi = [];

        for ($m = 1; $m <= 12; $m++) {
            $chartSewa[] = isset($trenBulanan[$m]) ? (int) $trenBulanan[$m]['pemasukan_sewa'] : 0;
            $chartListrik[] = isset($trenBulanan[$m]) ? (int) $trenBulanan[$m]['pemasukan_listrik'] : 0;
            $chartPengeluaran[] = isset($trenBulanan[$m]) ? (int) $trenBulanan[$m]['pengeluaran'] : 0;
            $chartLabaRugi[] = isset($trenBulanan[$m]) ? (int) $trenBulanan[$m]['laba_rugi'] : 0;
        }

        $selectedMonthIndex = ($bulan !== 'semua') ? ((int) $bulan - 1) : -1;
    @endphp

    function formatRupiah(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(value);
    }

    const selectedIdx = {{ $selectedMonthIndex }};
    const fullMonths = @json(array_values($namaBulan));

    // 1. Inisialisasi Grafik Keuangan Bulanan
    const ctxKeuangan = document.getElementById('chartKeuangan');
    if (ctxKeuangan && typeof Chart !== 'undefined') {
        new Chart(ctxKeuangan, {
            type: 'bar',
            data: {
                labels: @json($chartBulanLabels),
                datasets: [
                    {
                        label: 'Pemasukan Sewa',
                        data: @json($chartSewa),
                        backgroundColor: '#059669',
                        borderRadius: 4,
                        borderWidth: function(context) {
                            return context.dataIndex === selectedIdx ? 2 : 0;
                        },
                        borderColor: function(context) {
                            return context.dataIndex === selectedIdx ? '#047857' : 'transparent';
                        },
                        order: 2
                    },
                    {
                        label: 'Pemasukan Listrik',
                        data: @json($chartListrik),
                        backgroundColor: '#0284C7',
                        borderRadius: 4,
                        borderWidth: function(context) {
                            return context.dataIndex === selectedIdx ? 2 : 0;
                        },
                        borderColor: function(context) {
                            return context.dataIndex === selectedIdx ? '#0369A1' : 'transparent';
                        },
                        order: 2
                    },
                    {
                        label: 'Pengeluaran',
                        data: @json($chartPengeluaran),
                        backgroundColor: '#B85042',
                        borderRadius: 4,
                        borderWidth: function(context) {
                            return context.dataIndex === selectedIdx ? 2 : 0;
                        },
                        borderColor: function(context) {
                            return context.dataIndex === selectedIdx ? '#842E23' : 'transparent';
                        },
                        order: 2
                    },
                    {
                        label: 'Laba / Rugi Bersih',
                        type: 'line',
                        data: @json($chartLabaRugi),
                        borderColor: '#D97706',
                        backgroundColor: '#D97706',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        tension: 0.25,
                        fill: false,
                        order: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            padding: 14,
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 12 }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(30, 41, 59, 0.95)',
                        padding: 12,
                        titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 13, weight: 'bold' },
                        bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
                        cornerRadius: 8,
                        callbacks: {
                            title: function(tooltipItems) {
                                const idx = tooltipItems[0].dataIndex;
                                return (fullMonths[idx] || tooltipItems[0].label) + ' {{ $tahun }}';
                            },
                            label: function(context) {
                                return context.dataset.label + ': ' + formatRupiah(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: function(context) {
                                return context.tick && context.tick.value === 0 ? '#94A3B8' : '#F1F5F9';
                            },
                            lineWidth: function(context) {
                                return context.tick && context.tick.value === 0 ? 1.5 : 1;
                            }
                        },
                        ticks: {
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
                            callback: function(val) {
                                if (Math.abs(val) >= 1000000) {
                                    return (val < 0 ? '-' : '') + 'Rp ' + (Math.abs(val) / 1000000).toFixed(1) + ' jt';
                                }
                                if (Math.abs(val) >= 1000) {
                                    return (val < 0 ? '-' : '') + 'Rp ' + (Math.abs(val) / 1000).toFixed(0) + ' rb';
                                }
                                return val === 0 ? 'Rp 0' : 'Rp ' + val;
                            }
                        }
                    }
                }
            }
        });
    }

    // 2. Inisialisasi Diagram Okupansi Kamar
    const ctxOkupansi = document.getElementById('chartOkupansi');
    if (ctxOkupansi && typeof Chart !== 'undefined' && {{ $totalKamar }} > 0) {
        new Chart(ctxOkupansi, {
            type: 'doughnut',
            data: {
                labels: ['Terisi', 'Tersedia', 'Maintenance'],
                datasets: [{
                    data: [{{ $kamarTerisi }}, {{ $kamarTersedia }}, {{ $kamarMaintenance }}],
                    backgroundColor: ['#B85042', '#059669', '#D97706'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(30, 41, 59, 0.95)',
                        padding: 10,
                        titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: 'bold' },
                        bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                const total = {{ $totalKamar }};
                                const val = context.raw;
                                const pct = total > 0 ? ((val / total) * 100).toFixed(1) : 0;
                                return context.label + ': ' + val + ' Kamar (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
