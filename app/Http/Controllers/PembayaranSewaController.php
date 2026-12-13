<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranSewaRequest;
use App\Http\Requests\RekonsiliasiPembayaranRequest;
use App\Http\Requests\VerifikasiPembayaranSewaRequest;
use App\Models\PembayaranSewa;
use App\Models\RekonsiliasiPembayaran;
use App\Models\Sewa;
use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PembayaranSewaController extends Controller
{
    public function index()
    {
        $data = PembayaranSewa::with(['sewa.kamar', 'sewa.penghuni', 'verifiedBy'])
            ->latest('tanggal_bayar')
            ->latest('id')
            ->paginate(10);

        return view('pembayaran_sewa.index', compact('data'));
    }

    public function create()
    {
        $sewas = Sewa::with(['kamar', 'penghuni'])->where('status_sewa', 'aktif')->get();
        return view('pembayaran_sewa.create', compact('sewas'));
    }

    /** Catat siapa & kapan memverifikasi (kolom verified_by / verified_at di ERD). */
    private function jejakVerifikasi(array $validated, ?string $statusLama): array
    {
        $baru = $validated['status_verifikasi'];

        if ($baru !== $statusLama) {
            $validated['verified_by'] = $baru === 'menunggu' ? null : auth()->id();
            $validated['verified_at'] = $baru === 'menunggu' ? null : now();
        }

        return $validated;
    }

    public function store(PembayaranSewaRequest $request, SiklusSewaService $siklusService)
    {
        $validated = $request->validated();
        $mulai = Carbon::parse($validated['periode_mulai'])->toDateString();
        $selesai = Carbon::parse($validated['periode_selesai'])->toDateString();

        try {
            DB::transaction(function () use ($validated, $mulai, $selesai, $siklusService) {
                $sewa = Sewa::where('id', $validated['sewa_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $validated['nominal'] !== (int) $sewa->harga_sewa) {
                    throw new \RuntimeException('Nominal pembayaran harus tepat sama dengan harga sewa satu siklus.');
                }

                if (! $siklusService->isValidCycle($sewa, $mulai, $selesai)) {
                    throw new \RuntimeException('Periode pembayaran harus cocok persis dengan salah satu siklus sewa yang berlaku.');
                }

                $adaPembayaranSama = PembayaranSewa::where('sewa_id', $sewa->id)
                    ->whereDate('periode_mulai', $mulai)
                    ->whereDate('periode_selesai', $selesai)
                    ->lockForUpdate()
                    ->exists();

                if ($adaPembayaranSama) {
                    throw new \RuntimeException('Pembayaran untuk siklus ini pada kontrak sewa terpilih sudah pernah dicatat.');
                }

                $adaRekonsiliasi = RekonsiliasiPembayaran::where('sewa_id', $sewa->id)
                    ->whereDate('siklus_mulai', $mulai)
                    ->whereDate('siklus_selesai', $selesai)
                    ->lockForUpdate()
                    ->exists();

                if ($adaRekonsiliasi) {
                    throw new \RuntimeException('Siklus ini sudah ditempati oleh rekonsiliasi pembayaran historis.');
                }

                $payload = $this->jejakVerifikasi($validated, null);
                $payload['periode_mulai'] = $mulai;
                $payload['periode_selesai'] = $selesai;

                PembayaranSewa::create($payload);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['periode_mulai' => $e->getMessage()]);
        }

        return redirect()->route('pembayaran_sewa.index')->with('success', 'Pembayaran sewa berhasil ditambahkan.');
    }

    public function show(PembayaranSewa $pembayaran_sewa)
    {
        $pembayaran_sewa->load(['sewa.kamar', 'sewa.penghuni', 'verifiedBy']);
        return view('pembayaran_sewa.show', ['item' => $pembayaran_sewa]);
    }

    public function edit(PembayaranSewa $pembayaran_sewa)
    {
        $sewas = Sewa::with(['kamar', 'penghuni'])->get();
        return view('pembayaran_sewa.edit', array_merge(['item' => $pembayaran_sewa], compact('sewas')));
    }

    public function update(PembayaranSewaRequest $request, PembayaranSewa $pembayaran_sewa, SiklusSewaService $siklusService)
    {
        // bukti_transfer sengaja TIDAK bisa diubah admin: file diunggah penghuni lewat portal
        $validated = $request->validated();
        $mulai = Carbon::parse($validated['periode_mulai'])->toDateString();
        $selesai = Carbon::parse($validated['periode_selesai'])->toDateString();

        try {
            DB::transaction(function () use ($pembayaran_sewa, $validated, $mulai, $selesai, $siklusService) {
                $sewaIds = collect([(int) $pembayaran_sewa->sewa_id, (int) $validated['sewa_id']])
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $lockedSewas = Sewa::whereIn('id', $sewaIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $lockedPembayaran = PembayaranSewa::where('id', $pembayaran_sewa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingRekonsiliasi = RekonsiliasiPembayaran::where('pembayaran_sewa_id', $lockedPembayaran->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingRekonsiliasi) {
                    if (
                        (int) $validated['sewa_id'] !== (int) $lockedPembayaran->sewa_id
                        || $mulai !== Carbon::parse($lockedPembayaran->periode_mulai)->toDateString()
                        || $selesai !== Carbon::parse($lockedPembayaran->periode_selesai)->toDateString()
                        || (int) $validated['nominal'] !== (int) $lockedPembayaran->nominal
                        || $validated['status_verifikasi'] === 'ditolak'
                    ) {
                        throw new \RuntimeException('Pembayaran yang sudah direkonsiliasi tidak dapat diubah periode, nominal, kontrak, atau ditolak.');
                    }

                    $payload = $this->jejakVerifikasi($validated, $lockedPembayaran->status_verifikasi);
                    $lockedPembayaran->update($payload);
                    return;
                }

                $sewaTarget = $lockedSewas->get((int) $validated['sewa_id']);
                if (! $sewaTarget) {
                    throw new \RuntimeException('Kontrak sewa tidak ditemukan.');
                }

                if ((int) $validated['nominal'] !== (int) $sewaTarget->harga_sewa) {
                    throw new \RuntimeException('Nominal pembayaran harus tepat sama dengan harga sewa satu siklus.');
                }

                if (! $siklusService->isValidCycle($sewaTarget, $mulai, $selesai)) {
                    throw new \RuntimeException('Periode pembayaran harus cocok persis dengan salah satu siklus sewa yang berlaku.');
                }

                $bentrokLain = PembayaranSewa::where('sewa_id', $sewaTarget->id)
                    ->where('id', '!=', $lockedPembayaran->id)
                    ->whereDate('periode_mulai', $mulai)
                    ->whereDate('periode_selesai', $selesai)
                    ->lockForUpdate()
                    ->exists();

                if ($bentrokLain) {
                    throw new \RuntimeException('Pembayaran untuk siklus ini pada kontrak sewa terpilih sudah pernah dicatat.');
                }

                $adaRekonsiliasiLain = RekonsiliasiPembayaran::where('sewa_id', $sewaTarget->id)
                    ->whereDate('siklus_mulai', $mulai)
                    ->whereDate('siklus_selesai', $selesai)
                    ->lockForUpdate()
                    ->exists();

                if ($adaRekonsiliasiLain) {
                    throw new \RuntimeException('Siklus ini sudah ditempati oleh rekonsiliasi pembayaran historis lain.');
                }

                $payload = $this->jejakVerifikasi($validated, $lockedPembayaran->status_verifikasi);
                $payload['periode_mulai'] = $mulai;
                $payload['periode_selesai'] = $selesai;
                $lockedPembayaran->update($payload);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['periode_mulai' => $e->getMessage()]);
        }

        return redirect()->route('pembayaran_sewa.index')->with('success', 'Pembayaran sewa berhasil diperbarui.');
    }

    /**
     * Aksi cepat Admin untuk verifikasi/tolak bukti pembayaran sewa.
     * Urutan lock konsisten: Sewa -> PembayaranSewa -> RekonsiliasiPembayaran.
     */
    public function verifikasi(VerifikasiPembayaranSewaRequest $request, PembayaranSewa $pembayaran_sewa)
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($pembayaran_sewa, $validated) {
                Sewa::where('id', $pembayaran_sewa->sewa_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPembayaran = PembayaranSewa::where('id', $pembayaran_sewa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $rekonsiliasi = RekonsiliasiPembayaran::where('pembayaran_sewa_id', $lockedPembayaran->id)
                    ->lockForUpdate()
                    ->first();

                if ($rekonsiliasi && $validated['status_verifikasi'] === 'ditolak') {
                    throw new \RuntimeException('Pembayaran yang sudah direkonsiliasi tidak dapat ditolak karena akan merusak konsistensi rekonsiliasi.');
                }

                $catatanFinal = $this->susunCatatanVerifikasi(
                    $lockedPembayaran->catatan_admin,
                    $validated['status_verifikasi'],
                    $validated['catatan_admin'] ?? null
                );

                $lockedPembayaran->update([
                    'status_verifikasi' => $validated['status_verifikasi'],
                    'catatan_admin'     => $catatanFinal,
                    'verified_by'       => auth()->id(),
                    'verified_at'       => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $statusText = $validated['status_verifikasi'] === 'diterima' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Pembayaran sewa berhasil {$statusText}.");
    }

    /**
     * Mempertahankan blok [Riwayat Penolakan: ...] yang sudah ada dan membedakan
     * catatan aktif terbaru secara jelas.
     */
    private function susunCatatanVerifikasi(?string $catatanLama, string $statusBaru, ?string $catatanInput): ?string
    {
        $riwayatBlocks = [];
        foreach (preg_split("/\r\n|\r|\n/", (string) $catatanLama) as $line) {
            $line = trim($line);
            if ($line !== '' && str_starts_with($line, '[Riwayat Penolakan:')) {
                $riwayatBlocks[] = $line;
            }
        }

        $input = trim((string) $catatanInput);

        if ($statusBaru === 'ditolak') {
            if ($riwayatBlocks !== []) {
                if ($input !== '') {
                    $riwayatBlocks[] = 'Catatan Terbaru: ' . $input;
                }
                return implode("\n", $riwayatBlocks);
            }

            return $input !== '' ? $input : null;
        }

        // Status diterima: pertahankan riwayat penolakan sebelumnya bila ada
        if ($riwayatBlocks !== []) {
            if ($input !== '') {
                $riwayatBlocks[] = 'Catatan Verifikasi: ' . $input;
            }
            return implode("\n", $riwayatBlocks);
        }

        return $input !== '' ? $input : null;
    }

    /**
     * Rekonsiliasi & koreksi pemetaan pembayaran historis ke siklus anniversary.
     * Urutan lock konsisten: Sewa -> PembayaranSewa -> RekonsiliasiPembayaran.
     */
    public function rekonsiliasi(
        RekonsiliasiPembayaranRequest $request,
        PembayaranSewa $pembayaran_sewa,
        SiklusSewaService $siklusService
    ) {
        $validated = $request->validated();
        $siklusMulai = Carbon::parse($validated['siklus_mulai'])->toDateString();
        $siklusSelesai = Carbon::parse($validated['siklus_selesai'])->toDateString();
        $isKoreksi = false;

        try {
            DB::transaction(function () use ($pembayaran_sewa, $validated, $siklusMulai, $siklusSelesai, $siklusService, &$isKoreksi) {
                $sewaId = (int) $pembayaran_sewa->sewa_id;

                $sewa = Sewa::where('id', $sewaId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedPembayaran = PembayaranSewa::where('id', $pembayaran_sewa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $lockedPembayaran->sewa_id !== (int) $sewa->id) {
                    throw new \RuntimeException('Kontrak sewa pada data pembayaran tidak konsisten.');
                }

                $existingRekonsiliasi = RekonsiliasiPembayaran::where('pembayaran_sewa_id', $lockedPembayaran->id)
                    ->lockForUpdate()
                    ->first();

                if (! $siklusService->isValidCycle($sewa, $siklusMulai, $siklusSelesai)) {
                    throw new \RuntimeException('Siklus target tidak valid untuk kontrak sewa ini.');
                }

                // Cek benturan dengan pembayaran aktif (exact match) lain pada siklus target
                $bentrokExactMatch = PembayaranSewa::where('sewa_id', $sewa->id)
                    ->where('id', '!=', $lockedPembayaran->id)
                    ->whereDate('periode_mulai', $siklusMulai)
                    ->whereDate('periode_selesai', $siklusSelesai)
                    ->whereIn('status_verifikasi', ['diterima', 'menunggu'])
                    ->lockForUpdate()
                    ->exists();

                if ($bentrokExactMatch) {
                    throw new \RuntimeException('Siklus ini sudah memiliki pembayaran aktif (exact match). Satu siklus hanya boleh memiliki satu pembayaran yang diakui.');
                }

                // Cek benturan dengan rekonsiliasi lain pada siklus target
                $bentrokRekonsiliasi = RekonsiliasiPembayaran::where('sewa_id', $sewa->id)
                    ->whereDate('siklus_mulai', $siklusMulai)
                    ->whereDate('siklus_selesai', $siklusSelesai)
                    ->when($existingRekonsiliasi, fn ($q) => $q->where('id', '!=', $existingRekonsiliasi->id))
                    ->lockForUpdate()
                    ->exists();

                if ($bentrokRekonsiliasi) {
                    throw new \RuntimeException('Siklus target sudah ditempati oleh rekonsiliasi pembayaran lain.');
                }

                if (! $existingRekonsiliasi) {
                    RekonsiliasiPembayaran::create([
                        'sewa_id'             => $sewa->id,
                        'pembayaran_sewa_id'  => $lockedPembayaran->id,
                        'siklus_mulai'        => $siklusMulai,
                        'siklus_selesai'      => $siklusSelesai,
                        'catatan_pemeriksaan' => $validated['catatan_pemeriksaan'],
                        'diperiksa_oleh'      => auth()->id(),
                        'diperiksa_at'        => now(),
                    ]);
                } else {
                    $isKoreksi = true;
                    $riwayat = is_array($existingRekonsiliasi->riwayat_koreksi)
                        ? $existingRekonsiliasi->riwayat_koreksi
                        : [];

                    $riwayat[] = [
                        'koreksi_ke'        => count($riwayat) + 1,
                        'diperiksa_oleh'    => auth()->id(),
                        'nama_admin'        => auth()->user()->nama,
                        'diperiksa_at'      => now()->toIso8601String(),
                        'alasan_koreksi'    => $validated['catatan_pemeriksaan'],
                        'siklus_sebelumnya' => [
                            'siklus_mulai'   => Carbon::parse($existingRekonsiliasi->siklus_mulai)->toDateString(),
                            'siklus_selesai' => Carbon::parse($existingRekonsiliasi->siklus_selesai)->toDateString(),
                        ],
                        'siklus_baru'       => [
                            'siklus_mulai'   => $siklusMulai,
                            'siklus_selesai' => $siklusSelesai,
                        ],
                    ];

                    $existingRekonsiliasi->update([
                        'siklus_mulai'        => $siklusMulai,
                        'siklus_selesai'      => $siklusSelesai,
                        'catatan_pemeriksaan' => $validated['catatan_pemeriksaan'],
                        'riwayat_koreksi'     => $riwayat,
                        'diperiksa_oleh'      => auth()->id(),
                        'diperiksa_at'        => now(),
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors(['siklus_mulai' => $e->getMessage()]);
        }

        return redirect()->route('monitoring.pembayaran')->with(
            'success',
            $isKoreksi
                ? 'Koreksi rekonsiliasi pembayaran berhasil disimpan.'
                : 'Rekonsiliasi pembayaran historis berhasil disimpan.'
        );
    }

    public function destroy(PembayaranSewa $pembayaran_sewa)
    {
        $bukti = $pembayaran_sewa->bukti_transfer;
        $pembayaran_sewa->delete();

        if ($bukti) {
            if (Storage::disk('local')->exists($bukti)) {
                Storage::disk('local')->delete($bukti);
            }
            if (Storage::disk('public')->exists($bukti)) {
                Storage::disk('public')->delete($bukti);
            }
        }

        return redirect()->route('pembayaran_sewa.index')->with('success', 'Pembayaran sewa berhasil dihapus.');
    }
}
