<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengajuanPublicRequest;
use App\Models\Kamar;
use App\Models\Pengajuan;
use Illuminate\Http\Request;

/**
 * Halaman untuk CALON PENGHUNI (tanpa login):
 * lihat kamar kosong + kirim form pengajuan sewa.
 */
class PublicController extends Controller
{
    public function kamar(Request $request)
    {
        // Hitung total kamar siap huni (status = tersedia) secara global untuk hero/banner
        $totalKamarTersedia = Kamar::where('status_kamar', 'tersedia')->count();

        $query = Kamar::query();

        // 1. Pencarian kata kunci nomor kamar atau tipe kamar ('q')
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_kamar', 'like', "%{$q}%")
                    ->orWhere('tipe_kamar', 'like', "%{$q}%");
            });
        }

        // 2. Filter rentang harga (inklusif)
        $hargaMin = null;
        if ($request->filled('harga_min')) {
            $rawMin = preg_replace('/\D/', '', (string) $request->input('harga_min'));
            if ($rawMin !== '') {
                $hargaMin = (int) $rawMin;
            }
        }

        $hargaMax = null;
        if ($request->filled('harga_max')) {
            $rawMax = preg_replace('/\D/', '', (string) $request->input('harga_max'));
            if ($rawMax !== '') {
                $hargaMax = (int) $rawMax;
            }
        }

        // Pastikan harga minimum tidak lebih besar daripada harga maksimum
        if ($hargaMin !== null && $hargaMax !== null && $hargaMin > $hargaMax) {
            [$hargaMin, $hargaMax] = [$hargaMax, $hargaMin];
        }

        if ($hargaMin !== null) {
            $query->where('harga_per_bulan', '>=', $hargaMin);
        }

        if ($hargaMax !== null) {
            $query->where('harga_per_bulan', '<=', $hargaMax);
        }

        // 3. Filter status kamar
        // Nilai status valid: 'tersedia', 'terisi', 'maintenance', 'semua'
        $statusInput = $request->input('status');
        $validStatuses = ['tersedia', 'terisi', 'maintenance'];

        if ($statusInput === 'semua') {
            // Tampilkan seluruh kamar tanpa filter status_kamar
        } elseif (is_string($statusInput) && in_array(strtolower($statusInput), $validStatuses, true)) {
            $query->where('status_kamar', strtolower($statusInput));
        } else {
            // Default jika parameter status kosong, tidak dipilih, atau tidak valid:
            // Hanya kamar berstatus 'tersedia' yang ditampilkan
            $query->where('status_kamar', 'tersedia');
        }

        // 4. Urutkan dan lakukan paginasi (9 item per halaman) dengan mempertahankan query string
        $kamars = $query->orderBy('nomor_kamar')
            ->paginate(9)
            ->withQueryString();

        return view('public.kamar', compact('kamars', 'totalKamarTersedia', 'hargaMin', 'hargaMax'));
    }

    public function detailKamar(Kamar $kamar)
    {
        // Parsing daftar fasilitas kamar
        $fasilitasItems = [];
        if (!empty($kamar->fasilitas)) {
            $rawItems = preg_split('/[,;\n\r]+/', $kamar->fasilitas);
            $fasilitasItems = array_values(array_filter(array_map('trim', $rawItems)));
        }

        return view('public.detail-kamar', compact('kamar', 'fasilitasItems'));
    }

    public function formPengajuan(Request $request)
    {
        $kamars = Kamar::where('status_kamar', 'tersedia')
            ->orderBy('nomor_kamar')
            ->get();

        $kamarDipilih = $request->query('kamar');

        return view('public.pengajuan', compact('kamars', 'kamarDipilih'));
    }

    public function kirimPengajuan(PengajuanPublicRequest $request)
    {
        $validated = $request->validated();

        // Verifikasi langsung di level database bahwa kamar masih berstatus 'tersedia'
        $kamar = Kamar::find($validated['kamar_id']);
        if (!$kamar || $kamar->status_kamar !== 'tersedia') {
            return back()
                ->withInput()
                ->withErrors([
                    'kamar_id' => 'Kamar yang dipilih sudah tidak tersedia atau sedang diproses. Silakan pilih kamar lain.',
                ]);
        }

        // Sanitasi nilai input string
        $namaCalon    = strip_tags(trim($validated['nama_calon']));
        $noHp         = trim($validated['no_hp']);
        $email        = !empty($validated['email']) ? strtolower(trim($validated['email'])) : null;
        $rencanaMasuk = !empty($validated['rencana_masuk']) ? $validated['rencana_masuk'] : null;
        $keterangan   = !empty($validated['keterangan']) ? strip_tags(trim($validated['keterangan'])) : null;

        // Generate token pelacakan rahasia 128-bit CSPRNG dan hitung hash SHA-256
        $token = Pengajuan::generateToken();
        $hash  = Pengajuan::hashToken($token);

        // Nilai tanggal_pengajuan dan status_pengajuan selalu ditentukan mutlak oleh server
        Pengajuan::create([
            'kode_pengajuan_hash' => $hash,
            'kamar_id'            => $kamar->id,
            'nama_calon'          => $namaCalon,
            'no_hp'               => $noHp,
            'email'               => $email,
            'keterangan'          => $keterangan,
            'rencana_masuk'       => $rencanaMasuk,
            'tanggal_pengajuan'   => now()->toDateString(),
            'status_pengajuan'    => 'menunggu',
            'diproses_oleh'       => null,
            'diproses_at'         => null,
        ]);

        return redirect()->route('public.pengajuan.form')
            ->with('success', 'Pengajuan sewa berhasil dikirim. Pengelola kos akan memeriksa pengajuan kamu dan segera menghubungi.')
            ->with('kode_pelacakan', $token);
    }

    public function formLacakPengajuan()
    {
        return view('public.lacak-pengajuan', [
            'pengajuan'  => null,
            'errorLacak' => null,
            'maskedRef'  => null,
        ]);
    }

    public function prosesLacakPengajuan(Request $request)
    {
        $input = $request->input('kode_pelacakan');
        $rawToken = is_string($input) ? strtoupper(trim($input)) : '';

        // Validasi format PENG- diikuti tepat 32 karakter hexadecimal kapital
        if (!preg_match('/^PENG-[0-9A-F]{32}$/', $rawToken)) {
            return view('public.lacak-pengajuan', [
                'pengajuan'  => null,
                'errorLacak' => 'Kode pengajuan tidak ditemukan atau format tidak valid. Silakan periksa kembali kode Anda.',
                'maskedRef'  => null,
            ]);
        }

        $hash = Pengajuan::hashToken($rawToken);
        $pengajuan = Pengajuan::with('kamar')
            ->whereNotNull('kode_pengajuan_hash')
            ->where('kode_pengajuan_hash', $hash)
            ->first();

        if (!$pengajuan) {
            return view('public.lacak-pengajuan', [
                'pengajuan'  => null,
                'errorLacak' => 'Kode pengajuan tidak ditemukan atau format tidak valid. Silakan periksa kembali kode Anda.',
                'maskedRef'  => null,
            ]);
        }

        // Masked reference label (misal: PENG-A1B2••••••••••••••••••••••••)
        $maskedRef = substr($rawToken, 0, 9) . str_repeat('•', 28);

        return view('public.lacak-pengajuan', [
            'pengajuan'  => $pengajuan,
            'errorLacak' => null,
            'maskedRef'  => $maskedRef,
        ]);
    }
}
