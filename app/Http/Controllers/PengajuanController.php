<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengajuanAdminRequest;
use App\Models\Kamar;
use App\Models\Pengajuan;
use App\Models\Penghuni;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PengajuanController extends Controller
{
    public function index()
    {
        $data = Pengajuan::with(['kamar', 'diprosesOleh'])->latest()->paginate(10);
        return view('pengajuan.index', compact('data'));
    }

    public function create()
    {
        $kamars = Kamar::where('status_kamar', 'tersedia')->orderBy('nomor_kamar')->get();
        return view('pengajuan.create', compact('kamars'));
    }

    public function store(PengajuanAdminRequest $request)
    {
        $validated = $request->validated();

        // Pengajuan baru SELALU berstatus menunggu.
        // Persetujuan hanya lewat tombol ACC supaya akun + kontrak sewa ikut terbentuk secara atomik.
        $validated['status_pengajuan']  = 'menunggu';
        $validated['diproses_oleh']     = null;
        $validated['diproses_at']       = null;

        Pengajuan::create($validated);

        return redirect()->route('pengajuan.index')->with('success', 'Pengajuan Sewa berhasil ditambahkan.');
    }

    public function show(Pengajuan $pengajuan)
    {
        $pengajuan->load(['kamar', 'diprosesOleh', 'sewa.penghuni']);
        return view('pengajuan.show', ['item' => $pengajuan]);
    }

    public function edit(Pengajuan $pengajuan)
    {
        if ($pengajuan->status_pengajuan === 'disetujui') {
            return redirect()->route('pengajuan.index')
                ->with('error', 'Pengajuan yang sudah disetujui tidak bisa diubah karena akun penghuni & kontrak sewa sudah dibuat.');
        }

        $kamars = Kamar::orderBy('nomor_kamar')->get();
        return view('pengajuan.edit', array_merge(['item' => $pengajuan], compact('kamars')));
    }

    public function update(PengajuanAdminRequest $request, Pengajuan $pengajuan)
    {
        if ($pengajuan->status_pengajuan === 'disetujui') {
            return redirect()->route('pengajuan.index')
                ->with('error', 'Pengajuan yang sudah disetujui tidak bisa diubah karena akun penghuni & kontrak sewa sudah dibuat.');
        }

        $validated = $request->validated();

        if ($validated['status_pengajuan'] === 'ditolak') {
            $validated['diproses_oleh'] = auth()->id();
            $validated['diproses_at']   = now();
        } else {
            $validated['diproses_oleh'] = null;
            $validated['diproses_at']   = null;
        }

        $pengajuan->update($validated);

        return redirect()->route('pengajuan.index')->with('success', 'Pengajuan Sewa berhasil diperbarui.');
    }

    public function destroy(Pengajuan $pengajuan)
    {
        if ($pengajuan->status_pengajuan === 'disetujui' || $pengajuan->sewa()->exists()) {
            return back()->with('error', 'Pengajuan yang sudah disetujui tidak bisa dihapus karena sudah terhubung ke kontrak sewa.');
        }

        $pengajuan->delete();
        return redirect()->route('pengajuan.index')->with('success', 'Pengajuan Sewa berhasil dihapus.');
    }

    /**
     * ACC otomatis dalam SATU transaksi database atomik:
     * Kunci baris -> verifikasi ulang -> buat akun user (role penghuni) -> penghuni -> sewa -> update status kamar & pengajuan.
     * Mencegah pemrosesan ganda, sewa aktif ganda, dan inkonsistensi data.
     */
    public function acc(Pengajuan $pengajuan)
    {
        $admin = auth()->user();

        try {
            $akun = DB::transaction(function () use ($pengajuan, $admin) {
                // Kunci baris pengajuan untuk update (mencegah double click / concurrent request)
                $p = Pengajuan::lockForUpdate()->findOrFail($pengajuan->id);

                if ($p->status_pengajuan !== 'menunggu') {
                    throw new \RuntimeException('Pengajuan ini sudah diproses sebelumnya (status: ' . $p->status_pengajuan . ').');
                }

                // Kunci baris kamar untuk update
                $kamar = Kamar::lockForUpdate()->findOrFail($p->kamar_id);

                if ($kamar->status_kamar !== 'tersedia') {
                    throw new \RuntimeException("Kamar {$kamar->nomor_kamar} sudah tidak tersedia (status saat ini: {$kamar->status_kamar}).");
                }

                // Periksa apakah kamar sedang memiliki sewa aktif lain
                $adaSewaAktif = Sewa::where('kamar_id', $kamar->id)->where('status_sewa', 'aktif')->exists();
                if ($adaSewaAktif) {
                    throw new \RuntimeException("Kamar {$kamar->nomor_kamar} masih memiliki kontrak sewa aktif lain.");
                }

                $email = $p->email ?: $p->no_hp . '@koskos.com';

                if (User::where('email', $email)->exists()) {
                    throw new \RuntimeException("Email {$email} sudah digunakan oleh akun lain. Ubah email pada pengajuan ini terlebih dahulu.");
                }

                // Password acak sementara
                $passwordSementara = Str::random(8);

                $user = User::create([
                    'nama'                  => $p->nama_calon,
                    'email'                 => $email,
                    'password'              => Hash::make($passwordSementara),
                    'role'                  => 'penghuni',
                    'is_active'             => true,
                    'force_change_password' => true,
                ]);

                $penghuni = Penghuni::create([
                    'user_id'        => $user->id,
                    'nama_lengkap'   => $p->nama_calon,
                    // NIK bersifat UNIQUE; placeholder dibuat unik per pengajuan dan jelas bukan NIK resmi
                    'nik'            => 'BELUM-ISI-' . $p->id,
                    'no_hp'          => $p->no_hp,
                    'alamat_asal'    => null,
                    'kontak_darurat' => null,
                ]);

                Sewa::create([
                    'pengajuan_id'    => $p->id,
                    'kamar_id'        => $kamar->id,
                    'penghuni_id'     => $penghuni->id,
                    'tanggal_mulai'   => $p->rencana_masuk ?? now()->toDateString(),
                    'tanggal_selesai' => null,
                    'harga_sewa'      => $kamar->harga_per_bulan,
                    'pola_bayar'      => 'bulanan',
                    'status_sewa'     => 'aktif',
                ]);

                $p->update([
                    'status_pengajuan' => 'disetujui',
                    'diproses_oleh'    => $admin?->id,
                    'diproses_at'      => now(),
                ]);

                $kamar->update(['status_kamar' => 'terisi']);

                return [
                    'email'          => $email,
                    'password'       => $passwordSementara,
                    'nama'           => $p->nama_calon,
                    'nomor_kamar'    => $kamar->nomor_kamar,
                    'no_hp'          => $p->no_hp,
                    'is_dummy_email' => !$p->email,
                ];
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pengajuan.index')
            ->with('success', "Pengajuan {$akun['nama']} disetujui. Akun penghuni berhasil dibuat.")
            ->with('akun_baru', $akun);
    }

    public function tolak(Pengajuan $pengajuan)
    {
        try {
            DB::transaction(function () use ($pengajuan) {
                $p = Pengajuan::lockForUpdate()->findOrFail($pengajuan->id);

                if ($p->status_pengajuan !== 'menunggu') {
                    throw new \RuntimeException('Pengajuan ini sudah diproses sebelumnya (status: ' . $p->status_pengajuan . ').');
                }

                $p->update([
                    'status_pengajuan' => 'ditolak',
                    'diproses_oleh'    => auth()->id(),
                    'diproses_at'      => now(),
                ]);
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pengajuan.index')->with('success', "Pengajuan {$pengajuan->nama_calon} ditolak.");
    }
}
