<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengeluaranKosRequest;
use App\Models\PengeluaranKos;

class PengeluaranKosController extends Controller
{
    public function index()
    {
        $data = PengeluaranKos::with('user')
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10);

        return view('pengeluaran_kos.index', compact('data'));
    }

    public function create()
    {
        return view('pengeluaran_kos.create');
    }

    public function store(PengeluaranKosRequest $request)
    {
        $validated = $request->validated();
        $validated['user_id'] = auth()->id();

        PengeluaranKos::create($validated);

        return redirect()->route('pengeluaran_kos.index')
            ->with('success', 'Pengeluaran kos berhasil ditambahkan.');
    }

    public function show(PengeluaranKos $pengeluaran_kos)
    {
        $pengeluaran_kos->load('user');

        return view('pengeluaran_kos.show', ['item' => $pengeluaran_kos]);
    }

    public function edit(PengeluaranKos $pengeluaran_kos)
    {
        return view('pengeluaran_kos.edit', ['item' => $pengeluaran_kos]);
    }

    public function update(PengeluaranKosRequest $request, PengeluaranKos $pengeluaran_kos)
    {
        $validated = $request->validated();

        // Pertahankan user_id pencatat asli (jangan ubah pencatat saat update)
        unset($validated['user_id']);

        $pengeluaran_kos->update($validated);

        return redirect()->route('pengeluaran_kos.index')
            ->with('success', 'Pengeluaran kos berhasil diperbarui.');
    }

    public function destroy(PengeluaranKos $pengeluaran_kos)
    {
        $pengeluaran_kos->delete();

        return redirect()->route('pengeluaran_kos.index')
            ->with('success', 'Pengeluaran kos berhasil dihapus.');
    }
}
