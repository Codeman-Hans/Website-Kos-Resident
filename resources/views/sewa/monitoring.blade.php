@extends('layouts.main')
@section('title', 'Monitoring Pembayaran Sewa')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h3 class="mb-1">Monitoring Jatuh Tempo & Siklus Pembayaran Sewa</h3>
        <p class="text-muted small mb-0">Evaluasi siklus anniversary berdasarkan tanggal mulai sewa, pola bayar, dan rekonsiliasi pembayaran historis.</p>
    </div>
    <a href="{{ route('sewa.index') }}" class="btn btn-outline-secondary btn-sm">Daftar Kontrak Sewa</a>
</div>

@if($monitoringItems->isEmpty())
    <div class="card shadow-sm border-0">
        <div class="card-body text-center py-5 text-muted">
            Belum ada data kontrak sewa untuk dimonitor.
        </div>
    </div>
@else
    @foreach($monitoringItems as $item)
        @php
            $sewa = $item['sewa'];
            $cycles = $item['cycles'];
            $cycleOptions = $item['cycle_options'];
        @endphp
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">
                        Kamar {{ $sewa->kamar?->nomor_kamar ?? '-' }} &mdash; {{ $sewa->penghuni?->nama_lengkap ?? '-' }}
                        <span class="badge {{ $sewa->status_sewa === 'aktif' ? 'bg-success' : 'bg-secondary' }} ms-1">
                            {{ ucfirst($sewa->status_sewa) }}
                        </span>
                    </h5>
                    <div class="small text-muted">
                        Kontrak #{{ $sewa->id }} &bull;
                        Mulai: <strong>{{ \Carbon\Carbon::parse($sewa->tanggal_mulai)->format('d M Y') }}</strong>
                        @if($sewa->tanggal_checkout)
                            &bull; Checkout Aktual: <strong>{{ \Carbon\Carbon::parse($sewa->tanggal_checkout)->format('d M Y') }}</strong>
                        @elseif($sewa->tanggal_selesai)
                            &bull; Rencana Selesai: <strong>{{ \Carbon\Carbon::parse($sewa->tanggal_selesai)->format('d M Y') }}</strong>
                        @else
                            &bull; Tanpa Batas Akhir
                        @endif
                        &bull; Pola: <strong class="text-capitalize">{{ $sewa->pola_bayar }}</strong>
                        &bull; Tarif Siklus: <strong>Rp {{ number_format($sewa->harga_sewa, 0, ',', '.') }}</strong>
                        @if($sewa->penghuni?->no_hp)
                            &bull; HP: {{ $sewa->penghuni->no_hp }}
                        @endif
                    </div>
                </div>
                <a href="{{ route('sewa.show', $sewa->id) }}" class="btn btn-outline-primary btn-sm">Detail Sewa</a>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Siklus</th>
                                <th>Periode Siklus</th>
                                <th>Kewajiban</th>
                                <th>Diterima</th>
                                <th>Kekurangan</th>
                                <th>Status & Keterangan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cycles as $cycle)
                                @php
                                    $status = $cycle['status'];
                                    $badgeClass = match (true) {
                                        $status === \App\Services\SiklusSewaService::STATUS_LUNAS => 'bg-success',
                                        $status === \App\Services\SiklusSewaService::STATUS_KURANG_BAYAR => 'bg-warning text-dark',
                                        $status === \App\Services\SiklusSewaService::STATUS_PERLU_PEMERIKSAAN => 'bg-danger',
                                        $status === \App\Services\SiklusSewaService::STATUS_MENUNGGU_VERIFIKASI => 'bg-info',
                                        $status === \App\Services\SiklusSewaService::STATUS_DITOLAK => 'bg-secondary',
                                        $status === \App\Services\SiklusSewaService::STATUS_JATUH_TEMPO_HARI_INI => 'bg-warning text-dark',
                                        str_starts_with($status, \App\Services\SiklusSewaService::STATUS_MENUNGGAK) => 'bg-danger',
                                        default => 'bg-secondary',
                                    };
                                @endphp
                                <tr>
                                    <td>#{{ $cycle['index'] + 1 }}</td>
                                    <td>
                                        <div>{{ \Carbon\Carbon::parse($cycle['periode_mulai'])->format('d M Y') }}</div>
                                        <small class="text-muted">s/d {{ \Carbon\Carbon::parse($cycle['periode_selesai'])->format('d M Y') }}</small>
                                    </td>
                                    <td>Rp {{ number_format($cycle['kewajiban'], 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($cycle['total_diterima'], 0, ',', '.') }}</td>
                                    <td>
                                        @if($cycle['kurang_bayar'] > 0)
                                            <span class="text-danger fw-semibold">Rp {{ number_format($cycle['kurang_bayar'], 0, ',', '.') }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                                        @if($cycle['sub_status'])
                                            <div class="small text-muted mt-1">{{ $cycle['sub_status'] }}</div>
                                        @endif
                                        @if($cycle['hari_terlambat'] > 0)
                                            <div class="small text-danger mt-1">Terlambat {{ $cycle['hari_terlambat'] }} hari</div>
                                        @endif

                                        {{-- Info pembayaran ambigu yang butuh pemeriksaan --}}
                                        @if($cycle['ambiguous_payments']->isNotEmpty())
                                            <div class="mt-2 small border rounded p-2 bg-light">
                                                <div class="fw-semibold text-danger">Pembayaran Historis Perlu Pemeriksaan:</div>
                                                @foreach($cycle['ambiguous_payments'] as $ambig)
                                                    <div class="mt-1">
                                                        #{{ $ambig->id }} &bull; Tgl Bayar: {{ \Carbon\Carbon::parse($ambig->tanggal_bayar)->format('d M Y') }}
                                                        &bull; Periode Asli: {{ \Carbon\Carbon::parse($ambig->periode_mulai)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($ambig->periode_selesai)->format('d M Y') }}
                                                        &bull; Nominal: Rp {{ number_format($ambig->nominal, 0, ',', '.') }}
                                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 ms-1" data-bs-toggle="modal" data-bs-target="#rekonsiliasiModal-{{ $ambig->id }}">
                                                            Periksa & Rekonsiliasi
                                                        </button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        {{-- Info rekonsiliasi & riwayat koreksi --}}
                                        @foreach($cycle['matched_payments'] as $mp)
                                            @if($mp->rekonsiliasi)
                                                @php $rek = $mp->rekonsiliasi; @endphp
                                                <div class="mt-2 small border rounded p-2 bg-light">
                                                    <div>
                                                        <strong>Terekonsiliasi:</strong> Pembayaran #{{ $mp->id }} (Rp {{ number_format($mp->nominal, 0, ',', '.') }})
                                                        &bull; Oleh: {{ $rek->diperiksaOleh?->nama ?? 'Admin' }}
                                                        ({{ \Carbon\Carbon::parse($rek->diperiksa_at)->format('d M Y H:i') }})
                                                    </div>
                                                    <div class="text-muted">Catatan: {{ $rek->catatan_pemeriksaan }}</div>
                                                    @if(!empty($rek->riwayat_koreksi))
                                                        <div class="mt-1">
                                                            <strong class="text-secondary">Riwayat Koreksi ({{ count($rek->riwayat_koreksi) }}):</strong>
                                                            <ul class="mb-0 ps-3">
                                                                @foreach($rek->riwayat_koreksi as $rk)
                                                                    <li>
                                                                        Koreksi #{{ $rk['koreksi_ke'] ?? '-' }} oleh {{ $rk['nama_admin'] ?? '-' }}:
                                                                        {{ $rk['siklus_sebelumnya']['siklus_mulai'] ?? '-' }} s/d {{ $rk['siklus_sebelumnya']['siklus_selesai'] ?? '-' }}
                                                                        &rarr;
                                                                        {{ $rk['siklus_baru']['siklus_mulai'] ?? '-' }} s/d {{ $rk['siklus_baru']['siklus_selesai'] ?? '-' }}
                                                                        ({{ $rk['alasan_koreksi'] ?? '-' }})
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    @endif
                                                    <div class="mt-1">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#rekonsiliasiModal-{{ $mp->id }}">
                                                            Koreksi Rekonsiliasi
                                                        </button>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td class="text-end">
                                        @if($cycle['wa_url'])
                                            <a href="{{ $cycle['wa_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm">
                                                Kirim WA
                                            </a>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Modal Rekonsiliasi & Koreksi per Pembayaran Historis / Terekonsiliasi pada Kontrak Ini --}}
        @foreach($sewa->pembayaran as $pembayaranItem)
            @php
                $rekExisting = $pembayaranItem->rekonsiliasi;
                $perluModal = $rekExisting !== null || $cycles->contains(fn ($c) => $c['ambiguous_payments']->contains('id', $pembayaranItem->id));
            @endphp
            @if($perluModal)
                <div class="modal fade" id="rekonsiliasiModal-{{ $pembayaranItem->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('monitoring.rekonsiliasi', $pembayaranItem->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="sewa_id" value="{{ $sewa->id }}">
                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        {{ $rekExisting ? 'Koreksi Rekonsiliasi' : 'Rekonsiliasi Pembayaran Historis' }} #{{ $pembayaranItem->id }}
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="alert alert-light border small">
                                        <div><strong>Transaksi Asli (Read-Only):</strong></div>
                                        <div>Tanggal Bayar: {{ \Carbon\Carbon::parse($pembayaranItem->tanggal_bayar)->format('d M Y') }}</div>
                                        <div>Periode Asli: {{ \Carbon\Carbon::parse($pembayaranItem->periode_mulai)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($pembayaranItem->periode_selesai)->format('d M Y') }}</div>
                                        <div>Nominal: Rp {{ number_format($pembayaranItem->nominal, 0, ',', '.') }} ({{ ucfirst($pembayaranItem->status_verifikasi) }})</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Pilih Siklus Anniversary Target <span class="text-danger">*</span></label>
                                        <select class="form-select siklus-selector" data-target-mulai="mulai-{{ $pembayaranItem->id }}" data-target-selesai="selesai-{{ $pembayaranItem->id }}" required>
                                            <option value="">-- Pilih Siklus --</option>
                                            @foreach($cycleOptions as $opt)
                                                @php
                                                    $selected = $rekExisting
                                                        && \Carbon\Carbon::parse($rekExisting->siklus_mulai)->toDateString() === $opt['siklus_mulai']
                                                        && \Carbon\Carbon::parse($rekExisting->siklus_selesai)->toDateString() === $opt['siklus_selesai'];
                                                @endphp
                                                <option value="{{ $opt['siklus_mulai'] }}|{{ $opt['siklus_selesai'] }}" {{ $selected ? 'selected' : '' }}>
                                                    {{ $opt['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" id="mulai-{{ $pembayaranItem->id }}" name="siklus_mulai" value="{{ $rekExisting ? \Carbon\Carbon::parse($rekExisting->siklus_mulai)->toDateString() : '' }}">
                                        <input type="hidden" id="selesai-{{ $pembayaranItem->id }}" name="siklus_selesai" value="{{ $rekExisting ? \Carbon\Carbon::parse($rekExisting->siklus_selesai)->toDateString() : '' }}">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">{{ $rekExisting ? 'Alasan Koreksi' : 'Catatan Pemeriksaan Admin' }} <span class="text-danger">*</span></label>
                                        <textarea name="catatan_pemeriksaan" rows="3" maxlength="1000" class="form-control" required placeholder="Tuliskan hasil pemeriksaan atau alasan pemetaan siklus..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">{{ $rekExisting ? 'Simpan Koreksi' : 'Simpan Rekonsiliasi' }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    @endforeach
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.siklus-selector').forEach(function (select) {
        const sync = function () {
            const parts = (select.value || '').split('|');
            document.getElementById(select.dataset.targetMulai).value = parts[0] || '';
            document.getElementById(select.dataset.targetSelesai).value = parts[1] || '';
        };
        select.addEventListener('change', sync);
        sync();
    });
});
</script>
@endsection
