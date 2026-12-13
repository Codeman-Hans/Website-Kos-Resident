<?php

namespace App\Http\Controllers;

use App\Http\Requests\KomplainFasilitasRequest;
use App\Http\Requests\UpdateStatusKomplainRequest;
use App\Models\KomplainFasilitas;
use App\Models\Sewa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class KomplainFasilitasController extends Controller
{
    public function index()
    {
        $data = KomplainFasilitas::with(['sewa.kamar', 'sewa.penghuni'])
            ->latest('tanggal_lapor')
            ->latest('id')
            ->paginate(10);

        return view('komplain_fasilitas.index', compact('data'));
    }

    public function create()
    {
        $sewas = Sewa::with(['kamar', 'penghuni'])->where('status_sewa', 'aktif')->get();
        return view('komplain_fasilitas.create', compact('sewas'));
    }

    public function store(KomplainFasilitasRequest $request)
    {
        KomplainFasilitas::create($request->validated());

        return redirect()->route('komplain_fasilitas.index')->with('success', 'Komplain fasilitas berhasil ditambahkan.');
    }

    public function show(KomplainFasilitas $komplain_fasilitas)
    {
        $komplain_fasilitas->load(['sewa.kamar', 'sewa.penghuni']);
        return view('komplain_fasilitas.show', ['item' => $komplain_fasilitas]);
    }

    public function edit(KomplainFasilitas $komplain_fasilitas)
    {
        $sewas = Sewa::with(['kamar', 'penghuni'])->get();
        return view('komplain_fasilitas.edit', array_merge(['item' => $komplain_fasilitas], compact('sewas')));
    }

    public function update(KomplainFasilitasRequest $request, KomplainFasilitas $komplain_fasilitas)
    {
        $komplain_fasilitas->update($request->validated());

        return redirect()->route('komplain_fasilitas.index')->with('success', 'Komplain fasilitas berhasil diperbarui.');
    }

    /**
     * Aksi cepat Admin untuk memperbarui status penanganan komplain.
     */
    public function updateStatus(UpdateStatusKomplainRequest $request, KomplainFasilitas $komplain_fasilitas)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($komplain_fasilitas, $validated) {
            $komplain_fasilitas->update([
                'status_penanganan' => $validated['status_penanganan'],
            ]);
        });

        $statusText = [
            'dilaporkan' => 'dikembalikan ke status dilaporkan',
            'diproses'   => 'ditandai sedang diproses',
            'selesai'    => 'dinyatakan selesai ditangani',
        ][$validated['status_penanganan']] ?? 'diperbarui';

        return back()->with('success', "Status komplain fasilitas berhasil {$statusText}.");
    }

    public function destroy(KomplainFasilitas $komplain_fasilitas)
    {
        $foto = $komplain_fasilitas->foto_bukti;
        $id = $komplain_fasilitas->id;

        // 1. Eksekusi dan commit penghapusan record di database terlebih dahulu
        DB::transaction(function () use ($komplain_fasilitas) {
            $komplain_fasilitas->delete();
        });

        // 2. Hapus berkas fisik dari storage hanya setelah transaksi database berhasil di-commit
        if ($foto) {
            try {
                if (Storage::disk('local')->exists($foto)) {
                    $deleted = Storage::disk('local')->delete($foto);
                    if (!$deleted) {
                        Log::warning("Gagal menghapus file foto komplain {$foto} di disk local untuk komplain ID {$id}.");
                    }
                }
                if (Storage::disk('public')->exists($foto)) {
                    $deleted = Storage::disk('public')->delete($foto);
                    if (!$deleted) {
                        Log::warning("Gagal menghapus file foto komplain {$foto} di disk public untuk komplain ID {$id}.");
                    }
                }
            } catch (\Throwable $e) {
                // Tangani kegagalan penghapusan fisik secara aman dan catat agar tidak mengganggu respon aplikasi
                Log::warning("Pengecualian saat menghapus berkas foto komplain {$foto} untuk komplain ID {$id}: {$e->getMessage()}");
            }
        }

        return redirect()->route('komplain_fasilitas.index')->with('success', 'Komplain fasilitas berhasil dihapus.');
    }
}
