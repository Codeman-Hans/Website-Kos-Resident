<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Route yang dikecualikan dari redirect (nama route).
     * Pengguna tetap bisa logout dan mengakses halaman ganti password meski belum ganti password.
     */
    private const ALLOWED_ROUTES = [
        'password.change',       // GET  /ganti-password
        'password.change.store', // POST /ganti-password
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        // --- Cek is_active secara runtime ---
        // Menangkap akun yang dinonaktifkan SETELAH login (bukan hanya saat login).
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda telah dinonaktifkan. Hubungi pengelola kos.',
            ]);
        }

        // --- Paksa ganti password ---
        if ($user->force_change_password && ! in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)) {
            return redirect()->route('password.change')
                ->with('warning', 'Anda wajib mengganti password sebelum melanjutkan.');
        }

        return $next($request);
    }
}
