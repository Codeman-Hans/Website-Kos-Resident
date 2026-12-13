<?php

namespace App\Helpers;

use App\Models\PembayaranSewa;
use App\Models\Sewa;
use Carbon\Carbon;

class WhatsAppHelper
{
    /**
     * Menormalisasi nomor telepon Indonesia menjadi format 628... tanpa karakter pemisah.
     * Mengembalikan null jika nomor kosong atau tidak valid.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($phone));

        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $normalized = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            $normalized = $digits;
        } elseif (str_starts_with($digits, '8')) {
            $normalized = '62' . $digits;
        } else {
            return null;
        }

        $length = strlen($normalized);

        if ($length < 10 || $length > 15) {
            return null;
        }

        return $normalized;
    }

    /**
     * Membangun URL WhatsApp (https://wa.me/62...?text=...) secara aman.
     */
    public static function buildUrl(?string $phone, string $message): ?string
    {
        $normalized = self::normalizePhone($phone);

        if ($normalized === null) {
            return null;
        }

        return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
    }

    /**
     * 1. Pengingat jatuh tempo pembayaran sewa.
     */
    public static function reminderJatuhTempo(Sewa $sewa, string $periodeLabel, int $nominal): ?string
    {
        $nama = $sewa->penghuni?->nama_lengkap ?? 'Penghuni';
        $kamar = $sewa->kamar?->nomor_kamar ?? '-';
        $nominalFmt = self::formatRupiah($nominal);

        $pesan = "Halo {$nama}, pengingat pembayaran sewa Kamar {$kamar} untuk periode {$periodeLabel} sebesar {$nominalFmt} telah jatuh tempo hari ini. Mohon segera melakukan pembayaran dan mengunggah bukti transfer melalui portal penghuni. Terima kasih.";

        return self::buildUrl($sewa->penghuni?->no_hp, $pesan);
    }

    /**
     * 2. Pengingat tunggakan sewa.
     */
    public static function reminderTunggakan(Sewa $sewa, string $periodeLabel, int $nominal, int $hariTerlambat): ?string
    {
        $nama = $sewa->penghuni?->nama_lengkap ?? 'Penghuni';
        $kamar = $sewa->kamar?->nomor_kamar ?? '-';
        $nominalFmt = self::formatRupiah($nominal);

        $pesan = "Halo {$nama}, tagihan sewa Kamar {$kamar} untuk periode {$periodeLabel} sebesar {$nominalFmt} saat ini berstatus menunggak (terlambat {$hariTerlambat} hari). Mohon segera menyelesaikan pembayaran dan mengunggah bukti transfer melalui portal penghuni. Terima kasih.";

        return self::buildUrl($sewa->penghuni?->no_hp, $pesan);
    }

    /**
     * 3. Pengingat kurang bayar.
     */
    public static function reminderKurangBayar(Sewa $sewa, string $periodeLabel, int $terbayar, int $kewajiban): ?string
    {
        $nama = $sewa->penghuni?->nama_lengkap ?? 'Penghuni';
        $kamar = $sewa->kamar?->nomor_kamar ?? '-';
        $sisa = max(0, $kewajiban - $terbayar);

        $pesan = "Halo {$nama}, pembayaran sewa Kamar {$kamar} untuk periode {$periodeLabel} baru tercatat sebesar "
            . self::formatRupiah($terbayar)
            . ' dari kewajiban '
            . self::formatRupiah($kewajiban)
            . ' (kurang bayar ' . self::formatRupiah($sisa) . '). Mohon menghubungi pengelola kos untuk penyelesaian selisih pembayaran. Terima kasih.';

        return self::buildUrl($sewa->penghuni?->no_hp, $pesan);
    }

    /**
     * 4. Konfirmasi pembayaran diterima.
     */
    public static function konfirmasiDiterima(PembayaranSewa $pembayaran): ?string
    {
        $sewa = $pembayaran->sewa;
        $nama = $sewa?->penghuni?->nama_lengkap ?? 'Penghuni';
        $kamar = $sewa?->kamar?->nomor_kamar ?? '-';
        $periode = self::formatPeriode($pembayaran);
        $nominalFmt = self::formatRupiah((int) $pembayaran->nominal);

        $pesan = "Halo {$nama}, pembayaran sewa Kamar {$kamar} untuk periode {$periode} sebesar {$nominalFmt} telah kami terima dan diverifikasi. Terima kasih.";

        return self::buildUrl($sewa?->penghuni?->no_hp, $pesan);
    }

    /**
     * 5. Notifikasi pembayaran ditolak beserta catatan Admin & instruksi unggah ulang.
     */
    public static function notifikasiDitolak(PembayaranSewa $pembayaran, ?string $catatanAdmin = null): ?string
    {
        $sewa = $pembayaran->sewa;
        $nama = $sewa?->penghuni?->nama_lengkap ?? 'Penghuni';
        $kamar = $sewa?->kamar?->nomor_kamar ?? '-';
        $periode = self::formatPeriode($pembayaran);
        $catatan = trim((string) ($catatanAdmin ?? $pembayaran->catatan_admin ?? ''));
        $alasanTeks = $catatan !== '' ? $catatan : 'Bukti transfer belum sesuai.';

        $pesan = "Halo {$nama}, mohon maaf bukti pembayaran sewa Kamar {$kamar} untuk periode {$periode} belum dapat kami setujui dengan catatan: {$alasanTeks}. Silakan unggah ulang bukti transfer yang benar melalui menu pembayaran di portal penghuni. Terima kasih.";

        return self::buildUrl($sewa?->penghuni?->no_hp, $pesan);
    }

    private static function formatRupiah(int $nominal): string
    {
        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }

    private static function formatPeriode(PembayaranSewa $pembayaran): string
    {
        $mulai = Carbon::parse($pembayaran->periode_mulai)->format('d M Y');
        $selesai = Carbon::parse($pembayaran->periode_selesai)->format('d M Y');

        return "{$mulai} s/d {$selesai}";
    }
}
