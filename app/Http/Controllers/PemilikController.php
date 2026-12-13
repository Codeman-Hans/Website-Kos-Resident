<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminUserRequest;
use App\Models\Kamar;
use App\Models\PembayaranSewa;
use App\Models\PengeluaranKos;
use App\Models\Penghuni;
use App\Models\TagihanListrik;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PemilikController extends Controller
{
    /**
     * Hitung ringkasan keuangan laba-rugi berbasis kas terealisasi.
     * Hanya menghitung pembayaran_sewa status 'diterima' dan tagihan_listrik status 'lunas'.
     */
    public static function hitungKeuangan(int $tahun, string|int $bulan = 'semua'): array
    {
        // 1. Pemasukan Sewa (Hanya yang berstatus 'diterima')
        $querySewa = PembayaranSewa::with(['sewa.kamar', 'sewa.penghuni.user'])
            ->where('status_verifikasi', 'diterima')
            ->whereYear('tanggal_bayar', $tahun);

        if ($bulan !== 'semua') {
            $querySewa->whereMonth('tanggal_bayar', (int) $bulan);
        }
        $daftarSewa = $querySewa->latest('tanggal_bayar')->get();
        $totalSewa  = (int) $daftarSewa->sum('nominal');

        // 2. Pemasukan Listrik (Hanya yang berstatus 'lunas')
        // Dasar tanggal: tanggal_bayar (tanggal kas terealisasi).
        // Sejak verifikasi diperbaiki, tagihan 'lunas' selalu memiliki tanggal_bayar.
        // Tagihan 'lunas' dengan tanggal_bayar null (data historis sebelum perbaikan)
        // dikecualikan dari laporan periodik karena tanggal penerimaan kasnya tidak diketahui —
        // ditampilkan sebagai catatan tersendiri pada laporan.
        $queryListrik = TagihanListrik::with(['sewa.kamar', 'sewa.penghuni.user'])
            ->where('status_tagihan', 'lunas')
            ->whereNotNull('tanggal_bayar')
            ->whereYear('tanggal_bayar', $tahun);

        if ($bulan !== 'semua') {
            $queryListrik->whereMonth('tanggal_bayar', (int) $bulan);
        }
        $daftarListrik = $queryListrik->latest('tanggal_bayar')->latest('id')->get();
        $totalListrik  = (int) $daftarListrik->sum('nominal_tagihan');

        // Total Pemasukan Keseluruhan
        $totalPemasukan = $totalSewa + $totalListrik;

        // 3. Pengeluaran Operasional Kos
        $queryPengeluaran = PengeluaranKos::with('user')
            ->whereYear('tanggal', $tahun);

        if ($bulan !== 'semua') {
            $queryPengeluaran->whereMonth('tanggal', (int) $bulan);
        }
        $daftarPengeluaran = $queryPengeluaran->latest('tanggal')->latest('id')->get();
        $totalPengeluaran  = (int) $daftarPengeluaran->sum('nominal');

        // 4. Laba / Rugi Bersih
        $labaRugi = $totalPemasukan - $totalPengeluaran;

        // 5. Tren 12 Bulan (Januari s.d. Desember pada tahun terpilih)
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $trenBulanan = [];
        for ($m = 1; $m <= 12; $m++) {
            $sewaBulan = (int) PembayaranSewa::where('status_verifikasi', 'diterima')
                ->whereYear('tanggal_bayar', $tahun)
                ->whereMonth('tanggal_bayar', $m)
                ->sum('nominal');

            $listrikBulan = (int) TagihanListrik::where('status_tagihan', 'lunas')
                ->whereNotNull('tanggal_bayar')
                ->whereYear('tanggal_bayar', $tahun)
                ->whereMonth('tanggal_bayar', $m)
                ->sum('nominal_tagihan');

            $pengeluaranBulan = (int) PengeluaranKos::whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $m)
                ->sum('nominal');

            $pemasukanBulan = $sewaBulan + $listrikBulan;

            $trenBulanan[$m] = [
                'nama'             => $namaBulan[$m],
                'pemasukan_sewa'   => $sewaBulan,
                'pemasukan_listrik'=> $listrikBulan,
                'total_pemasukan'  => $pemasukanBulan,
                'pengeluaran'      => $pengeluaranBulan,
                'laba_rugi'        => $pemasukanBulan - $pengeluaranBulan,
            ];
        }

        // Catatan Data Historis: Tagihan listrik lunas tanpa tanggal bayar
        $listrikTanpaTanggalCount = TagihanListrik::where('status_tagihan', 'lunas')
            ->whereNull('tanggal_bayar')
            ->count();
        $listrikTanpaTanggalNominal = (int) TagihanListrik::where('status_tagihan', 'lunas')
            ->whereNull('tanggal_bayar')
            ->sum('nominal_tagihan');

        return [
            'tahun'                      => $tahun,
            'bulan'                      => $bulan,
            'namaBulan'                  => $namaBulan,
            'totalSewa'                  => $totalSewa,
            'totalListrik'               => $totalListrik,
            'totalPemasukan'             => $totalPemasukan,
            'totalPengeluaran'           => $totalPengeluaran,
            'labaRugi'                   => $labaRugi,
            'daftarSewa'                 => $daftarSewa,
            'daftarListrik'              => $daftarListrik,
            'daftarPengeluaran'          => $daftarPengeluaran,
            'trenBulanan'                => $trenBulanan,
            'listrikTanpaTanggalCount'   => $listrikTanpaTanggalCount,
            'listrikTanpaTanggalNominal' => $listrikTanpaTanggalNominal,
        ];
    }

    /**
     * Halaman Laporan Keuangan Terinci untuk Pemilik Kos.
     */
    public function laporan(Request $request)
    {
        $tahun = (int) $request->input('tahun', date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $bulan = $request->input('bulan', date('n'));
        if ($bulan !== 'semua') {
            $bulan = (int) $bulan;
            if ($bulan < 1 || $bulan > 12) {
                $bulan = (int) date('n');
            }
        }

        $data = self::hitungKeuangan($tahun, $bulan);

        return view('pemilik.laporan', $data);
    }

    /**
     * Rekap Seluruh Data Kamar (Read-only).
     */
    public function rekapKamar()
    {
        $kamar = Kamar::with(['sewa' => function ($q) {
            $q->where('status_sewa', 'aktif')->with('penghuni.user');
        }])->orderBy('nomor_kamar')->get();

        $totalKamar       = $kamar->count();
        $kamarTerisi     = $kamar->where('status_kamar', 'terisi')->count();
        $kamarTersedia   = $kamar->where('status_kamar', 'tersedia')->count();
        $kamarMaintenance= $kamar->where('status_kamar', 'maintenance')->count();
        $persentaseOkupansi = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100, 1) : 0;

        return view('pemilik.kamar', compact(
            'kamar',
            'totalKamar',
            'kamarTerisi',
            'kamarTersedia',
            'kamarMaintenance',
            'persentaseOkupansi'
        ));
    }

    /**
     * Rekap Seluruh Data Penghuni (Read-only).
     */
    public function rekapPenghuni()
    {
        $penghuni = Penghuni::with(['user', 'sewa' => function ($q) {
            $q->latest('tanggal_mulai')->with('kamar');
        }])->orderBy('nama_lengkap')->get();

        return view('pemilik.penghuni', compact('penghuni'));
    }

    // ==========================================
    // KELOLA AKUN ADMIN (Khusus Role Pemilik)
    // ==========================================

    public function adminIndex()
    {
        $admins = User::where('role', 'admin')
            ->latest()
            ->paginate(10);

        return view('pemilik.admin.index', compact('admins'));
    }

    public function adminCreate()
    {
        return view('pemilik.admin.create');
    }

    public function adminStore(AdminUserRequest $request)
    {
        $validated = $request->validated();

        User::create([
            'nama'                  => $validated['nama'],
            'email'                 => $validated['email'],
            'password'              => Hash::make($validated['password']),
            'role'                  => 'admin', // Mutlak ditentukan server
            'is_active'             => $request->boolean('is_active', true),
            'force_change_password' => true,    // Wajib ganti password pertama kali
        ]);

        return redirect()->route('pemilik.admin.index')
            ->with('success', "Akun admin {$validated['nama']} berhasil dibuat. Password awal wajib diganti saat admin login pertama kali.");
    }

    public function adminEdit(User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(404, 'Akun admin tidak ditemukan.');
        }

        return view('pemilik.admin.edit', compact('admin'));
    }

    public function adminUpdate(AdminUserRequest $request, User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(404, 'Akun admin tidak ditemukan.');
        }

        $validated = $request->validated();

        $dataUpdate = [
            'nama'      => $validated['nama'],
            'email'     => $validated['email'],
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($validated['password'])) {
            $dataUpdate['password'] = Hash::make($validated['password']);
        }

        $admin->update($dataUpdate);

        return redirect()->route('pemilik.admin.index')
            ->with('success', "Data akun admin {$admin->nama} berhasil diperbarui.");
    }

    public function adminToggleActive(User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(404, 'Akun admin tidak ditemukan.');
        }

        // Pemilik tidak boleh menonaktifkan akun sendiri
        if ($admin->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $admin->is_active = ! $admin->is_active;
        $admin->save();

        $statusText = $admin->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun admin {$admin->nama} berhasil {$statusText}.");
    }
}
