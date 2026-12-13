<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenghuniRequest;
use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PenghuniController extends Controller
{
    public function index()
    {
        $data = Penghuni::with('user')->latest()->paginate(10);
        return view('penghuni.index', compact('data'));
    }

    public function create()
    {
        // Hanya user dengan role penghuni yang belum terhubung dengan data penghuni lain
        $users = User::where('role', 'penghuni')
            ->whereDoesntHave('penghuni')
            ->orderBy('nama')
            ->get();

        return view('penghuni.create', compact('users'));
    }

    public function store(PenghuniRequest $request)
    {
        Penghuni::create($request->validated());

        return redirect()->route('penghuni.index')->with('success', 'Penghuni berhasil ditambahkan.');
    }

    public function show(Penghuni $penghuni)
    {
        $penghuni->load(['user', 'sewa.kamar']);
        return view('penghuni.show', ['item' => $penghuni]);
    }

    public function edit(Penghuni $penghuni)
    {
        // User yang sedang terhubung atau belum memiliki profil penghuni
        $users = User::where('role', 'penghuni')
            ->where(function ($q) use ($penghuni) {
                $q->whereDoesntHave('penghuni')
                  ->orWhere('id', $penghuni->user_id);
            })
            ->orderBy('nama')
            ->get();

        return view('penghuni.edit', array_merge(['item' => $penghuni], compact('users')));
    }

    public function update(PenghuniRequest $request, Penghuni $penghuni)
    {
        $penghuni->update($request->validated());

        return redirect()->route('penghuni.index')->with('success', 'Penghuni berhasil diperbarui.');
    }

    public function destroy(Penghuni $penghuni)
    {
        // Guard ketat: tidak boleh menghapus penghuni yang memiliki kontrak sewa
        if ($penghuni->sewa()->exists()) {
            return back()->with('error', 'Penghuni tidak bisa dihapus karena masih memiliki riwayat kontrak sewa.');
        }

        // Hapus profil data penghuni saja (akun user tidak dihapus otomatis)
        $penghuni->delete();
        return redirect()->route('penghuni.index')->with('success', 'Data penghuni berhasil dihapus.');
    }

    /**
     * Reset password penghuni oleh Admin.
     * Hanya berlaku untuk user dengan role 'penghuni' (tidak bisa reset pemilik/admin).
     */
    public function resetPassword(Penghuni $penghuni)
    {
        $user = $penghuni->user;

        if (!$user || $user->role !== 'penghuni') {
            return back()->with('error', 'Reset password hanya dapat dilakukan untuk akun penghuni.');
        }

        $passwordBaru = Str::random(10);

        $user->update([
            'password'              => Hash::make($passwordBaru),
            'force_change_password' => true,
        ]);

        return redirect()->route('penghuni.index')->with('reset_password_info', [
            'nama'       => $penghuni->nama_lengkap,
            'no_hp'      => $penghuni->no_hp,
            'id_login'   => $user->email,
            'password_baru' => $passwordBaru,
        ]);
    }
}
