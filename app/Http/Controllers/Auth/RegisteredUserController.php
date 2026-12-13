<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Registrasi publik DINONAKTIFKAN.
 * Akun dibuat otomatis saat admin meng-ACC pengajuan sewa.
 * Controller ini dipertahankan sebagai safety net — mengembalikan 403
 * jika ada route yang secara tidak sengaja mengarah ke sini.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        abort(403, 'Registrasi mandiri tidak diizinkan. Hubungi pengelola kos.');
    }

    public function store(Request $request): never
    {
        abort(403, 'Registrasi mandiri tidak diizinkan. Hubungi pengelola kos.');
    }
}
