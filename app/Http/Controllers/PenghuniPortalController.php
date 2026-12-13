<?php

namespace App\Http\Controllers;

use App\Http\Requests\PortalBayarSewaRequest;
use App\Http\Requests\PortalBayarTagihanRequest;
use App\Http\Requests\PortalKomplainRequest;
use App\Models\KomplainFasilitas;
use App\Models\PembayaranSewa;
use App\Models\RekonsiliasiPembayaran;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Portal PENGHUNI (login, role: penghuni):
 * unggah bukti bayar sewa, unggah bukti bayar listrik, lapor komplain fasilitas.
 * Semua data otomatis terikat ke kontrak sewa AKTIF milik penghuni yang sedang login.
 */
class PenghuniPortalController extends Controller
{
    private function sewaAktif(): ?Sewa
    {
        return auth()->user()->penghuni?->sewa()->where('status_sewa', 'aktif')->first();
    }

    private function wajibSewaAktif(): Sewa
    {
        $sewa = $this->sewaAktif();
        abort_if(!$sewa, 403, 'Kamu belum memiliki kontrak sewa aktif.');

        return $sewa;
    }

    // ---------- Pembayaran sewa ----------

    public function bayarSewaForm(SiklusSewaService $siklusService)
    {
        $sewa = $this->wajibSewaAktif()->load('kamar');
        $suggestedCycle = $siklusService->suggestNextCycle($sewa);

        return view('portal.bayar-sewa', compact('sewa', 'suggestedCycle'));
    }

