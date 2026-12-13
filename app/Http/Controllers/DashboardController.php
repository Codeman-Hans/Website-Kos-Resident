<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\KomplainFasilitas;
use App\Models\PembayaranSewa;
use App\Models\Pengajuan;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use App\Services\SiklusSewaService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // --- Pemilik ---
        if ($user->isPemilik()) {
            $tahun = (int) request('tahun', date('Y'));
            if ($tahun < 2000 || $tahun > 2100) {
                $tahun = (int) date('Y');
            }

            $bulan = request('bulan', date('n'));
            if ($bulan !== 'semua') {
                $bulan = (int) $bulan;
                if ($bulan < 1 || $bulan > 12) {
                    $bulan = (int) date('n');
                }
            }

            $keuangan = PemilikController::hitungKeuangan($tahun, $bulan);

            // Statistik operasional kos
            $totalKamar        = Kamar::count();
            $kamarTerisi      = Kamar::where('status_kamar', 'terisi')->count();
            $kamarTersedia    = Kamar::where('status_kamar', 'tersedia')->count();
            $kamarMaintenance = Kamar::where('status_kamar', 'maintenance')->count();
            $persentaseOkupansi = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100, 1) : 0;
            $penghuniAktif    = Sewa::where('status_sewa', 'aktif')->count();
            $komplainAktif    = KomplainFasilitas::whereIn('status_penanganan', ['dilaporkan', 'diproses'])->count();
            $verifikasiMenunggu = PembayaranSewa::where('status_verifikasi', 'menunggu')->count()
                                + TagihanListrik::where('status_tagihan', 'menunggu_verifikasi')->count();

            return view('dashboard-pemilik', array_merge($keuangan, compact(
                'totalKamar',
                'kamarTerisi',
                'kamarTersedia',
                'kamarMaintenance',
                'persentaseOkupansi',
                'penghuniAktif',
                'komplainAktif',
                'verifikasiMenunggu'
            )));
        }

        // --- Admin ---
        if ($user->isAdmin()) {
            $totalKamar             = Kamar::count();
            $jumlahKamarTersedia    = Kamar::where('status_kamar', 'tersedia')->count();
            $jumlahKamarTerisi      = Kamar::where('status_kamar', 'terisi')->count();
            $jumlahKamarMaintenance = Kamar::where('status_kamar', 'maintenance')->count();
            $persentaseOkupansi     = $totalKamar > 0 ? round(($jumlahKamarTerisi / $totalKamar) * 100, 1) : 0;
            
            $totalPenghuniAktif     = Sewa::where('status_sewa', 'aktif')->distinct('penghuni_id')->count('penghuni_id');
            $pengajuanMenunggu      = Pengajuan::where('status_pengajuan', 'menunggu')->count();
            $pembayaranMenunggu     = PembayaranSewa::where('status_verifikasi', 'menunggu')->count();
            $komplainBelumSelesai   = KomplainFasilitas::whereIn('status_penanganan', ['dilaporkan', 'diproses'])->count();
            $totalPendapatan        = (float) PembayaranSewa::where('status_verifikasi', 'diterima')->sum('nominal');

            // Ringkasan Pembayaran untuk Grafik
            $pembayaranLunasCount   = PembayaranSewa::where('status_verifikasi', 'diterima')->count();
            $pembayaranDitolakCount = PembayaranSewa::where('status_verifikasi', 'ditolak')->count();

            // Monitoring Operasional Realtime
            $pengajuanTerbaru       = Pengajuan::with('kamar')->latest('id')->take(5)->get();
            $pembayaranTerbaru      = PembayaranSewa::with(['sewa.kamar', 'sewa.penghuni'])->latest('id')->take(5)->get();
            $komplainTerbaru        = KomplainFasilitas::with(['sewa.kamar', 'sewa.penghuni'])->latest('id')->take(5)->get();

            // Evaluasi siklus jatuh tempo & tunggakan sewa aktif
            $sewaJatuhTempo = [];
            try {
                $siklusService = app(SiklusSewaService::class);
                $sewaAktifList = Sewa::with(['kamar', 'penghuni'])->where('status_sewa', 'aktif')->get();
                foreach ($sewaAktifList as $sw) {
                    $cycles = $siklusService->evaluateContract($sw);
                    foreach ($cycles as $c) {
                        if (in_array($c['status'], [
                            SiklusSewaService::STATUS_JATUH_TEMPO_HARI_INI,
                            SiklusSewaService::STATUS_KURANG_BAYAR,
                            SiklusSewaService::STATUS_MENUNGGAK,
                            SiklusSewaService::STATUS_MENUNGGU_VERIFIKASI,
                        ], true) || str_starts_with($c['status'], SiklusSewaService::STATUS_MENUNGGAK)) {
                            $sewaJatuhTempo[] = [
                                'sewa' => $sw,
                                'cycle' => $c,
                            ];
                            break;
                        }
                    }
                    if (count($sewaJatuhTempo) >= 5) {
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // Fallback aman jika terjadi anomali siklus
                $sewaJatuhTempo = [];
            }

            return view('dashboard-admin', compact(
                'totalKamar',
                'jumlahKamarTersedia',
                'jumlahKamarTerisi',
                'jumlahKamarMaintenance',
                'persentaseOkupansi',
                'totalPenghuniAktif',
                'pengajuanMenunggu',
                'pembayaranMenunggu',
                'komplainBelumSelesai',
                'totalPendapatan',
                'pembayaranLunasCount',
                'pembayaranDitolakCount',
                'pengajuanTerbaru',
                'pembayaranTerbaru',
                'komplainTerbaru',
                'sewaJatuhTempo'
            ));
        }

        // --- Penghuni ---
        $penghuni  = $user->penghuni;
        $sewa      = $penghuni?->sewa()->where('status_sewa', 'aktif')->with('kamar')->first();
        $pembayaran = $sewa ? $sewa->pembayaran()->latest()->get() : collect();
        $tagihan   = $sewa ? $sewa->tagihanListrik()->latest()->get() : collect();
        $komplain  = $sewa ? $sewa->komplain()->latest()->get() : collect();

        return view('dashboard-penghuni', compact('penghuni', 'sewa', 'pembayaran', 'tagihan', 'komplain'));
    }
}
