<?php

namespace App\Services;

use App\Models\PembayaranSewa;
use App\Models\Sewa;
use Carbon\Carbon;

class SiklusSewaService
{
    public const STATUS_LUNAS = 'Lunas';
    public const STATUS_KURANG_BAYAR = 'Pembayaran Sebagian / Kurang Bayar';
    public const STATUS_PERLU_PEMERIKSAAN = 'Perlu Pemeriksaan Admin';
    public const STATUS_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';
    public const STATUS_DITOLAK = 'Ditolak / Perlu Upload Ulang';
    public const STATUS_BELUM_BAYAR_DALAM_TEMPO = 'Belum Bayar (Dalam Tempo)';
    public const STATUS_JATUH_TEMPO_HARI_INI = 'Jatuh Tempo Hari Ini';
    public const STATUS_MENUNGGAK = 'Menunggak';

    public function intervalBulan(string $polaBayar): int
    {
        return match ($polaBayar) {
            'bulanan'  => 1,
            'semester' => 6,
            'tahunan'  => 12,
            default    => throw new \InvalidArgumentException("Pola bayar tidak dikenal: {$polaBayar}"),
        };
    }

    /**
     * Hierarki prioritas batas akhir kontrak (T_akhir):
     * 1. tanggal_checkout (fakta aktual)
     * 2. tanggal_selesai (rencana kontrak)
     * 3. null (tanpa batas akhir eksplisit)
     */
    public function resolveBatasAkhir(Sewa $sewa): ?Carbon
    {
        if ($sewa->tanggal_checkout) {
            return Carbon::parse($sewa->tanggal_checkout)->startOfDay();
        }

        if ($sewa->tanggal_selesai) {
            return Carbon::parse($sewa->tanggal_selesai)->startOfDay();
        }

        return null;
    }

