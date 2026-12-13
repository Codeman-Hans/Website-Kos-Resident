<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Menangani halaman ganti password wajib saat pertama login
 * (force_change_password = true).
 */
class GantiPasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.ganti-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => [
                'required',
                'confirmed',
                'min:8',
                // Password baru tidak boleh sama dengan yang lama
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    if (Hash::check($value, Auth::user()->password)) {
                        $fail('Password baru tidak boleh sama dengan password lama.');
                    }
                },
                Password::defaults(),
            ],
        ], [
            'current_password.required'    => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required'            => 'Password baru wajib diisi.',
            'password.confirmed'           => 'Konfirmasi password baru tidak cocok.',
            'password.min'                 => 'Password baru minimal 8 karakter.',
        ]);

        $user = Auth::user();
        $user->update([
            'password'              => Hash::make($request->password),
            'force_change_password' => false,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Password berhasil diperbarui. Selamat datang!');
    }
}
