<?php

namespace App\Http\Controllers;

use App\Http\Requests\TagihanListrikRequest;
use App\Http\Requests\VerifikasiTagihanListrikRequest;
use App\Models\Sewa;
use App\Models\TagihanListrik;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TagihanListrikController extends Controller
{
    public function index()
    {
        $data = TagihanListrik::with(['sewa.kamar', 'sewa.penghuni', 'verifiedBy'])
            ->latest('tahun')
            ->latest('bulan')
            ->latest('id')
            ->paginate(10);

        return view('tagihan_listrik.index', compact('data'));
    }

    public function create()
    {
        $sewas = Sewa::with(['kamar', 'penghuni'])->where('status_sewa', 'aktif')->get();
        return view('tagihan_listrik.create', compact('sewas'));
    }

    /** Catat siapa & kapan memverifikasi (verified_by / verified_at). */
    private function jejakVerifikasi(array $validated, ?string $statusLama): array
    {
        $baru = $validated['status_tagihan'];

        if ($baru !== $statusLama) {
            $final = in_array($baru, ['lunas', 'ditolak'], true);
            $validated['verified_by'] = $final ? auth()->id() : null;
            $validated['verified_at'] = $final ? now() : null;
        }

        return $validated;
    }

    public function store(TagihanListrikRequest $request)
    {
        $validated = $request->validated();
        $validated = $this->jejakVerifikasi($validated, null);

        if ($validated['status_tagihan'] === 'lunas' && empty($validated['tanggal_bayar'])) {
            $validated['tanggal_bayar'] = now()->toDateString();
        }

        TagihanListrik::create($validated);

        return redirect()->route('tagihan_listrik.index')->with('success', 'Tagihan listrik berhasil ditambahkan.');
    }

    public function show(TagihanListrik $tagihan_listrik)
    {
        $tagihan_listrik->load(['sewa.kamar', 'sewa.penghuni', 'verifiedBy']);
        return view('tagihan_listrik.show', ['item' => $tagihan_listrik]);
    }

    public function edit(TagihanListrik $tagihan_listrik)
    {
        $sewas = Sewa::with(['kamar', 'penghuni'])->get();
        return view('tagihan_listrik.edit', array_merge(['item' => $tagihan_listrik], compact('sewas')));
    }

    public function update(TagihanListrikRequest $request, TagihanListrik $tagihan_listrik)
    {
        // bukti_transfer sengaja TIDAK bisa diubah admin: file diunggah penghuni lewat portal
        $validated = $request->validated();
        $validated = $this->jejakVerifikasi($validated, $tagihan_listrik->status_tagihan);

        if ($validated['status_tagihan'] === 'lunas' && empty($validated['tanggal_bayar'])) {
            $validated['tanggal_bayar'] = $tagihan_listrik->tanggal_bayar ?? now()->toDateString();
        }

        $tagihan_listrik->update($validated);

        return redirect()->route('tagihan_listrik.index')->with('success', 'Tagihan listrik berhasil diperbarui.');
    }

    /**
     * Aksi cepat Admin untuk verifikasi/tolak bukti pembayaran listrik.
     * Jika tagihan dinyatakan lunas dan tanggal_bayar masih kosong,
     * isi dengan tanggal verifikasi sebagai tanggal penerimaan kas terkonfirmasi.
     */
    public function verifikasi(VerifikasiTagihanListrikRequest $request, TagihanListrik $tagihan_listrik)
    {
        $validated = $request->validated();
        $statusBaru = $validated['status_tagihan'];

        DB::transaction(function () use ($tagihan_listrik, $validated, $statusBaru) {
            $updateData = [
                'status_tagihan' => $statusBaru,
                'catatan_admin'  => $validated['catatan_admin'] ?? null,
                'verified_by'    => auth()->id(),
                'verified_at'    => now(),
            ];

            // Isi tanggal_bayar dengan tanggal verifikasi jika:
            // - tagihan dinyatakan lunas, DAN
            // - tanggal_bayar masih null (belum pernah diset saat penghuni upload bukti)
            if ($statusBaru === 'lunas' && is_null($tagihan_listrik->tanggal_bayar)) {
                $updateData['tanggal_bayar'] = now()->toDateString();
            }

            $tagihan_listrik->update($updateData);
        });

        $statusText = $statusBaru === 'lunas' ? 'dinyatakan lunas' : 'ditolak';

        return back()->with('success', "Tagihan listrik berhasil {$statusText}.");
    }

    public function destroy(TagihanListrik $tagihan_listrik)
    {
        $bukti = $tagihan_listrik->bukti_transfer;
        $tagihan_listrik->delete();

        if ($bukti) {
            if (Storage::disk('local')->exists($bukti)) {
                Storage::disk('local')->delete($bukti);
            }
            if (Storage::disk('public')->exists($bukti)) {
                Storage::disk('public')->delete($bukti);
            }
        }

        return redirect()->route('tagihan_listrik.index')->with('success', 'Tagihan listrik berhasil dihapus.');
    }
}