    /**
     * Menghasilkan daftar siklus anniversary berjangkar pada tanggal_mulai (T_0)
     * menggunakan addMonthsNoOverflow().
     *
     * Menampilkan seluruh siklus yang sudah dimulai (S_k <= today)
     * ditambah maksimal 1 siklus masa depan (S_k > today) selama S_k <= T_akhir.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generateCycles(Sewa $sewa, ?Carbon $tanggalEvaluasi = null): array
    {
        $today = ($tanggalEvaluasi ? $tanggalEvaluasi->copy() : Carbon::today())->startOfDay();
        $anchor = Carbon::parse($sewa->tanggal_mulai)->startOfDay();
        $interval = $this->intervalBulan($sewa->pola_bayar);
        $batasAkhir = $this->resolveBatasAkhir($sewa);
        $kewajiban = (int) $sewa->harga_sewa;

        $cycles = [];
        $k = 0;

        while (true) {
            $sK = $anchor->copy()->addMonthsNoOverflow($k * $interval);

            if ($batasAkhir !== null && $sK->gt($batasAkhir)) {
                break;
            }

            $sNext = $anchor->copy()->addMonthsNoOverflow(($k + 1) * $interval);
            $eK = $sNext->copy()->subDay();

            $cycles[] = [
                'index'           => $k,
                'periode_mulai'   => $sK->toDateString(),
                'periode_selesai' => $eK->toDateString(),
                's_k'             => $sK,
                'e_k'             => $eK,
                'kewajiban'       => $kewajiban,
                'is_masa_depan'   => $sK->gt($today),
            ];

            if ($sK->gt($today)) {
                // Maksimal 1 siklus masa depan yang ditampilkan.
                break;
            }

            $k++;
        }

        return $cycles;
    }

    /**
     * Memeriksa apakah pasangan periode_mulai & periode_selesai cocok persis
     * dengan salah satu siklus sah hasil generasi kontrak tersebut.
     */
    public function isValidCycle(
        Sewa $sewa,
        string $periodeMulai,
        string $periodeSelesai,
        ?Carbon $tanggalEvaluasi = null
    ): bool {
        $targetMulai = Carbon::parse($periodeMulai)->toDateString();
        $targetSelesai = Carbon::parse($periodeSelesai)->toDateString();

        foreach ($this->generateCycles($sewa, $tanggalEvaluasi) as $cycle) {
            if ($cycle['periode_mulai'] === $targetMulai && $cycle['periode_selesai'] === $targetSelesai) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengevaluasi seluruh siklus kontrak beserta status pembayarannya
     * tanpa mengubah record transaksi historis apa pun.
     *
     * @return array<int, array<string, mixed>>
     */
    public function evaluateContract(Sewa $sewa, ?Carbon $tanggalEvaluasi = null): array
    {
        $today = ($tanggalEvaluasi ? $tanggalEvaluasi->copy() : Carbon::today())->startOfDay();
        $cycles = $this->generateCycles($sewa, $today);

        $pembayarans = $sewa->relationLoaded('pembayaran')
            ? $sewa->pembayaran
            : $sewa->pembayaran()->with('rekonsiliasi')->get();

        // Pastikan relasi rekonsiliasi ter-load pada setiap pembayaran
        if ($pembayarans->isNotEmpty() && ! $pembayarans->first()->relationLoaded('rekonsiliasi')) {
            $pembayarans->load('rekonsiliasi');
        }

        $cycleKeys = collect($cycles)->map(
            fn (array $c) => $c['periode_mulai'] . '|' . $c['periode_selesai']
        )->all();

        // Identifikasi pembayaran aktif (diterima/menunggu) yang belum direkonsiliasi
        // dan tidak exact-match dengan siklus mana pun.
        $ambiguousPayments = $pembayarans->filter(function (PembayaranSewa $p) use ($cycleKeys) {
            if (! in_array($p->status_verifikasi, ['diterima', 'menunggu'], true)) {
                return false;
            }

            if ($p->rekonsiliasi !== null) {
                return false;
            }

            $key = Carbon::parse($p->periode_mulai)->toDateString() . '|' . Carbon::parse($p->periode_selesai)->toDateString();

            return ! in_array($key, $cycleKeys, true);
        });

        $evaluated = [];

        foreach ($cycles as $cycle) {
            $sK = $cycle['s_k'];
            $eK = $cycle['e_k'];
            $pMulai = $cycle['periode_mulai'];
            $pSelesai = $cycle['periode_selesai'];
            $kewajiban = $cycle['kewajiban'];

            // Cari pembayaran ambigu yang beririsan dengan siklus ini
            $overlappingAmbiguous = $ambiguousPayments->filter(function (PembayaranSewa $p) use ($sK, $eK) {
                $pm = Carbon::parse($p->periode_mulai)->startOfDay();
                $ps = Carbon::parse($p->periode_selesai)->startOfDay();

                return $pm->lte($eK) && $ps->gte($sK);
            })->values();

            // Cari pembayaran valid yang terhubung ke siklus ini (via rekonsiliasi atau exact match)
            $matchedPayments = $pembayarans->filter(function (PembayaranSewa $p) use ($pMulai, $pSelesai) {
                if ($p->rekonsiliasi !== null) {
                    return Carbon::parse($p->rekonsiliasi->siklus_mulai)->toDateString() === $pMulai
                        && Carbon::parse($p->rekonsiliasi->siklus_selesai)->toDateString() === $pSelesai;
                }

                return Carbon::parse($p->periode_mulai)->toDateString() === $pMulai
                    && Carbon::parse($p->periode_selesai)->toDateString() === $pSelesai;
            })->values();

            $activeMatched = $matchedPayments->filter(
                fn (PembayaranSewa $p) => in_array($p->status_verifikasi, ['diterima', 'menunggu'], true)
            )->values();

            $terekonsiliasi = $activeMatched->contains(fn (PembayaranSewa $p) => $p->rekonsiliasi !== null);

            $status = null;
            $subStatus = null;
            $totalDiterima = (int) $matchedPayments
                ->where('status_verifikasi', 'diterima')
                ->sum('nominal');
            $kurangBayar = 0;
            $hariTerlambat = 0;

            // Prioritas 1: Ada pembayaran ambigu yang beririsan & belum direkonsiliasi,
            // atau terdapat lebih dari 1 pembayaran aktif pada 1 siklus.
            if ($overlappingAmbiguous->isNotEmpty() || $activeMatched->count() > 1) {
                $status = self::STATUS_PERLU_PEMERIKSAAN;
                $subStatus = $overlappingAmbiguous->isNotEmpty()
                    ? 'Pembayaran Historis Ambigu'
                    : 'Konflik Pembayaran Ganda';
            } elseif ($totalDiterima > 0) {
                if ($totalDiterima === $kewajiban) {
                    $status = self::STATUS_LUNAS;
                    $subStatus = $terekonsiliasi ? 'Terekonsiliasi Admin' : null;
                } elseif ($totalDiterima < $kewajiban) {
                    $status = self::STATUS_KURANG_BAYAR;
                    $kurangBayar = $kewajiban - $totalDiterima;
                } else {
                    $status = self::STATUS_PERLU_PEMERIKSAAN;
                    $subStatus = 'Kelebihan Pembayaran (Historis)';
                }
            } elseif ($matchedPayments->contains('status_verifikasi', 'menunggu')) {
                $status = self::STATUS_MENUNGGU_VERIFIKASI;
            } elseif ($matchedPayments->contains('status_verifikasi', 'ditolak')) {
                $status = self::STATUS_DITOLAK;
            } else {
                if ($today->lt($sK)) {
                    $status = self::STATUS_BELUM_BAYAR_DALAM_TEMPO;
                } elseif ($today->equalTo($sK)) {
                    $status = self::STATUS_JATUH_TEMPO_HARI_INI;
                } else {
                    $hariTerlambat = $sK->diffInDays($today);
                    $status = self::STATUS_MENUNGGAK . " (Terlambat {$hariTerlambat} Hari)";
                }
            }

            $evaluated[] = [
                'index'              => $cycle['index'],
                'periode_mulai'      => $pMulai,
                'periode_selesai'    => $pSelesai,
                'kewajiban'          => $kewajiban,
                'total_diterima'     => $totalDiterima,
                'kurang_bayar'       => $kurangBayar,
                'hari_terlambat'     => $hariTerlambat,
                'status'             => $status,
                'sub_status'         => $subStatus,
                'terekonsiliasi'     => $terekonsiliasi,
                'is_masa_depan'      => $cycle['is_masa_depan'],
                'matched_payments'   => $matchedPayments,
                'ambiguous_payments' => $overlappingAmbiguous,
            ];
        }

        return $evaluated;
    }

    /**
     * Menyarankan siklus berikutnya yang belum lunas untuk pra-isi form pembayaran.
     *
     * @return array<string, mixed>|null
     */
    public function suggestNextCycle(Sewa $sewa, ?Carbon $tanggalEvaluasi = null): ?array
    {
        foreach ($this->evaluateContract($sewa, $tanggalEvaluasi) as $cycle) {
            if (in_array($cycle['status'], [self::STATUS_LUNAS, self::STATUS_MENUNGGU_VERIFIKASI], true)) {
                continue;
            }

            return $cycle;
        }

        return null;
    }
}