    public function bayarSewaStore(PortalBayarSewaRequest $request, SiklusSewaService $siklusService)
    {
        $sewa = $this->wajibSewaAktif();
        $validated = $request->validated();
        $mulai = Carbon::parse($validated['periode_mulai'])->toDateString();
        $selesai = Carbon::parse($validated['periode_selesai'])->toDateString();

        // Simpan file baru ke private disk 'local' terlebih dahulu
        $pathBaru = $request->file('bukti_transfer')->store('bukti-transfer', 'local');
        $fileLama = null;
        $isResubmission = false;

        try {
            DB::transaction(function () use ($sewa, $validated, $mulai, $selesai, $pathBaru, $siklusService, &$fileLama, &$isResubmission) {
                $lockedSewa = Sewa::where('id', $sewa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedSewa->status_sewa !== 'aktif') {
                    throw new \RuntimeException('Kontrak sewa Anda sudah tidak aktif.');
                }

                if ((int) $validated['nominal'] !== (int) $lockedSewa->harga_sewa) {
                    throw new \RuntimeException('Nominal pembayaran harus tepat sama dengan harga sewa satu siklus.');
                }

                if (! $siklusService->isValidCycle($lockedSewa, $mulai, $selesai)) {
                    throw new \RuntimeException('Periode pembayaran harus cocok persis dengan salah satu siklus sewa yang berlaku.');
                }

                $existingPayment = PembayaranSewa::where('sewa_id', $lockedSewa->id)
                    ->whereDate('periode_mulai', $mulai)
                    ->whereDate('periode_selesai', $selesai)
                    ->lockForUpdate()
                    ->first();

                $adaRekonsiliasi = RekonsiliasiPembayaran::where('sewa_id', $lockedSewa->id)
                    ->whereDate('siklus_mulai', $mulai)
                    ->whereDate('siklus_selesai', $selesai)
                    ->lockForUpdate()
                    ->exists();

                if ($adaRekonsiliasi) {
                    throw new \RuntimeException('Siklus ini telah ditempati oleh pembayaran historis yang direkonsiliasi Admin. Silakan hubungi Admin untuk penyelesaian konflik.');
                }

                if ($existingPayment) {
                    if (in_array($existingPayment->status_verifikasi, ['menunggu', 'diterima'], true)) {
                        throw new \RuntimeException('Pembayaran sewa untuk periode ini sudah diajukan dan sedang menunggu verifikasi atau sudah diterima.');
                    }

                    $isResubmission = true;
                    $fileLama = $existingPayment->bukti_transfer;

                    $existingPayment->update([
                        'tanggal_bayar'     => $validated['tanggal_bayar'],
                        'nominal'           => $validated['nominal'],
                        'bukti_transfer'    => $pathBaru,
                        'status_verifikasi' => 'menunggu',
                        'catatan_admin'     => $this->awetkanRiwayatPenolakan($existingPayment->catatan_admin),
                        'verified_by'       => null,
                        'verified_at'       => null,
                    ]);
                } else {
                    PembayaranSewa::create([
                        'sewa_id'           => $lockedSewa->id,
                        'tanggal_bayar'     => $validated['tanggal_bayar'],
                        'periode_mulai'     => $mulai,
                        'periode_selesai'   => $selesai,
                        'nominal'           => $validated['nominal'],
                        'bukti_transfer'    => $pathBaru,
                        'status_verifikasi' => 'menunggu',
                        'catatan_admin'     => null,
                        'verified_by'       => null,
                        'verified_at'       => null,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            if ($pathBaru && Storage::disk('local')->exists($pathBaru)) {
                Storage::disk('local')->delete($pathBaru);
            }

            if ($e instanceof \RuntimeException) {
                return back()->withInput()->withErrors(['periode_mulai' => $e->getMessage()]);
            }

            throw $e;
        }

        // Hapus file lama hanya setelah transaksi DB berhasil; kegagalan hapus tidak membatalkan transaksi
        if ($fileLama && $fileLama !== $pathBaru) {
            try {
                if (Storage::disk('local')->exists($fileLama)) {
                    Storage::disk('local')->delete($fileLama);
                }
                if (Storage::disk('public')->exists($fileLama)) {
                    Storage::disk('public')->delete($fileLama);
                }
            } catch (\Throwable) {
                // Abaikan kegagalan pembersihan berkas lama agar transaksi DB tetap sah
            }
        }

        return redirect()->route('dashboard')->with(
            'success',
            $isResubmission
                ? 'Bukti pembayaran sewa berhasil diperbarui dan dikirim kembali. Menunggu verifikasi admin.'
                : 'Bukti pembayaran sewa terkirim. Menunggu verifikasi admin.'
        );
    }

    /**
     * Mengawetkan catatan penolakan sebelumnya menjadi blok riwayat akumulatif
     * agar tidak hilang saat pengajuan ulang berulang kali.
     */
    private function awetkanRiwayatPenolakan(?string $catatanSebelumnya): ?string
    {
        $catatanSebelumnya = trim((string) $catatanSebelumnya);
        if ($catatanSebelumnya === '') {
            return null;
        }

        $lines = preg_split("/\r\n|\r|\n/", $catatanSebelumnya);
        $blocks = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, '[Riwayat Penolakan:')) {
                $blocks[] = $line;
            } else {
                $bersih = preg_replace('/^Catatan Terbaru:\s*/i', '', $line);
                if ($bersih !== '') {
                    $blocks[] = '[Riwayat Penolakan: ' . $bersih . ']';
                }
            }
        }

        return $blocks !== [] ? implode("\n", $blocks) : null;
    }

    // ---------- Tagihan listrik ----------

    // ---------- Tagihan listrik ----------

    public function tagihanIndex()
    {
        $penghuni = auth()->user()->penghuni;
        abort_if(!$penghuni, 403, 'Profil penghuni tidak ditemukan.');

        $sewaAktif = $this->sewaAktif()?->load('kamar');

        $tagihan = TagihanListrik::whereHas('sewa', function ($query) use ($penghuni) {
            $query->where('penghuni_id', $penghuni->id);
        })
            ->with('sewa.kamar')
            ->latest()
            ->get();

        return view('portal.tagihan-listrik', [
            'penghuni' => $penghuni,
            'sewa'     => $sewaAktif,
            'tagihan'  => $tagihan,
        ]);
    }

    public function bayarTagihan(PortalBayarTagihanRequest $request, TagihanListrik $tagihan)
    {
        $sewa = $this->wajibSewaAktif();

        // Penghuni hanya boleh menyentuh tagihan miliknya sendiri
        abort_unless((int) $tagihan->sewa_id === (int) $sewa->id, 403, 'Tagihan ini bukan milik kamu.');

        if (!in_array($tagihan->status_tagihan, ['belum_bayar', 'ditolak'], true)) {
            return back()->with('error', 'Tagihan ini sudah dibayar atau sedang diverifikasi.');
        }

        // Simpan file baru terlebih dahulu di disk privat
        $pathBaru = $request->file('bukti_transfer')->store('bukti-transfer', 'local');
        $fileLama = $tagihan->bukti_transfer;

        // Selesaikan perubahan database terlebih dahulu
        try {
            DB::transaction(function () use ($tagihan, $pathBaru) {
                $tagihan->update([
                    'bukti_transfer' => $pathBaru,
                    'tanggal_bayar'  => now()->toDateString(),
                    'status_tagihan' => 'menunggu_verifikasi',
                    'verified_by'    => null,
                    'verified_at'    => null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($pathBaru && Storage::disk('local')->exists($pathBaru)) {
                Storage::disk('local')->delete($pathBaru);
            }
            throw $e;
        }

        // Hapus file lama hanya setelah database berhasil diperbarui
        if ($fileLama && $fileLama !== $pathBaru) {
            if (Storage::disk('local')->exists($fileLama)) {
                Storage::disk('local')->delete($fileLama);
            }
            if (Storage::disk('public')->exists($fileLama)) {
                Storage::disk('public')->delete($fileLama);
            }
        }

        return back()->with('success', 'Bukti pembayaran listrik terkirim. Menunggu verifikasi admin.');
    }

    // ---------- Komplain fasilitas ----------

    public function komplainForm()
    {
        $sewa = $this->wajibSewaAktif()->load('kamar');

        return view('portal.komplain', compact('sewa'));
    }

    public function komplainStore(PortalKomplainRequest $request)
    {
        $sewa = $this->wajibSewaAktif();
        $validated = $request->validated();

        $path = $request->hasFile('foto_bukti')
            ? $request->file('foto_bukti')->store('foto-komplain', 'local')
            : null;

        try {
            DB::transaction(function () use ($sewa, $validated, $path) {
                KomplainFasilitas::create([
                    'sewa_id'           => $sewa->id,
                    'tanggal_lapor'     => now()->toDateString(),
                    'deskripsi_masalah' => $validated['deskripsi_masalah'],
                    'foto_bukti'        => $path,
                    'status_penanganan' => 'dilaporkan',
                ]);
            });
        } catch (\Throwable $e) {
            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('dashboard')->with('success', 'Komplain berhasil dikirim ke pengelola kos.');
    }
}
