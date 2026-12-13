<?php

namespace App\Http\Controllers;

use App\Models\PembayaranSewa;
use App\Models\TagihanListrik;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    /**
     * Cek otorisasi akses berkas:
     * - Admin dan Pemilik diizinkan mengakses semua berkas operasional.
     * - Penghuni HANYA diizinkan mengakses berkas yang terhubung ke sewa miliknya sendiri.
     */
    private function canAccess(int $penghuniId): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        if ($user->isAdmin() || $user->isPemilik()) {
            return true;
        }

        if ($user->isPenghuni()) {
            $userPenghuniId = $user->penghuni?->id;
            // Default-deny: tolak jika penghuni tidak memiliki profil valid atau target ID <= 0
            if (!$userPenghuniId || $penghuniId <= 0) {
                return false;
            }

            return (int) $userPenghuniId === $penghuniId;
        }

        return false;
    }

    /**
     * Unduh / streaming berkas bukti transfer sewa secara aman.
     */
    public function buktiSewa(PembayaranSewa $pembayaran_sewa)
    {
        $pembayaran_sewa->load('sewa.penghuni');
        $penghuniId = (int) $pembayaran_sewa->sewa?->penghuni_id;

        abort_unless($this->canAccess($penghuniId), 403, 'Anda tidak berhak mengakses berkas bukti transfer ini.');

        $path = $pembayaran_sewa->bukti_transfer;
        abort_unless($path, 404, 'Bukti transfer tidak tersedia.');

        return $this->streamFile($path);
    }

    /**
     * Unduh / streaming berkas bukti transfer tagihan listrik secara aman.
     */
    public function buktiListrik(TagihanListrik $tagihan_listrik)
    {
        $tagihan_listrik->load('sewa.penghuni');
        $penghuniId = (int) $tagihan_listrik->sewa?->penghuni_id;

        abort_unless($this->canAccess($penghuniId), 403, 'Anda tidak berhak mengakses berkas bukti transfer ini.');

        $path = $tagihan_listrik->bukti_transfer;
        abort_unless($path, 404, 'Bukti transfer tidak tersedia.');

        return $this->streamFile($path);
    }

    /**
     * Unduh / streaming berkas foto bukti komplain fasilitas secara aman.
     */
    public function fotoKomplain(\App\Models\KomplainFasilitas $komplain_fasilitas)
    {
        $komplain_fasilitas->load('sewa.penghuni');
        $penghuniId = (int) $komplain_fasilitas->sewa?->penghuni_id;

        abort_unless($this->canAccess($penghuniId), 403, 'Anda tidak berhak mengakses berkas foto komplain ini.');

        $path = $komplain_fasilitas->foto_bukti;
        abort_unless($path, 404, 'Foto bukti komplain tidak tersedia.');

        return $this->streamFile($path);
    }

    /**
     * Streaming berkas dari penyimpanan privat lokal dengan proteksi path traversal.
     */
    private function streamFile(string $path)
    {
        // Proteksi path traversal: pastikan path bersih tanpa ".."
        $cleanPath = str_replace(['../', '..\\'], '', $path);

        // 1. Cek di disk privat 'local' (storage/app/private/)
        if (Storage::disk('local')->exists($cleanPath)) {
            return Storage::disk('local')->response($cleanPath, null, [
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        }

        // 2. Fallback / migrasi transparan jika berkas lama masih ada di disk 'public'
        if (Storage::disk('public')->exists($cleanPath)) {
            $content = Storage::disk('public')->get($cleanPath);
            Storage::disk('local')->put($cleanPath, $content);
            Storage::disk('public')->delete($cleanPath);

            return Storage::disk('local')->response($cleanPath, null, [
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        }

        abort(404, 'Berkas fisik tidak ditemukan di server.');
    }
}
