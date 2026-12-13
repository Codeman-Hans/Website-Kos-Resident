<?php

namespace App\Http\Controllers;

use App\Helpers\WhatsAppHelper;
use App\Http\Requests\CheckoutSewaRequest;
use App\Http\Requests\SewaRequest;
use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use App\Services\SiklusSewaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SewaController extends Controller
{
    public function index()
    {
        $data = Sewa::with(['kamar', 'penghuni', 'pengajuan'])->latest()->paginate(10);
        return view('sewa.index', compact('data'));
    }

    public function create()
    {
        // Pengajuan yang belum memiliki kontrak sewa
        $pengajuans = Pengajuan::whereDoesntHave('sewa')->orderBy('id', 'desc')->get();
        // Kamar yang tersedia
        $kamars     = Kamar::where('status_kamar', 'tersedia')->orderBy('nomor_kamar')->get();
        $penghunis  = Penghuni::orderBy('nama_lengkap')->get();

        return view('sewa.create', compact('pengajuans', 'kamars', 'penghunis'));
    }

    public function store(SewaRequest $request)
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($validated) {
                $penghuni = Penghuni::where('id', $validated['penghuni_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $kamar = Kamar::where('id', $validated['kamar_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($validated['status_sewa'] === 'aktif') {
                    if ($kamar->status_kamar === 'maintenance') {
                        throw new \RuntimeException('Kamar sedang dalam masa pemeliharaan (maintenance) dan tidak dapat disewakan.');
                    }

                    $adaSewaAktifLain = Sewa::where('kamar_id', $kamar->id)
                        ->where('status_sewa', 'aktif')
                        ->lockForUpdate()
                        ->exists();

                    if ($adaSewaAktifLain) {
                        throw new \RuntimeException('Kamar ini masih memiliki kontrak sewa aktif lain.');
                    }
                }

                $sewa = Sewa::create($validated);

                // Sinkronisasi status kamar & reaktivasi akun penghuni jika sewa baru aktif
                if ($sewa->status_sewa === 'aktif') {
                    if ($kamar->status_kamar === 'tersedia') {
                        $kamar->update(['status_kamar' => 'terisi']);
                    }

                    $this->aktifkanAkunPenghuni($penghuni);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['status_sewa' => $e->getMessage()]);
        }

        return redirect()->route('sewa.index')->with('success', 'Kontrak sewa berhasil ditambahkan.');
    }

    public function show(Sewa $sewa)
    {
        $sewa->load(['kamar', 'penghuni.user', 'pengajuan', 'pembayaran', 'tagihanListrik', 'komplain']);
        return view('sewa.show', ['item' => $sewa]);
    }

    public function edit(Sewa $sewa)
    {
        $pengajuans = Pengajuan::where(function ($q) use ($sewa) {
            $q->whereDoesntHave('sewa')->orWhere('id', $sewa->pengajuan_id);
        })->get();

        $kamars    = Kamar::orderBy('nomor_kamar')->get();
        $penghunis = Penghuni::orderBy('nama_lengkap')->get();

        return view('sewa.edit', array_merge(['item' => $sewa], compact('pengajuans', 'kamars', 'penghunis')));
    }

    public function update(SewaRequest $request, Sewa $sewa)
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($sewa, $validated) {
                $penghuniIdBaru = (int) $validated['penghuni_id'];
                $penghuniIds = collect([(int) $sewa->penghuni_id, $penghuniIdBaru])
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $lockedPenghunis = Penghuni::whereIn('id', $penghuniIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $lockedSewa = Sewa::where('id', $sewa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $statusLama = $lockedSewa->status_sewa;
                $statusBaru = $validated['status_sewa'];
                $kamarIdLama = (int) $lockedSewa->kamar_id;
                $kamarIdBaru = (int) $validated['kamar_id'];
                $penghuniIdLama = (int) $lockedSewa->penghuni_id;

                if ($statusLama === 'aktif' && $statusBaru === 'selesai') {
                    throw new \RuntimeException('Penutupan kontrak sewa aktif hanya dapat dilakukan melalui aksi Checkout Resmi.');
                }

                $kamarIds = collect([$kamarIdLama, $kamarIdBaru])
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $lockedKamars = Kamar::whereIn('id', $kamarIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $kamarBaru = $lockedKamars->get($kamarIdBaru);
                $kamarLama = $lockedKamars->get($kamarIdLama);

                if ($statusBaru === 'aktif') {
                    if ($kamarBaru && $kamarBaru->status_kamar === 'maintenance') {
                        throw new \RuntimeException('Kamar sedang dalam masa pemeliharaan (maintenance) dan tidak dapat diaktifkan kontrak sewanya.');
                    }

                    $adaSewaAktifLain = Sewa::where('kamar_id', $kamarIdBaru)
                        ->where('status_sewa', 'aktif')
                        ->where('id', '!=', $lockedSewa->id)
                        ->lockForUpdate()
                        ->exists();

                    if ($adaSewaAktifLain) {
                        throw new \RuntimeException('Kamar ini masih memiliki kontrak sewa aktif lain.');
                    }
                }

                $lockedSewa->update($validated);

                // Sinkronisasi status kamar saat kamar berubah pada kontrak aktif atau saat reaktivasi
                if ($statusBaru === 'aktif') {
                    if ($kamarBaru && $kamarBaru->status_kamar === 'tersedia') {
                        $kamarBaru->update(['status_kamar' => 'terisi']);
                    }

                    if ($kamarIdLama !== $kamarIdBaru && $kamarLama && $kamarLama->status_kamar === 'terisi') {
                        $masihAdaAktifDiKamarLama = Sewa::where('kamar_id', $kamarIdLama)
                            ->where('status_sewa', 'aktif')
                            ->exists();

                        if (! $masihAdaAktifDiKamarLama) {
                            $kamarLama->update(['status_kamar' => 'tersedia']);
                        }
                    }

                    $penghuniBaru = $lockedPenghunis->get($penghuniIdBaru);
                    if ($penghuniBaru) {
                        $this->aktifkanAkunPenghuni($penghuniBaru);
                    }
                }

                // Jika penghuni berubah, evaluasi ulang keanggotaan aktif penghuni lama
                if ($penghuniIdLama !== $penghuniIdBaru) {
                    $penghuniLama = $lockedPenghunis->get($penghuniIdLama);
                    if ($penghuniLama) {
                        $this->nonaktifkanAkunJikaTidakAdaSewaAktif($penghuniLama);
                    }
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['status_sewa' => $e->getMessage()]);
        }

        return redirect()->route('sewa.index')->with('success', 'Kontrak sewa berhasil diperbarui.');
    }

    /**
     * Aksi resmi Checkout Penghuni (satu-satunya jalur menutup sewa aktif -> selesai).
     * Urutan lock konsisten: Penghuni -> Sewa -> Kamar.
     */
    public function checkout(CheckoutSewaRequest $request, Sewa $sewa)
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($sewa, $validated) {
                $penghuni = Penghuni::where('id', $sewa->penghuni_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedSewa = Sewa::where('id', $sewa->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $lockedSewa->penghuni_id !== (int) $penghuni->id) {
                    throw new \RuntimeException('Data penghuni pada kontrak telah berubah. Silakan ulangi proses checkout.');
                }

                if ($lockedSewa->status_sewa !== 'aktif') {
                    throw new \RuntimeException('Kontrak sewa ini sudah berstatus selesai dan tidak dapat di-checkout ulang.');
                }

                $lockedSewa->update([
                    'status_sewa'      => 'selesai',
                    'tanggal_checkout' => $validated['tanggal_checkout'],
                    'catatan_checkout' => $validated['catatan_checkout'] ?? null,
                ]);

                $kamar = Kamar::where('id', $lockedSewa->kamar_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $kamar->update(['status_kamar' => 'maintenance']);

                $this->nonaktifkanAkunJikaTidakAdaSewaAktif($penghuni);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sewa.show', $sewa->id)
            ->with('success', 'Checkout penghuni berhasil diproses. Status kamar kini otomatis menjadi maintenance.');
    }

    private function aktifkanAkunPenghuni(Penghuni $penghuni): void
    {
        if (! $penghuni->user_id) {
            return;
        }

        User::where('id', $penghuni->user_id)
            ->where('is_active', false)
            ->update(['is_active' => true]);
    }

    private function nonaktifkanAkunJikaTidakAdaSewaAktif(Penghuni $penghuni): void
    {
        $sisaSewaAktif = Sewa::where('penghuni_id', $penghuni->id)
            ->where('status_sewa', 'aktif')
            ->count();

        if ($sisaSewaAktif > 0 || ! $penghuni->user_id) {
            return;
        }

        $user = User::where('id', $penghuni->user_id)
            ->lockForUpdate()
            ->first();

        if ($user) {
            $user->forceFill([
                'is_active'      => false,
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }
        }
    }

    /**
     * Halaman Monitoring Jatuh Tempo & Siklus Pembayaran khusus Admin.
     */
    public function monitoringPembayaran(SiklusSewaService $siklusService)
    {
        $sewas = Sewa::with([
                'kamar',
                'penghuni',
                'pembayaran.rekonsiliasi.diperiksaOleh',
            ])
            ->orderByRaw("CASE WHEN status_sewa = 'aktif' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        $monitoringItems = $sewas->map(function (Sewa $sewa) use ($siklusService) {
            $cycles = collect($siklusService->evaluateContract($sewa))->map(function (array $cycle) use ($sewa) {
                $periodeLabel = Carbon::parse($cycle['periode_mulai'])->format('d M Y')
                    . ' - '
                    . Carbon::parse($cycle['periode_selesai'])->format('d M Y');

                $waUrl = null;
                if ($cycle['status'] === SiklusSewaService::STATUS_JATUH_TEMPO_HARI_INI) {
                    $waUrl = WhatsAppHelper::reminderJatuhTempo($sewa, $periodeLabel, $cycle['kewajiban']);
                } elseif (str_starts_with($cycle['status'], SiklusSewaService::STATUS_MENUNGGAK)) {
                    $waUrl = WhatsAppHelper::reminderTunggakan($sewa, $periodeLabel, $cycle['kewajiban'], $cycle['hari_terlambat']);
                } elseif ($cycle['status'] === SiklusSewaService::STATUS_KURANG_BAYAR) {
                    $waUrl = WhatsAppHelper::reminderKurangBayar($sewa, $periodeLabel, $cycle['total_diterima'], $cycle['kewajiban']);
                }

                $cycle['periode_label'] = $periodeLabel;
                $cycle['wa_url'] = $waUrl;

                return $cycle;
            })->values();

            $cycleOptions = $cycles->map(fn (array $c) => [
                'siklus_mulai'   => $c['periode_mulai'],
                'siklus_selesai' => $c['periode_selesai'],
                'label'          => $c['periode_label'],
            ])->values();

            return [
                'sewa'          => $sewa,
                'cycles'        => $cycles,
                'cycle_options' => $cycleOptions,
            ];
        });

        return view('sewa.monitoring', compact('monitoringItems'));
    }

    public function destroy(Sewa $sewa)
    {
        // Guard 1: Sewa aktif tidak boleh dihapus
        if ($sewa->status_sewa === 'aktif') {
            return back()->with('error', 'Kontrak sewa yang masih aktif tidak dapat dihapus. Ubah status kontrak menjadi selesai terlebih dahulu.');
        }

        // Guard 2: Sewa yang memiliki riwayat transaksi/laporan tidak boleh dihapus
        $memilikiRiwayat = $sewa->pembayaran()->exists()
            || $sewa->tagihanListrik()->exists()
            || $sewa->komplain()->exists();

        if ($memilikiRiwayat) {
            return back()->with('error', 'Kontrak sewa tidak dapat dihapus karena memiliki riwayat pembayaran, tagihan listrik, atau komplain fasilitas. Riwayat ini dilindungi untuk integritas pelaporan kos.');
        }

        $sewa->delete();
        return redirect()->route('sewa.index')->with('success', 'Kontrak sewa berhasil dihapus.');
    }
}
